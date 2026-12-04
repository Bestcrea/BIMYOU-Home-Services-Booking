<div>
    <h1 class="text-2xl font-bold text-imperial-blue mb-6">Roles</h1>
    <p class="text-sm text-gray-600 mb-4">Assign or revoke support and finance sub-roles for admin staff accounts.</p>

    <div class="mb-4">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search staff…"
               class="rounded-md border-gray-300 shadow-sm text-sm">
    </div>

    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Name</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Email</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Roles</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($staff as $user)
                    <tr wire:key="staff-{{ $user->id }}">
                        <td class="px-4 py-3">{{ $user->name }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $user->email }}</td>
                        <td class="px-4 py-3">
                            @foreach ($user->getRoleNames() as $role)
                                <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs mr-1">{{ $role }}</span>
                            @endforeach
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            @if (! $user->hasRole('support'))
                                <button wire:click="assign({{ $user->id }}, 'support')" class="text-imperial-blue hover:underline">+ Support</button>
                            @else
                                <button wire:click="revoke({{ $user->id }}, 'support')" class="text-red-600 hover:underline">− Support</button>
                            @endif
                            @if (! $user->hasRole('finance'))
                                <button wire:click="assign({{ $user->id }}, 'finance')" class="text-imperial-blue hover:underline">+ Finance</button>
                            @else
                                <button wire:click="revoke({{ $user->id }}, 'finance')" class="text-red-600 hover:underline">− Finance</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $staff->links() }}</div>
</div>
