<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Services\PropertyService;
use App\Support\PublicSite;
use Livewire\WithPagination;

/**
 * Moderation of the real-estate listings published by professionals.
 */
class Properties extends AdminComponent
{
    use WithPagination;

    /** Filter: a PropertyStatus value, or "all". */
    public string $status = 'pending';

    public string $search = '';

    public ?int $viewingId = null;

    public ?int $rejectingId = null;

    public string $reason = '';

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function view(int $id): void
    {
        $this->viewingId = Property::query()->findOrFail($id)->id;
        $this->rejectingId = null;
        $this->reason = '';
    }

    public function closeView(): void
    {
        $this->viewingId = null;
        $this->rejectingId = null;
        $this->reason = '';
    }

    public function approve(int $id, PropertyService $properties): void
    {
        $properties->approve(Property::query()->findOrFail($id), auth()->user());

        session()->flash('status', 'Listing approved and published.');
        $this->closeView();
    }

    public function startReject(int $id): void
    {
        $this->viewingId = Property::query()->findOrFail($id)->id;
        $this->rejectingId = $this->viewingId;
        $this->reason = '';
    }

    public function reject(PropertyService $properties): void
    {
        $this->validate(['reason' => ['nullable', 'string', 'max:500']]);

        abort_if($this->rejectingId === null, 422);

        $properties->reject(Property::query()->findOrFail($this->rejectingId), auth()->user(), $this->reason);

        session()->flash('status', 'Listing rejected.');
        $this->closeView();
    }

    public function toggleFeatured(int $id): void
    {
        $property = Property::query()->findOrFail($id);
        $property->update(['is_featured' => ! $property->is_featured]);
    }

    public function delete(int $id): void
    {
        Property::query()->findOrFail($id)->delete();

        session()->flash('status', 'Listing deleted.');
        $this->closeView();
    }

    public function render()
    {
        $status = PropertyStatus::tryFrom($this->status);
        $search = trim($this->search);

        $properties = Property::query()
            ->with(['owner', 'images'])
            ->withCount('inquiries')
            ->when($status !== null, fn ($q) => $q->where('status', $status->value))
            ->when($search !== '', function ($q) use ($search): void {
                $like = PublicSite::likeContains($search);

                $q->where(function ($match) use ($like): void {
                    $match->whereRaw("title LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("city LIKE ? ESCAPE '!'", [$like])
                        ->orWhereHas('owner', fn ($owner) => $owner->whereRaw("name LIKE ? ESCAPE '!'", [$like]));
                });
            })
            ->latest('id')
            ->paginate(15);

        return view('livewire.admin.properties', [
            'properties' => $properties,
            'statuses' => PropertyStatus::cases(),
            'viewing' => $this->viewingId ? Property::query()->with(['owner', 'images', 'reviewer'])->find($this->viewingId) : null,
            'counts' => Property::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }
}
