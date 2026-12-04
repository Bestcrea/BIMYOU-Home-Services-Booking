<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\PortfolioImageResource;
use App\Models\PortfolioImage;
use App\Models\TradespersonProfile;
use App\Models\User;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Photos of the professional's past work, shown on the public profile. */
class TradespersonPortfolioController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return PortfolioImageResource::collection($this->profile($request)->portfolioImages()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $profile = $this->profile($request);

        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:'.PortfolioImage::LIMIT],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'caption' => ['nullable', 'string', 'max:160'],
        ]);

        $files = $request->file('images', []);

        if ($profile->portfolioImages()->count() + count($files) > PortfolioImage::LIMIT) {
            throw ValidationException::withMessages([
                'images' => [__('You can keep up to :count photos in your portfolio.', ['count' => PortfolioImage::LIMIT])],
            ]);
        }

        $order = (int) $profile->portfolioImages()->max('sort_order');

        foreach ($files as $file) {
            $profile->portfolioImages()->create([
                'path' => $file->store('portfolio', Uploads::disk()),
                'caption' => $request->input('caption') ?: null,
                'sort_order' => ++$order,
            ]);
        }

        return PortfolioImageResource::collection($profile->portfolioImages()->get())
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, PortfolioImage $image): PortfolioImageResource
    {
        $profile = $this->profile($request);
        abort_unless($image->tradesperson_id === $profile->id, 404);

        $data = $request->validate(['caption' => ['nullable', 'string', 'max:160']]);
        $image->forceFill(['caption' => ($data['caption'] ?? null) ?: null])->save();

        return new PortfolioImageResource($image);
    }

    public function destroy(Request $request, PortfolioImage $image): JsonResponse
    {
        $profile = $this->profile($request);
        abort_unless($image->tradesperson_id === $profile->id, 404);

        Storage::disk(Uploads::disk())->delete($image->path);
        $image->delete();

        return response()->json(status: 204);
    }

    private function profile(Request $request): TradespersonProfile
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->role === UserRole::Tradesperson, 403);

        $profile = $user->tradespersonProfile;
        abort_if($profile === null, 404);

        return $profile;
    }
}
