<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class Turnstile
{
    private const TEST_SITE_KEY = '1x00000000000000000000AA';

    private const TEST_SECRET = '1x0000000000000000000000000000000AA';

    public function enabled(): bool
    {
        return ! app()->environment('local', 'testing')
            || filled(config('services.turnstile.site_key'))
            || filled(config('services.turnstile.secret'));
    }

    public function verify(string $token, string $action): void
    {
        if (! $this->enabled()) {
            return;
        }

        $secret = config('services.turnstile.secret');
        $hostname = config('services.turnstile.hostname');
        $siteKey = config('services.turnstile.site_key');
        $testKeys = $siteKey === self::TEST_SITE_KEY || $secret === self::TEST_SECRET;
        $localTest = app()->environment('local')
            && in_array(request()->getHost(), ['localhost', '127.0.0.1', '[::1]'], true)
            && $siteKey === self::TEST_SITE_KEY && $secret === self::TEST_SECRET;

        if (! $secret || ! $hostname || ! $siteKey || ($testKeys && ! $localTest)) {
            Log::error('Turnstile configuration incomplete.');
            throw ValidationException::withMessages(['captcha' => 'Verifikasi keamanan belum tersedia. Hubungi administrator.']);
        }

        if ($token !== '' && strlen($token) <= 2048) {
            try {
                $response = Http::asForm()->connectTimeout(3)->timeout(8)->withoutRedirecting()
                    ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                        'secret' => $secret,
                        'response' => $token,
                        'remoteip' => request()->ip(),
                    ]);

                $expectedContext = $localTest
                    ? $response->json('hostname') === 'example.com' && $response->json('metadata.result_with_testing_key') === true
                    : $response->json('action') === $action && $response->json('hostname') === $hostname
                        && $response->json('metadata.result_with_testing_key') !== true;

                if ($response->ok() && $response->json('success') === true && $expectedContext) {
                    return;
                }
            } catch (ConnectionException) {
                Log::warning('Turnstile connection failed.');
            }
        }

        throw ValidationException::withMessages(['captcha' => 'Verifikasi Cloudflare gagal. Silakan coba lagi.']);
    }
}
