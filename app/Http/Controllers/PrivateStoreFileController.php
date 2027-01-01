<?php

namespace App\Http\Controllers;

use App\Models\ServiceOrder;
use App\Models\SubscriptionPayment;
use App\Models\SupportTicketMessage;
use App\Models\TechnicianProfile;
use App\Services\TenantContext;
use App\Services\TrackingTokenService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateStoreFileController extends Controller
{
    public function orderDocument(string $order, string $digest, TenantContext $tenant, TrackingTokenService $tokens): StreamedResponse
    {
        $access = session('tracking_documents.'.$order);
        $record = null;
        if ($access && $access['until'] > now()->timestamp && request()->hasValidSignature()) {
            $tracked = $tokens->resolveOrder($access['token']);
            if ($tracked?->id === $order && $tracked->customer_id === $access['customer']
                && $tracked->tracking_token === $access['current']) {
                $record = ServiceOrder::withoutTenant()->where('store_id', $tracked->store_id)->findOrFail($order);
            }
        }

        if (! $record) {
            abort_unless(request()->user()?->status === 'active' && $tenant->getStore()?->status === 'active'
                && in_array($tenant->getRole(), ['owner', 'admin', 'technician'], true), 403);
            $record = ServiceOrder::where('store_id', $tenant->getStoreId())->findOrFail($order);
            if ($tenant->isTechnician()) {
                $profile = TechnicianProfile::where('user_id', auth()->id())->first();
                abort_unless($record->technician_id === auth()->id()
                    && ($profile?->canAccessMenu('orders') ?? true), 403);
            }
        }

        $paths = $record->photos ?? [];
        $payments = $record->payments()->withoutTenant()->where('store_id', $record->store_id)
            ->where('status', 'success')->get();
        foreach ($payments as $payment) {
            $paths = [...$paths, ...$payment->proofPaths()];
        }
        $path = collect($paths)->first(fn (string $candidate): bool => hash('sha256', $candidate) === $digest);
        abort_unless($path && preg_match('~^(orders|payments)/'.preg_quote($record->store_id, '~').'/[a-zA-Z0-9_-]+\.(webp|png|jpe?g|gif|avif)$~iD', $path), 404);
        $disk = Storage::disk('local')->exists($path) ? Storage::disk('local') : Storage::disk('public');
        abort_unless($disk->exists($path) && in_array($disk->mimeType($path), ['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'image/avif'], true), 404);

        return $disk->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function attachment(string $message, TenantContext $tenant): StreamedResponse
    {
        $query = SupportTicketMessage::query();
        abort_unless(request()->user()->newQuery()->whereKey(request()->user()->id)->where('status', 'active')->exists(), 403);
        if (! request()->user()->isSuperAdmin()) {
            abort_unless(in_array($tenant->getRole(), ['owner', 'admin'], true) && $tenant->getStore()?->status === 'active', 403);
            $query->whereHas('ticket', fn ($ticket) => $ticket->where('store_id', $tenant->getStoreId()));
        }
        $path = $query->findOrFail($message)->attachment_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function proof(string $invoice, TenantContext $tenant): StreamedResponse
    {
        $query = SubscriptionPayment::withoutGlobalScopes();
        abort_unless(request()->user()->newQuery()->whereKey(request()->user()->id)->where('status', 'active')->exists(), 403);
        if (! request()->user()->isSuperAdmin()) {
            abort_unless($tenant->isOwner() && $tenant->getStore()?->status === 'active', 403);
            $query->where('store_id', $tenant->getStoreId());
        }
        $path = $query->findOrFail($invoice)->proof_image;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
