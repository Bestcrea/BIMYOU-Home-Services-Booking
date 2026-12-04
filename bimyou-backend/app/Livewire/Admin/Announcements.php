<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Account notifications written by the team and delivered to the notification
 * centre of clients and/or professionals (website and mobile app).
 */
class Announcements extends AdminComponent
{
    public const TYPE = 'admin.announcement';

    /** clients | professionals | everyone | user */
    public string $audience = 'clients';

    public string $email = '';

    public string $title = '';

    public string $body = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['admin', 'support']), 403);
    }

    public function send(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['admin', 'support']), 403);

        $this->validate([
            'audience' => ['required', 'in:clients,professionals,agents,everyone,user'],
            'email' => ['required_if:audience,user', 'nullable', 'email:rfc', 'max:190'],
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:500'],
        ], [], [
            'audience' => __('Audience'),
            'email' => __('Email'),
            'title' => __('Title'),
            'body' => __('Message'),
        ]);

        $query = User::query()
            ->where('status', UserStatus::Active->value)
            ->whereNotNull('email');

        if ($this->audience === 'user') {
            $query->where('email', trim($this->email))
                ->whereIn('role', [UserRole::Client->value, UserRole::Tradesperson->value, UserRole::Agent->value]);
        } else {
            $roles = match ($this->audience) {
                'clients' => [UserRole::Client->value],
                'professionals' => [UserRole::Tradesperson->value],
                'agents' => [UserRole::Agent->value],
                default => [UserRole::Client->value, UserRole::Tradesperson->value, UserRole::Agent->value],
            };
            $query->whereIn('role', $roles);
        }

        $batch = (string) Str::uuid();
        $sent = 0;

        $query->select('id')->orderBy('id')->chunkById(200, function ($users) use ($batch, &$sent): void {
            foreach ($users as $user) {
                Notification::query()->create([
                    'user_id' => $user->id,
                    'type' => self::TYPE,
                    'payload' => [
                        'title' => trim($this->title),
                        'message' => trim($this->body),
                        'batch' => $batch,
                        'audience' => $this->audience,
                        'sent_by' => auth()->id(),
                    ],
                ]);
                $sent++;
            }
        });

        if ($sent === 0) {
            $this->addError('email', $this->audience === 'user'
                ? __('No active client or professional uses this email.')
                : __('There is nobody to notify in this audience.'));

            return;
        }

        $this->reset(['title', 'body', 'email']);
        session()->flash('status', __('Announcement sent to :count account(s).', ['count' => $sent]));
    }

    public function retract(string $batch): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['admin', 'support']), 403);

        $ids = Notification::query()
            ->where('type', self::TYPE)
            ->latest('id')
            ->limit(20000)
            ->get(['id', 'payload'])
            ->filter(fn (Notification $n) => ($n->payload['batch'] ?? null) === $batch)
            ->pluck('id');

        foreach ($ids->chunk(500) as $chunk) {
            Notification::query()->whereIn('id', $chunk->all())->delete();
        }

        session()->flash('status', __('Announcement withdrawn.'));
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function history(): Collection
    {
        return Notification::query()
            ->where('type', self::TYPE)
            ->latest('id')
            ->limit(5000)
            ->get(['id', 'payload', 'read_at', 'created_at'])
            ->groupBy(fn (Notification $n) => (string) ($n->payload['batch'] ?? 'n'.$n->id))
            ->map(function (Collection $rows, string $batch): array {
                $first = $rows->first();

                return [
                    'batch' => $batch,
                    'title' => (string) ($first->payload['title'] ?? ''),
                    'message' => (string) ($first->payload['message'] ?? ''),
                    'audience' => (string) ($first->payload['audience'] ?? 'everyone'),
                    'sent' => $rows->count(),
                    'read' => $rows->whereNotNull('read_at')->count(),
                    'at' => $first->created_at,
                ];
            })
            ->values()
            ->take(30);
    }

    public function render()
    {
        return view('livewire.admin.announcements', [
            'history' => $this->history(),
        ])->layoutData(['title' => __('Announcements')]);
    }
}
