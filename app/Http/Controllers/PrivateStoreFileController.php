<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPayment;
use App\Models\SupportTicketMessage;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateStoreFileController extends Controller
{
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
