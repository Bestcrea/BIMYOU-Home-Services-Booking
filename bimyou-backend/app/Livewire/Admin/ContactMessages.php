<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\ContactMessageStatus;
use App\Models\ContactMessage;
use App\Support\PublicSite;
use Livewire\WithPagination;

/**
 * Inbox for the messages sent through the public contact form.
 */
class ContactMessages extends AdminComponent
{
    use WithPagination;

    /** Filter: a ContactMessageStatus value, or "all". */
    public string $status = 'new';

    public string $search = '';

    public ?int $viewingId = null;

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /** Opening a message marks it as read. */
    public function view(int $id): void
    {
        $message = ContactMessage::query()->findOrFail($id);

        if ($message->status === ContactMessageStatus::New) {
            $message->update([
                'status' => ContactMessageStatus::Read,
                'read_at' => now(),
                'handled_by' => auth()->id(),
            ]);
        }

        $this->viewingId = $message->id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function archive(int $id): void
    {
        ContactMessage::query()->findOrFail($id)->update([
            'status' => ContactMessageStatus::Archived,
            'read_at' => now(),
            'handled_by' => auth()->id(),
        ]);

        session()->flash('status', 'Message archived.');
        $this->closeView();
    }

    public function markUnread(int $id): void
    {
        ContactMessage::query()->findOrFail($id)->update([
            'status' => ContactMessageStatus::New,
            'read_at' => null,
        ]);

        $this->closeView();
    }

    public function delete(int $id): void
    {
        ContactMessage::query()->findOrFail($id)->delete();

        session()->flash('status', 'Message deleted.');
        $this->closeView();
    }

    public function render()
    {
        $status = ContactMessageStatus::tryFrom($this->status);
        $search = trim($this->search);

        $messages = ContactMessage::query()
            ->when($status !== null, fn ($q) => $q->where('status', $status->value))
            ->when($search !== '', function ($q) use ($search): void {
                $like = PublicSite::likeContains($search);

                $q->where(function ($match) use ($like): void {
                    $match->whereRaw("name LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("email LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("subject LIKE ? ESCAPE '!'", [$like]);
                });
            })
            ->latest('id')
            ->paginate(15);

        return view('livewire.admin.contact-messages', [
            'messages' => $messages,
            'statuses' => ContactMessageStatus::cases(),
            'viewing' => $this->viewingId ? ContactMessage::query()->with('handler')->find($this->viewingId) : null,
            'counts' => ContactMessage::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }
}
