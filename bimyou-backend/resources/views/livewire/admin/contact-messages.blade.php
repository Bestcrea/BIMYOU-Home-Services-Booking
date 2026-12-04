<div>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-imperial-blue">Contact messages</h1>
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <button wire:click="$set('status', 'all')" class="rounded-full px-3 py-1 text-sm {{ $status === 'all' ? 'bg-imperial-blue text-white' : 'bg-white border border-gray-200 text-gray-700' }}">All</button>
        @foreach ($statuses as $s)
            <button wire:click="$set('status', '{{ $s->value }}')" class="rounded-full px-3 py-1 text-sm {{ $status === $s->value ? 'bg-imperial-blue text-white' : 'bg-white border border-gray-200 text-gray-700' }}">
                {{ $s->label() }} ({{ (int) ($counts[$s->value] ?? 0) }})
            </button>
        @endforeach
        <input wire:model.live.debounce.400ms="search" type="search" placeholder="Search name, e-mail or subject" class="ml-auto rounded-md border-gray-300 text-sm">
    </div>

    @if ($viewing)
        <div class="bg-white rounded-lg border border-gray-200 p-5 mb-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold">{{ $viewing->subject ?: 'No subject' }}</h2>
                    <p class="text-sm text-gray-500">{{ $viewing->name }} · <a href="mailto:{{ $viewing->email }}" class="text-imperial-blue hover:underline">{{ $viewing->email }}</a>@if ($viewing->phone) · <span dir="ltr">{{ $viewing->phone }}</span>@endif</p>
                    <p class="text-xs text-gray-400">Received {{ $viewing->created_at->format('Y-m-d H:i') }}@if ($viewing->locale) · language {{ strtoupper($viewing->locale) }}@endif</p>
                </div>
                <button wire:click="closeView" class="text-sm text-gray-500 hover:underline">Close</button>
            </div>
            <p class="mt-4 whitespace-pre-line text-sm text-gray-800">{{ $viewing->message }}</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="mailto:{{ $viewing->email }}?subject={{ rawurlencode('Re: '.($viewing->subject ?: 'Your message to BIMYON')) }}" class="rounded-md bg-imperial-blue px-4 py-2 text-sm font-semibold text-white">Reply by e-mail</a>
                <button wire:click="markUnread({{ $viewing->id }})" class="rounded-md border border-gray-300 px-4 py-2 text-sm">Mark as unread</button>
                @if ($viewing->status->value !== 'archived')
                    <button wire:click="archive({{ $viewing->id }})" class="rounded-md border border-gray-300 px-4 py-2 text-sm">Archive</button>
                @endif
            </div>
        </div>
    @endif

    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">From</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Subject</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Received</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Status</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($messages as $message)
                    <tr wire:key="message-{{ $message->id }}" class="{{ $message->status->value === 'new' ? 'bg-amber-50/40' : '' }}">
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $message->name }}</div>
                            <div class="text-xs text-gray-500">{{ $message->email }}</div>
                        </td>
                        <td class="px-4 py-3">{{ \Illuminate\Support\Str::limit($message->subject ?: $message->message, 60) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $message->created_at->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3">{{ $message->status->label() }}</td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <button wire:click="view({{ $message->id }})" class="text-imperial-blue hover:underline">Open</button>
                            <button wire:click="delete({{ $message->id }})" wire:confirm="Delete this message permanently?" class="text-red-600 hover:underline">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">No messages.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $messages->links() }}</div>
</div>
