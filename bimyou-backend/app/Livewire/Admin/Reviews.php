<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\Review;
use App\Services\ReviewService;
use Livewire\WithPagination;

class Reviews extends AdminComponent
{
    use WithPagination;

    public function remove(int $reviewId, ReviewService $reviews): void
    {
        $review = Review::query()->findOrFail($reviewId);
        $reviews->remove($review);
        session()->flash('status', 'Review removed.');
    }

    public function render()
    {
        $reviews = Review::query()
            ->with(['client', 'tradesperson', 'booking'])
            ->latest()
            ->paginate(15);

        return view('livewire.admin.reviews', ['reviews' => $reviews]);
    }
}
