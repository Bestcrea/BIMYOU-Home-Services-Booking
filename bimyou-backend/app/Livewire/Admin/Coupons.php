<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\DiscountType;
use App\Models\Coupon;
use Illuminate\Support\Str;
use Livewire\WithPagination;

class Coupons extends AdminComponent
{
    use WithPagination;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $code = '';

    public string $discount_type = 'percent';

    public int $discount_value = 0;

    public ?int $max_uses = null;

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
        $coupon = Coupon::query()->findOrFail($id);
        $this->editingId = $coupon->id;
        $this->code = $coupon->code;
        $this->discount_type = $coupon->discount_type->value;
        $this->discount_value = $coupon->discount_value;
        $this->max_uses = $coupon->max_uses;
        $this->starts_at = $coupon->starts_at?->format('Y-m-d\TH:i') ?? '';
        $this->ends_at = $coupon->ends_at?->format('Y-m-d\TH:i') ?? '';
        $this->is_active = $coupon->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate([
            'code' => [
                'required', 'string', 'max:64',
                $this->editingId === null
                    ? 'unique:coupons,code'
                    : 'unique:coupons,code,'.$this->editingId,
            ],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => ['required', 'integer', 'min:1'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $attributes = [
            'code' => Str::upper($this->code),
            'discount_type' => DiscountType::from($this->discount_type),
            'discount_value' => $this->discount_value,
            'max_uses' => $this->max_uses,
            'starts_at' => $this->starts_at ?: null,
            'ends_at' => $this->ends_at ?: null,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId !== null) {
            Coupon::query()->findOrFail($this->editingId)->update($attributes);
            session()->flash('status', 'Coupon updated.');
        } else {
            $attributes['used_count'] = 0;
            Coupon::query()->create($attributes);
            session()->flash('status', 'Coupon created.');
        }

        $this->resetForm();
    }

    public function toggleActive(int $id): void
    {
        $coupon = Coupon::query()->findOrFail($id);
        $coupon->update(['is_active' => ! $coupon->is_active]);
    }

    public function delete(int $id): void
    {
        Coupon::query()->findOrFail($id)->delete();
        session()->flash('status', 'Coupon deleted.');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->code = '';
        $this->discount_type = 'percent';
        $this->discount_value = 0;
        $this->max_uses = null;
        $this->starts_at = '';
        $this->ends_at = '';
        $this->is_active = true;
    }

    public function render()
    {
        return view('livewire.admin.coupons', [
            'coupons' => Coupon::query()->latest()->paginate(20),
        ]);
    }
}
