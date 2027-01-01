<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Store;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Services\SuperAdminService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class TicketManager extends PlatformComponent
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $priorityFilter = '';

    public string $storeFilter = '';

    public bool $showTicketModal = false;

    #[Locked]
    public ?string $selectedTicketId = null;

    public string $replyMessage = '';

    public string $newStatus = 'in_progress';

    public $replyAttachment = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPriorityFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStoreFilter(): void
    {
        $this->resetPage();
    }

    public function openTicket(string $ticketId): void
    {
        $ticket = SupportTicket::withoutGlobalScopes()->findOrFail($ticketId);
        $this->selectedTicketId = $ticket->id;
        $this->newStatus = $ticket->status;
        $this->replyMessage = '';
        $this->replyAttachment = null;
        $this->resetValidation();
        $this->showTicketModal = true;
    }

    public function closeTicketModal(): void
    {
        $this->showTicketModal = false;
        $this->selectedTicketId = null;
        $this->replyMessage = '';
        $this->replyAttachment = null;
    }

    public function sendReply(SuperAdminService $adminService): void
    {
        if (! $this->selectedTicketId) {
            return;
        }

        $this->validate([
            'replyMessage' => ['required', 'string', 'min:2', 'max:3000'],
            'newStatus' => ['required', 'in:open,in_progress,resolved,closed'],
            'replyAttachment' => ['nullable', 'file', 'max:4096'],
        ]);

        $ticket = SupportTicket::withoutGlobalScopes()->findOrFail($this->selectedTicketId);
        $attachmentPath = $this->replyAttachment
            ? $this->replyAttachment->store('ticket-attachments/'.$ticket->store_id, 'local')
            : null;

        SupportTicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'is_staff_reply' => true,
            'message' => $this->replyMessage,
            'attachment_path' => $attachmentPath,
        ]);

        $ticket->update([
            'status' => $this->newStatus,
            'last_replied_at' => now(),
            'resolved_at' => in_array($this->newStatus, ['resolved', 'closed'], true) ? ($ticket->resolved_at ?? now()) : null,
        ]);

        $adminService->logAction(
            actor: Auth::user(),
            action: 'ticket.replied',
            description: "Membalas tiket {$ticket->ticket_number} (status: {$this->newStatus})",
            targetType: 'ticket',
            targetId: $ticket->id,
            storeId: $ticket->store_id,
        );

        $this->replyMessage = '';
        $this->replyAttachment = null;

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Balasan Terkirim',
            'message' => "Balasan untuk tiket {$ticket->ticket_number} berhasil dikirim.",
        ]);
    }

    public function render()
    {
        $query = SupportTicket::withoutGlobalScopes()
            ->with(['store', 'user'])
            ->latest();

        if ($this->search !== '') {
            $needle = trim($this->search);
            $query->where(function ($q) use ($needle) {
                $q->where('ticket_number', 'like', "%{$needle}%")
                    ->orWhere('subject', 'like', "%{$needle}%")
                    ->orWhereHas('store', fn ($sq) => $sq->withoutGlobalScopes()->where('name', 'like', "%{$needle}%"));
            });
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->priorityFilter !== '') {
            $query->where('priority', $this->priorityFilter);
        }

        if ($this->storeFilter !== '') {
            $query->where('store_id', $this->storeFilter);
        }

        $tickets = $query->paginate(15);
        $stores = Store::withoutGlobalScopes()->commercial()->orderBy('name')->get(['id', 'name']);

        $selectedTicket = $this->selectedTicketId
            ? SupportTicket::withoutGlobalScopes()->with(['store', 'user', 'messages.user'])->find($this->selectedTicketId)
            : null;

        return view('livewire.super-admin.ticket-manager', [
            'tickets' => $tickets,
            'stores' => $stores,
            'selectedTicket' => $selectedTicket,
        ])->layoutData([
            'title' => 'Tiket Bantuan',
            'breadcrumbs' => [
                ['label' => 'Super Admin', 'url' => route('superadmin.dashboard')],
                ['label' => 'Tiket Bantuan'],
            ],
        ]);
    }
}
