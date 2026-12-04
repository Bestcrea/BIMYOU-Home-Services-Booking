<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\Slider;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Sliders extends AdminComponent
{
    use WithFileUploads, WithPagination;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $link_url = '';

    public $image = null;

    public bool $is_active = true;

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $slider = Slider::query()->findOrFail($id);
        $this->editingId = $slider->id;
        $this->title = $slider->title;
        $this->link_url = (string) $slider->link_url;
        $this->is_active = $slider->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'link_url' => ['nullable', 'url', 'max:255'],
            'image' => [$this->editingId === null ? 'required' : 'nullable', 'image', 'max:4096'],
        ]);

        $attributes = [
            'title' => $this->title,
            'link_url' => $this->link_url ?: null,
            'is_active' => $this->is_active,
        ];

        if ($this->image !== null) {
            $attributes['image_path'] = $this->image->store('sliders', config('bimyou.uploads_disk'));
        }

        if ($this->editingId !== null) {
            Slider::query()->findOrFail($this->editingId)->update($attributes);
            session()->flash('status', 'Slider updated.');
        } else {
            $attributes['sort_order'] = (int) Slider::query()->max('sort_order') + 1;
            Slider::query()->create($attributes);
            session()->flash('status', 'Slider created.');
        }

        $this->resetForm();
    }

    public function toggleActive(int $id): void
    {
        $slider = Slider::query()->findOrFail($id);
        $slider->update(['is_active' => ! $slider->is_active]);
    }

    public function moveUp(int $id): void
    {
        $this->swapWithNeighbor($id, previous: true);
    }

    public function moveDown(int $id): void
    {
        $this->swapWithNeighbor($id, previous: false);
    }

    public function delete(int $id): void
    {
        $slider = Slider::query()->findOrFail($id);

        if ($slider->image_path) {
            Storage::disk(config('bimyou.uploads_disk'))->delete($slider->image_path);
        }

        $slider->delete();
        session()->flash('status', 'Slider deleted.');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function swapWithNeighbor(int $id, bool $previous): void
    {
        $slider = Slider::query()->findOrFail($id);

        $neighbor = Slider::query()
            ->when(
                $previous,
                fn ($q) => $q->where('sort_order', '<', $slider->sort_order)->orderByDesc('sort_order'),
                fn ($q) => $q->where('sort_order', '>', $slider->sort_order)->orderBy('sort_order'),
            )
            ->first();

        if ($neighbor === null) {
            return;
        }

        [$a, $b] = [$slider->sort_order, $neighbor->sort_order];
        $slider->update(['sort_order' => $b]);
        $neighbor->update(['sort_order' => $a]);
    }

    private function resetForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->title = '';
        $this->link_url = '';
        $this->image = null;
        $this->is_active = true;
    }

    public function render()
    {
        return view('livewire.admin.sliders', [
            'sliders' => Slider::query()->orderBy('sort_order')->paginate(20),
        ]);
    }
}
