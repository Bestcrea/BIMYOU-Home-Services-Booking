<div>
    <h1 class="text-2xl font-bold text-imperial-blue mb-6">Verification Queue</h1>

    @if ($profiles->isEmpty())
        <p class="text-gray-500">No pending verifications.</p>
    @else
        <div class="space-y-4">
            @foreach ($profiles as $profile)
                <div class="bg-white rounded-lg border border-gray-200 p-5" wire:key="profile-{{ $profile->id }}">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="font-semibold text-lg">{{ $profile->user->name }}</h2>
                            <p class="text-sm text-gray-500">{{ $profile->user->email }} · {{ $profile->user->phone }}</p>
                            <p class="text-sm text-gray-600 mt-1">{{ $profile->years_experience }} years experience · {{ $profile->service_radius_km }} km radius</p>
                            @if ($profile->bio)
                                <p class="text-sm text-gray-700 mt-2">{{ $profile->bio }}</p>
                            @endif
                        </div>
                        <div class="flex gap-2">
                            <button wire:click="approve({{ $profile->id }})" class="rounded-md bg-green-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-green-700">Approve</button>
                            <button wire:click="reject({{ $profile->id }})" class="rounded-md bg-red-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-700">Reject</button>
                        </div>
                    </div>
                    @if ($profile->documents->isNotEmpty())
                        <div class="mt-4 border-t border-gray-100 pt-4">
                            <p class="text-sm font-medium text-gray-700 mb-2">Documents</p>
                            <ul class="space-y-1 text-sm">
                                @foreach ($profile->documents as $document)
                                    <li>
                                        <span class="text-gray-600">{{ $document->type->value }}</span>
                                        —
                                        <a href="{{ route('admin.documents.file', $document) }}" target="_blank" class="text-imperial-blue hover:underline">View</a>
                                        <span class="text-gray-400">({{ $document->status->value }})</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $profiles->links() }}</div>
    @endif
</div>
