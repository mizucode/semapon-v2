<?php

namespace App\Livewire\Support;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class StoreTicketIndex extends Component
{
    use WithFileUploads;
    use WithPagination;

    public bool $showCreateModal = false;

    public string $subject = '';

    public string $category = 'technical';

    public string $priority = 'normal';

    public string $message = '';

    public $attachment = null;

    public bool $showDetailModal = false;

    public ?string $selectedTicketId = null;

    public string $replyMessage = '';

    public $replyAttachment = null;

    public function openCreateModal(): void
    {
        $this->reset(['subject', 'message', 'attachment']);
        $this->category = 'technical';
        $this->priority = 'normal';
        $this->resetValidation();
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
    }

    public function createTicket(TenantContext $tenantContext): void
    {
        $store = $tenantContext->getStore();
        $validated = $this->validate([
            'subject' => ['required', 'string', 'max:180'],
            'category' => ['required', 'in:billing,technical,account,feature,other'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'message' => ['required', 'string', 'min:5', 'max:3000'],
            'attachment' => ['nullable', 'file', 'max:4096'],
        ]);

        $attachmentPath = $this->attachment
            ? $this->attachment->store('ticket-attachments/'.$store->id, 'local')
            : null;

        DB::transaction(function () use ($store, $validated, $attachmentPath) {
            $ticket = SupportTicket::create([
                'store_id' => $store->id,
                'user_id' => Auth::id(),
                'category' => $validated['category'],
                'priority' => $validated['priority'],
                'status' => 'open',
                'subject' => $validated['subject'],
                'last_replied_at' => now(),
            ]);

            SupportTicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => Auth::id(),
                'is_staff_reply' => false,
                'message' => $validated['message'],
                'attachment_path' => $attachmentPath,
            ]);
        });

        $this->closeCreateModal();
        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Tiket Terkirim',
            'message' => 'Tiket bantuan Anda telah diterima oleh tim SEMAPON.',
        ]);
    }

    public function openTicket(string $ticketId, TenantContext $tenantContext): void
    {
        $storeId = $tenantContext->getStoreId();
        $ticket = SupportTicket::where('store_id', $storeId)->findOrFail($ticketId);

        $this->selectedTicketId = $ticket->id;
        $this->replyMessage = '';
        $this->replyAttachment = null;
        $this->resetValidation();
        $this->showDetailModal = true;
    }

    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->selectedTicketId = null;
    }

    public function sendReply(TenantContext $tenantContext): void
    {
        if (! $this->selectedTicketId) {
            return;
        }

        $storeId = $tenantContext->getStoreId();
        $ticket = SupportTicket::where('store_id', $storeId)->findOrFail($this->selectedTicketId);

        $this->validate([
            'replyMessage' => ['required', 'string', 'min:2', 'max:3000'],
            'replyAttachment' => ['nullable', 'file', 'max:4096'],
        ]);

        $attachmentPath = $this->replyAttachment
            ? $this->replyAttachment->store('ticket-attachments/'.$storeId, 'local')
            : null;

        SupportTicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'is_staff_reply' => false,
            'message' => $this->replyMessage,
            'attachment_path' => $attachmentPath,
        ]);

        $ticket->update([
            'status' => $ticket->status === 'resolved' ? 'open' : $ticket->status,
            'last_replied_at' => now(),
        ]);

        $this->replyMessage = '';
        $this->replyAttachment = null;
    }

    public function render(TenantContext $tenantContext)
    {
        $storeId = $tenantContext->getStoreId();

        $tickets = SupportTicket::where('store_id', $storeId)
            ->latest()
            ->paginate(15);

        $selectedTicket = $this->selectedTicketId
            ? SupportTicket::where('store_id', $storeId)->with(['messages.user'])->find($this->selectedTicketId)
            : null;

        return view('livewire.support.store-ticket-index', [
            'tickets' => $tickets,
            'selectedTicket' => $selectedTicket,
        ])->layoutData([
            'title' => 'Tiket Bantuan',
            'breadcrumbs' => [
                ['label' => 'Tiket Bantuan'],
            ],
        ]);
    }
}
