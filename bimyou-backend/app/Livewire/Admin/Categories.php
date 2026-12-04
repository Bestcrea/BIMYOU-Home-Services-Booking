<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\ServiceCategory;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Categories extends AdminComponent
{
    use WithFileUploads;
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    /** '' = all, 'top' = top-level only, otherwise the id of a parent category. */
    public string $parentFilter = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $icon = '';

    public ?int $parent_id = null;

    public bool $showImport = false;

    public $importFile = null;

    /** @var array{created: int, updated: int, errors: list<string>}|null */
    public ?array $importReport = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingParentFilter(): void
    {
        $this->resetPage();
    }

    // ------------------------------------------------------------ add / edit

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $category = ServiceCategory::query()->findOrFail($id);
        $this->resetForm();
        $this->editingId = $category->id;
        $this->name = (string) $category->name;
        $this->slug = (string) $category->slug;
        $this->icon = (string) ($category->icon ?? '');
        $this->parent_id = $category->parent_id;
        $this->showForm = true;
    }

    public function save(): void
    {
        $slug = trim($this->slug) === '' ? Str::slug($this->name) : Str::slug($this->slug);
        $this->slug = $slug;

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('service_categories', 'slug')->ignore($this->editingId)],
            'icon' => ['nullable', 'string', 'max:255'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('service_categories', 'id')->whereNull('parent_id'),
                Rule::notIn($this->editingId !== null ? [$this->editingId] : []),
            ],
        ], [], [
            'name' => __('Name'),
            'slug' => __('Slug'),
            'icon' => __('Icon'),
            'parent_id' => __('Parent'),
        ]);

        $data = [
            'name' => trim($this->name),
            'slug' => $slug,
            'icon' => trim($this->icon) === '' ? null : trim($this->icon),
            'parent_id' => $this->parent_id,
        ];

        if ($this->editingId !== null) {
            $category = ServiceCategory::query()->findOrFail($this->editingId);

            // A category that already has sub-categories stays top-level.
            if ($data['parent_id'] !== null && $category->children()->exists()) {
                $this->addError('parent_id', __('This category has sub-categories, so it cannot be placed under another one.'));

                return;
            }

            $category->update($data);
            session()->flash('status', __('Category updated.'));
        } else {
            ServiceCategory::query()->create($data);
            session()->flash('status', __('Category created.'));
        }

        $this->closeForm();
    }

    public function closeForm(): void
    {
        $this->resetForm();
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    // ---------------------------------------------------------------- delete

    public function delete(int $id): void
    {
        $category = ServiceCategory::query()->findOrFail($id);

        if ($category->isRealEstate()) {
            session()->flash('status', __('The real-estate category is part of the site and cannot be deleted.'));

            return;
        }

        if ($category->children()->exists()) {
            session()->flash('status', __('Delete or move its sub-categories first.'));

            return;
        }

        if ($category->bookings()->exists() || $category->tradespersonServices()->exists()) {
            session()->flash('status', __('This category is used by bookings or by professionals’ services and cannot be deleted.'));

            return;
        }

        $category->delete();
        session()->flash('status', __('Category deleted.'));
    }

    // ------------------------------------------------------------------- CSV

    public function exportCsv(): StreamedResponse
    {
        $rows = $this->filtered()->with('parent')->orderBy('id')->cursor()->map(fn (ServiceCategory $c): array => [
            $c->id,
            $c->name,
            $c->slug,
            $c->icon,
            $c->parent?->slug,
        ]);

        return Csv::download('categories-'.now()->format('Y-m-d').'.csv', ['id', 'name', 'slug', 'icon', 'parent_slug'], $rows);
    }

    public function templateCsv(): StreamedResponse
    {
        return Csv::download('categories-import-template.csv', ['name', 'slug', 'icon', 'parent_slug'], [
            ['Plumbing', 'plumbing', 'icons/plumbing.svg', ''],
            ['Leak repair', 'plumbing-leak-repair', '', 'plumbing'],
        ]);
    }

    public function openImport(): void
    {
        $this->showImport = true;
        $this->importFile = null;
        $this->importReport = null;
        $this->resetErrorBag();
    }

    public function closeImport(): void
    {
        $this->showImport = false;
        $this->importFile = null;
        $this->importReport = null;
    }

    public function import(): void
    {
        $this->validate(['importFile' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);

        $parsed = Csv::read($this->importFile->getRealPath());
        $created = 0;
        $updated = 0;
        $errors = [];

        foreach ($parsed['rows'] as $i => $row) {
            $line = $i + 2;
            $name = trim((string) ($row['name'] ?? ''));
            $slug = Str::slug(trim((string) ($row['slug'] ?? '')) ?: $name);
            $parentSlug = trim((string) ($row['parent_slug'] ?? ''));
            $icon = trim((string) ($row['icon'] ?? ''));

            $validator = Validator::make(
                ['name' => $name, 'slug' => $slug, 'icon' => $icon === '' ? null : $icon],
                ['name' => ['required', 'string', 'max:255'], 'slug' => ['required', 'string', 'max:255'], 'icon' => ['nullable', 'string', 'max:255']],
            );

            if ($validator->fails()) {
                $errors[] = __('Line :line: :message', ['line' => $line, 'message' => $validator->errors()->first()]);

                continue;
            }

            $parentId = null;

            if ($parentSlug !== '') {
                $parent = ServiceCategory::query()->where('slug', $parentSlug)->whereNull('parent_id')->first();

                if ($parent === null) {
                    $errors[] = __('Line :line: :message', ['line' => $line, 'message' => __('Parent category not found.')]);

                    continue;
                }

                $parentId = $parent->id;
            }

            $existing = ServiceCategory::query()->where('slug', $slug)->first();

            if ($existing !== null) {
                // Only the name, icon and parent change; a category with sub-categories stays top-level.
                $existing->update([
                    'name' => $name,
                    'icon' => $icon === '' ? $existing->icon : $icon,
                    'parent_id' => $existing->children()->exists() || $parentId === $existing->id ? $existing->parent_id : $parentId,
                ]);
                $updated++;

                continue;
            }

            ServiceCategory::query()->create(['name' => $name, 'slug' => $slug, 'icon' => $icon === '' ? null : $icon, 'parent_id' => $parentId]);
            $created++;
        }

        $this->importReport = ['created' => $created, 'updated' => $updated, 'errors' => array_slice($errors, 0, 20)];
        $this->importFile = null;
    }

    // ------------------------------------------------------------------ view

    public function render()
    {
        return view('livewire.admin.categories', [
            'categories' => $this->filtered()->with('parent')->withCount(['children', 'tradespersonServices'])->orderBy('name')->paginate(20),
            'parents' => ServiceCategory::query()->whereNull('parent_id')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * @return Builder<ServiceCategory>
     */
    private function filtered(): Builder
    {
        return ServiceCategory::query()
            ->when($this->search !== '', function (Builder $query): void {
                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $this->search).'%';
                $query->where(function (Builder $q) use ($like): void {
                    $q->whereRaw("name like ? escape '!'", [$like])->orWhereRaw("slug like ? escape '!'", [$like]);
                });
            })
            ->when($this->parentFilter === 'top', fn (Builder $q) => $q->whereNull('parent_id'))
            ->when(ctype_digit($this->parentFilter), fn (Builder $q) => $q->where('parent_id', (int) $this->parentFilter));
    }

    private function resetForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->name = '';
        $this->slug = '';
        $this->icon = '';
        $this->parent_id = null;
        $this->resetErrorBag();
    }
}
