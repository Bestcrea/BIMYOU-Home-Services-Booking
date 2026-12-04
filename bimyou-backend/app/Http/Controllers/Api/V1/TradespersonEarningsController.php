<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TradespersonEarningsController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewEarnings', Payment::class);

        $earnings = Payment::query()
            ->where('status', PaymentStatus::Captured)
            ->whereHas('booking', fn ($query) => $query->where('tradesperson_id', $request->user()?->id))
            ->with(['booking.category', 'booking.client'])
            ->latest('paid_at')
            ->paginate(15);

        return PaymentResource::collection($earnings);
    }
}
