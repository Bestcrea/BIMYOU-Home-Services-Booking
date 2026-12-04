<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\BillingPeriod;
use App\Enums\PlanAudience;
use App\Models\Plan;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class Plans extends AdminComponent
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $audience = 'client';

    public string $name = '';

    public string $description = '';

    /** Major units typed by the admin (e.g. "49.00"); empty = no fixed price. */
    public string $price = '';

    public string $price_note = '';

    public string $billing_period = '';

    /** One feature per line. */
    public string $features = '';

    public bool $is_featured = false;

    public bool $is_active = true;

    public int $sort_order = 0;

    public function create(): void
    {
        $this->resetForm();
        $this->sort_order = (int) Plan::query()->max('sort_order') + 1;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $plan = Plan::query()->findOrFail($id);

        $this->editingId = $plan->id;
        $this->audience = $plan->audience->value;
        $this->name = $plan->name;
        $this->description = (string) $plan->description;
        $this->price = $plan->price_minor === null ? '' : number_format($plan->price_minor / 100, 2, '.', '');
        $this->price_note = (string) $plan->price_note;
        $this->billing_period = $plan->billing_period?->value ?? '';
        $this->features = implode("\n", $plan->featureList());
        $this->is_featured = $plan->is_featured;
        $this->is_active = $plan->is_active;
        $this->sort_order = $plan->sort_order;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate([
            'audience' => ['required', Rule::enum(PlanAudience::class)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'price_note' => ['nullable', 'string', 'max:120'],
            'billing_period' => ['nullable', Rule::enum(BillingPeriod::class)],
            'features' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:1000'],
        ]);

        $attributes = [
            'audience' => $this->audience,
            'name' => $this->name,
            'description' => $this->description !== '' ? $this->description : null,
            'price_minor' => $this->price === '' ? null : (int) round(((float) $this->price) * 100),
            'price_note' => $this->price_note !== '' ? $this->price_note : null,
            'billing_period' => $this->billing_period !== '' ? $this->billing_period : null,
            'features' => $this->featureLines(),
            'is_featured' => $this->is_featured,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];

        if ($this->editingId !== null) {
            Plan::query()->findOrFail($this->editingId)->update($attributes);
            session()->flash('status', 'Plan updated.');
        } else {
            Plan::query()->create($attributes + ['slug' => $this->uniqueSlug($this->name)]);
            session()->flash('status', 'Plan created.');
        }

        $this->resetForm();
    }

    public function toggleActive(int $id): void
    {
        $plan = Plan::query()->findOrFail($id);
        $plan->update(['is_active' => ! $plan->is_active]);
    }

    public function delete(int $id): void
    {
        Plan::query()->findOrFail($id)->delete();
        session()->flash('status', 'Plan deleted.');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    /**
     * @return list<string>
     */
    private function featureLines(): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $this->features) ?: [];

        return array_values(array_filter(array_map('trim', $lines), static fn (string $line): bool => $line !== ''));
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'plan';
        $slug = $base;
        $i = 2;

        while (Plan::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function resetForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->audience = PlanAudience::Client->value;
        $this->name = '';
        $this->description = '';
        $this->price = '';
        $this->price_note = '';
        $this->billing_period = '';
        $this->features = '';
        $this->is_featured = false;
        $this->is_active = true;
        $this->sort_order = 0;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.plans', [
            'plans' => Plan::query()->ordered()->get(),
            'audiences' => PlanAudience::cases(),
            'periods' => BillingPeriod::cases(),
        ]);
    }
}
