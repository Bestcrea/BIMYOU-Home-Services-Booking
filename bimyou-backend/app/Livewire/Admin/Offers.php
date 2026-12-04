<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\Offer;
use App\Models\ServiceCategory;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Offers extends AdminComponent
{
    use WithFileUploads, WithPagination;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $description = '';

    public ?int $category_id = null;

    public $image = null;

    public string $starts_at = '';

    public string $ends_at = '';

    public bool $is_active = true;

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $offer = Offer::query()->findOrFail($id);
        $this->editingId = $offer->id;
        $this->title = $offer->title;
        $this->description = (string) $offer->description;
        $this->category_id = $offer->category_id;
        $this->starts_at = $offer->starts_at?->format('Y-m-d\TH:i') ?? '';
        $this->ends_at = $offer->ends_at?->format('Y-m-d\TH:i') ?? '';
        $this->is_active = $offer->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'image' => [$this->editingId === null ? 'nullable' : 'nullable', 'image', 'max:4096'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $attributes = [
            'title' => $this->title,
            'description' => $this->description ?: null,
            'category_id' => $this->category_id,
            'starts_at' => $this->starts_at ?: null,
            'ends_at' => $this->ends_at ?: null,
            'is_active' => $this->is_active,
        ];

        if ($this->image !== null) {
            $attributes['image_path'] = $this->image->store('offers', config('bimyou.uploads_disk'));
        }

        if ($this->editingId !== null) {
            Offer::query()->findOrFail($this->editingId)->update($attributes);
            session()->flash('status', 'Offer updated.');
        } else {
            Offer::query()->create($attributes);
            session()->flash('status', 'Offer created.');
        }

        $this->resetForm();
    }

    public function toggleActive(int $id): void
    {
        $offer = Offer::query()->findOrFail($id);
        $offer->update(['is_active' => ! $offer->is_active]);
    }

    public function delete(int $id): void
    {
        $offer = Offer::query()->findOrFail($id);

        if ($offer->image_path) {
            Storage::disk(config('bimyou.uploads_disk'))->delete($offer->image_path);
        }

        $offer->delete();
        session()->flash('status', 'Offer deleted.');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->title = '';
        $this->description = '';
        $this->category_id = null;
        $this->image = null;
        $this->starts_at = '';
        $this->ends_at = '';
        $this->is_active = true;
    }

    public function render()
    {
        return view('livewire.admin.offers', [
            'offers' => Offer::query()->with('category')->latest()->paginate(20),
            'categories' => ServiceCategory::query()->orderBy('name')->get(),
        ]);
    }
}
