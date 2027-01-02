<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleOAuth
{
    public static function configured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    public function start(): RedirectResponse
    {
        abort_unless(self::configured(), 404);

        $verifier = Str::random(64);
        $state = Str::random(48);
        session()->put('google_flow', [
            'state' => $state,
            'verifier' => $verifier,
            'user' => auth()->id(),
            'expires' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'prompt' => 'select_account',
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]));
    }

    /** @return array{id: string, email: string, name: string, hosted: bool}|null */
    public function identity(Request $request): ?array
    {
        $flow = session()->pull('google_flow');
        $state = $request->query('state');
        $code = $request->query('code');
        if (! self::configured() || ! $flow || $flow['user'] !== auth()->id()
            || $flow['expires'] <= now()->timestamp || ! is_string($state) || ! hash_equals($flow['state'], $state)
            || ! is_string($code) || blank($code) || $request->has('error')) {
            return null;
        }

        try {
            $token = Http::asForm()->connectTimeout(3)->timeout(10)->withoutRedirecting()
                ->post('https://oauth2.googleapis.com/token', [
                    'client_id' => config('services.google.client_id'),
                    'client_secret' => config('services.google.client_secret'),
                    'redirect_uri' => config('services.google.redirect'),
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                    'code_verifier' => $flow['verifier'],
                ]);
            $accessToken = $token->json('access_token');
            if (! $token->ok() || ! is_string($accessToken) || blank($accessToken)) {
                return null;
            }

            $profile = Http::withToken($accessToken)->connectTimeout(3)->timeout(10)->withoutRedirecting()
                ->get('https://openidconnect.googleapis.com/v1/userinfo');
        } catch (ConnectionException) {
            return null;
        }

        $id = $profile->json('sub');
        $email = $profile->json('email');
        if (! $profile->ok() || $profile->json('email_verified') !== true
            || ! is_string($id) || blank($id) || strlen($id) > 255
            || ! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $email = strtolower($email);

        return [
            'id' => $id,
            'email' => $email,
            'name' => Str::limit(trim((string) $profile->json('name')) ?: Str::before($email, '@'), 255, ''),
            'hosted' => str_ends_with($email, '@gmail.com') || filled($profile->json('hd')),
        ];
    }
}
