<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\PropertyInquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\AgentReview;
use App\Models\PropertyInquiry;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Reviews of a real-estate agent. Verified: written by a client whose visit
 * request was accepted by this agent.
 */
class AgentReviewController extends Controller
{
    public function index(int $user): JsonResponse
    {
        $agent = $this->agent($user);

        $reviews = AgentReview::query()->where('agent_id', $agent->id)->with('client:id,name')->latest()->paginate(10);

        return response()->json([
            'data' => $reviews->getCollection()->map(fn (AgentReview $r) => $this->format($r))->values(),
            'meta' => [
                'current_page' => $reviews->currentPage(),
                'last_page' => $reviews->lastPage(),
                'per_page' => $reviews->perPage(),
                'total' => $reviews->total(),
                'rating_avg' => round((float) ($agent->agentProfile?->rating_avg ?? 0), 2),
            ],
        ]);
    }

    public function store(Request $request, int $user): JsonResponse
    {
        $agent = $this->agent($user);
        $me = $request->user();

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_if($me->id === $agent->id, 403, __('api.agent_review_forbidden'));

        $inquiry = PropertyInquiry::query()
            ->where('user_id', $me->id)
            ->where('status', PropertyInquiryStatus::Accepted->value)
            ->whereHas('property', fn ($q) => $q->where('user_id', $agent->id))
            ->latest('id')
            ->first();

        abort_if($inquiry === null, 403, __('api.agent_review_forbidden'));
        abort_if(AgentReview::query()->where('agent_id', $agent->id)->where('client_id', $me->id)->exists(), 422, __('api.agent_review_exists'));

        $review = AgentReview::query()->create([
            'agent_id' => $agent->id,
            'client_id' => $me->id,
            'property_inquiry_id' => $inquiry->id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        $average = (float) AgentReview::query()->where('agent_id', $agent->id)->avg('rating');
        $agent->agentProfile?->forceFill(['rating_avg' => round($average, 2)])->save();

        return response()->json(['data' => $this->format($review->load('client:id,name'))], 201);
    }

    private function agent(int $id): User
    {
        return User::query()
            ->where('status', \App\Enums\UserStatus::Active->value)
            ->whereHas('agentProfile', fn ($p) => $p->where('verification_status', \App\Enums\VerificationStatus::Approved->value))
            ->with('agentProfile')
            ->findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    private function format(AgentReview $review): array
    {
        return [
            'id' => $review->id,
            'rating' => $review->rating,
            'comment' => $review->comment,
            'verified' => $review->property_inquiry_id !== null,
            'client' => ['id' => $review->client?->id, 'name' => $review->client?->name],
            'created_at' => $review->created_at?->toIso8601String(),
        ];
    }
}
