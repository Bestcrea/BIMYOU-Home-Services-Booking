<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreTradespersonServiceRequest;
use App\Http\Requests\Api\V1\UpdateTradespersonServiceRequest;
use App\Http\Resources\TradespersonServiceResource;
use App\Models\TradespersonService;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class TradespersonServiceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $profile = $request->user()?->tradespersonProfile;
        abort_if($profile === null, 404);

        return TradespersonServiceResource::collection(
            $profile->services()->with(['category', 'images'])->get(),
        );
    }

    public function store(StoreTradespersonServiceRequest $request): JsonResponse
    {
        $this->authorize('create', TradespersonService::class);

        $service = $request->user()->tradespersonProfile->services()->create([
            'category_id' => $request->integer('category_id'),
            'title' => filled($request->input('title')) ? trim((string) $request->input('title')) : null,
            'cover_path' => $request->hasFile('cover') ? $request->file('cover')->store('services', Uploads::disk()) : null,
            'price_type' => $request->input('price_type'),
            'base_price' => $request->integer('base_price'),
            'description' => $request->input('description'),
            'address' => $request->input('address'),
            'city' => $request->input('city'),
            'phone' => $request->input('phone'),
            'whatsapp' => $request->input('whatsapp'),
            'availability' => $request->input('availability'),
        ]);

        $this->storeImages($service, $request);

        return (new TradespersonServiceResource($service->load(['category', 'images'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateTradespersonServiceRequest $request, TradespersonService $service): TradespersonServiceResource
    {
        $this->authorize('update', $service);

        $service->fill($request->only(['category_id', 'price_type', 'base_price', 'description', 'address', 'city', 'phone', 'whatsapp', 'availability']));

        if ($request->has('title')) {
            $service->title = filled($request->input('title')) ? trim((string) $request->input('title')) : null;
        }

        if ($request->hasFile('cover')) {
            $old = $service->cover_path;
            $service->cover_path = $request->file('cover')->store('services', Uploads::disk());

            if ($old) {
                Storage::disk(Uploads::disk())->delete($old);
            }
        } elseif ($request->boolean('remove_cover') && $service->cover_path) {
            Storage::disk(Uploads::disk())->delete($service->cover_path);
            $service->cover_path = null;
        }

        $service->save();

        $this->removeImages($service, (array) $request->input('remove_image_ids', []));
        $this->storeImages($service, $request);

        return new TradespersonServiceResource($service->fresh(['category', 'images']));
    }

    public function destroy(TradespersonService $service): JsonResponse
    {
        $this->authorize('delete', $service);

        if ($service->cover_path) {
            Storage::disk(Uploads::disk())->delete($service->cover_path);
        }

        $this->removeImages($service, $service->images()->pluck('id')->all());
        $service->delete();

        return response()->json(status: 204);
    }

    /**
     * Photos of the gallery: the files go to the uploads disk, in order.
     */
    private function storeImages(TradespersonService $service, \Illuminate\Http\Request $request): void
    {
        $files = array_values(array_filter((array) $request->file('images', [])));
        $order = (int) $service->images()->max('sort_order');

        foreach ($files as $file) {
            $path = $file->store('services/'.$service->id, Uploads::disk());

            if ($path !== false) {
                $service->images()->create(['path' => $path, 'sort_order' => ++$order]);
            }
        }
    }

    /**
     * @param  list<int|string>  $ids
     */
    private function removeImages(TradespersonService $service, array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $service->images()->whereIn('id', $ids)->get()->each(function ($image): void {
            Storage::disk(Uploads::disk())->delete($image->path);
            $image->delete();
        });
    }

    public function toggleStatus(TradespersonService $service): TradespersonServiceResource
    {
        $this->authorize('update', $service);

        $service->forceFill(['is_active' => ! $service->is_active])->save();

        return new TradespersonServiceResource($service->fresh(['category', 'images']));
    }
}
