<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Account;

use App\Enums\BookingStatus;
use App\Enums\PriceType;
use App\Events\BookingStatusUpdated;
use App\Models\Booking;
use App\Models\PortfolioImage;
use App\Models\Review;
use App\Models\ServiceCategory;
use App\Models\TradespersonService;
use App\Policies\BookingStatusPolicy;
use App\Services\BookingNotificationService;
use App\Support\Uploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Professional dashboard: jobs, reviews, profile and photo, services and prices, portfolio.
 */
class ProController extends BaseController
{
    /* ----------------------------------------------------------------- jobs */

    /** Open requests from clients (the "requests" tab of the missions page). */
    public function requests(Request $request): View
    {
        $request->query->set('tab', 'requests');

        return $this->jobs($request);
    }

    public function jobs(Request $request): View
    {
        $user = $this->pro();
        $profile = $this->proProfile($user);

        $tab = (string) $request->query('tab', 'mine');
        $tab = in_array($tab, ['mine', 'requests'], true) ? $tab : 'mine';

        $status = (string) $request->query('status', '');
        $valid = array_map(fn (BookingStatus $s) => $s->value, BookingStatus::cases());
        $status = in_array($status, $valid, true) ? $status : '';

        $mine = Booking::query()
            ->where('tradesperson_id', $user->id)
            ->with(['category', 'client', 'payment'])
            ->latest();

        if ($status !== '') {
            $mine->where('status', $status);
        }

        $requests = Booking::query()
            ->whereIn('category_id', $profile->services()->pluck('category_id'))
            ->where('status', BookingStatus::Pending)
            ->whereNull('tradesperson_id')
            ->with(['category', 'client'])
            ->latest()
            ->limit(30)
            ->get();

        return view('account.pro.jobs', [
            'tab' => $tab,
            'jobs' => $mine->paginate(10)->withQueryString(),
            'requests' => $requests,
            'status' => $status,
            'statuses' => BookingStatus::cases(),
        ]);
    }

    public function jobStatus(Request $request, Booking $booking, BookingStatusPolicy $policy, BookingNotificationService $notifications): RedirectResponse
    {
        $user = $this->pro();

        $data = $request->validate([
            'status' => ['required', Rule::in([
                BookingStatus::Accepted->value,
                BookingStatus::InProgress->value,
                BookingStatus::Completed->value,
                BookingStatus::Cancelled->value,
            ])],
        ]);

        $to = BookingStatus::from($data['status']);

        $policy->assertTransition($booking, $to);
        abort_unless(Gate::forUser($user)->allows('updateStatus', [$booking, $to]), 403);

        if ($to === BookingStatus::Accepted && $booking->tradesperson_id === null) {
            $booking->tradesperson_id = $user->id;
        }

        $booking->status = $to;
        $booking->save();

        $notifications->notifyStatusChanged($booking, $user);
        BookingStatusUpdated::dispatch($booking);

        return back()->with('status', __('The job was updated.'));
    }

    public function reviews(): View
    {
        $user = $this->pro();

        return view('account.pro.reviews', [
            'reviews' => Review::query()->where('tradesperson_id', $user->id)->with(['client', 'booking.category'])->latest()->paginate(10),
            'average' => (float) Review::query()->where('tradesperson_id', $user->id)->avg('rating'),
            'total' => Review::query()->where('tradesperson_id', $user->id)->count(),
        ]);
    }

    /* -------------------------------------------------------------- profile */

    public function profile(): View
    {
        $user = $this->pro();

        return view('account.pro.profile', [
            'user' => $user,
            'profile' => $this->proProfile($user),
            'cities' => \App\Support\PublicSite::cities(),
            'commissionPct' => \App\Support\Pricing::pct(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $this->pro();
        $profile = $this->proProfile($user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+().\-\s]{6,40}$/', Rule::unique('users', 'phone')->ignore($user->id)],
            'bio' => ['nullable', 'string', 'max:2000'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:120'],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
            'service_radius_km' => ['nullable', 'integer', 'min:1', 'max:200'],
        ], [], [
            'name' => __('Name'), 'phone' => __('Phone'), 'bio' => __('About you'), 'address' => __('Address'),
            'city' => __('City'), 'years_experience' => __('Years of experience'), 'service_radius_km' => __('Service radius (km)'),
        ]);

        $user->forceFill(['name' => $data['name'], 'phone' => $data['phone'] ?: null])->save();

        $profile->forceFill([
            'bio' => $data['bio'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'years_experience' => (int) ($data['years_experience'] ?? $profile->years_experience ?? 0),
            'service_radius_km' => (int) ($data['service_radius_km'] ?? $profile->service_radius_km ?? 20),
        ])->save();

        return back()->with('status', __('Your profile was saved.'));
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $user = $this->me();

        $request->validate(['avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']], [], ['avatar' => __('Photo')]);

        $old = $user->avatar_path;
        $path = $request->file('avatar')->store('avatars', Uploads::disk());
        $user->forceFill(['avatar_path' => $path])->save();

        if ($old) {
            Storage::disk(Uploads::disk())->delete($old);
        }

        return back()->with('status', __('Your photo was updated.'));
    }

    public function removeAvatar(): RedirectResponse
    {
        $user = $this->me();

        if ($user->avatar_path) {
            Storage::disk(Uploads::disk())->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }

        return back()->with('status', __('Your photo was removed.'));
    }

    /* ------------------------------------------------------------- services */

    public function myServices(Request $request): View
    {
        $user = $this->pro();
        $profile = $this->proProfile($user);

        $services = $profile->services()->with(['category', 'images'])->get()->sortBy(fn ($s) => $s->category?->name)->values();

        $editing = null;
        if ($request->filled('edit')) {
            $editing = $services->firstWhere('id', (int) $request->query('edit'));
        }

        $used = $services->pluck('category_id')->all();

        $categories = ServiceCategory::query()
            ->orderBy('name')
            ->get()
            ->filter(fn (ServiceCategory $c) => $editing !== null ? true : ! in_array($c->id, $used, true))
            ->values();

        return view('account.pro.services', [
            'services' => $services,
            'editing' => $editing,
            'categories' => $categories,
            'cities' => \App\Support\PublicSite::cities(),
        ]);
    }

    public function storeService(Request $request): RedirectResponse
    {
        $profile = $this->proProfile($this->pro());

        $data = $this->validateService($request, $profile->id);
        $cover = $this->storeCover($request);

        $service = $profile->services()->create($data + ['is_active' => true, 'cover_path' => $cover]);
        $this->storeGallery($service, $request);

        return redirect()->route('dash.my-services')->with('status', __('Service added.'));
    }

    public function updateService(Request $request, TradespersonService $service): RedirectResponse
    {
        $profile = $this->proProfile($this->pro());
        abort_unless($service->tradesperson_id === $profile->id, 404);

        $data = $this->validateService($request, $profile->id, $service->id);

        $oldCover = $service->cover_path;
        $newCover = $this->storeCover($request);

        if ($newCover !== null) {
            $data['cover_path'] = $newCover;
        } elseif ($request->boolean('remove_cover')) {
            $data['cover_path'] = null;
        }

        $service->fill($data)->save();
        $this->removeGallery($service, (array) $request->input('remove_image_ids', []));
        $this->storeGallery($service, $request);

        if ($oldCover && ($newCover !== null || $request->boolean('remove_cover'))) {
            Storage::disk(Uploads::disk())->delete($oldCover);
        }

        return redirect()->route('dash.my-services')->with('status', __('Service updated.'));
    }

    public function toggleService(TradespersonService $service): RedirectResponse
    {
        $profile = $this->proProfile($this->pro());
        abort_unless($service->tradesperson_id === $profile->id, 404);

        $service->forceFill(['is_active' => ! $service->is_active])->save();

        return back()->with('status', $service->is_active ? __('Service is now visible.') : __('Service is now hidden.'));
    }

    public function destroyService(TradespersonService $service): RedirectResponse
    {
        $profile = $this->proProfile($this->pro());
        abort_unless($service->tradesperson_id === $profile->id, 404);

        $cover = $service->cover_path;
        $service->delete();

        if ($cover) {
            Storage::disk(Uploads::disk())->delete($cover);
        }

        return redirect()->route('dash.my-services')->with('status', __('Service removed.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateService(Request $request, int $profileId, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'category_id' => [
                'required', 'integer', 'exists:service_categories,id',
                Rule::unique('tradesperson_services', 'category_id')->where('tradesperson_id', $profileId)->ignore($ignoreId),
            ],
            'title' => ['nullable', 'string', 'max:120'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'price_type' => ['required', Rule::enum(PriceType::class)],
            'price' => ['nullable', 'required_unless:price_type,quote', 'numeric', 'min:0', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'availability' => ['nullable', 'string', 'max:255'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [], [
            'category_id' => __('Category'), 'title' => __('Title'), 'cover' => __('Cover image'), 'price_type' => __('Price type'), 'price' => __('Price'),
            'description' => __('Description'), 'address' => __('Address'), 'city' => __('City'),
            'phone' => __('Phone'), 'whatsapp' => __('WhatsApp number'), 'availability' => __('Availability'), 'images' => __('Photos'),
        ]);

        $quote = $data['price_type'] === PriceType::Quote->value;

        return [
            'category_id' => (int) $data['category_id'],
            'title' => filled($data['title'] ?? null) ? trim((string) $data['title']) : null,
            'price_type' => $data['price_type'],
            'base_price' => $quote ? 0 : (int) round(((float) ($data['price'] ?? 0)) * 100),
            'description' => $data['description'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'phone' => $data['phone'] ?? null,
            'whatsapp' => $data['whatsapp'] ?? null,
            'availability' => $data['availability'] ?? null,
        ];
    }

    /**
     * Photos of the gallery (up to 8 per request), kept in the order they were added.
     */
    private function storeGallery(TradespersonService $service, Request $request): void
    {
        $order = (int) $service->images()->max('sort_order');

        foreach (array_values(array_filter((array) $request->file('images', []))) as $file) {
            // The gallery holds at most 8 photos in total.
            if ($service->images()->count() >= 8) {
                break;
            }

            $path = $file->store('services/'.$service->id, Uploads::disk());

            if ($path !== false) {
                $service->images()->create(['path' => $path, 'sort_order' => ++$order]);
            }
        }
    }

    /**
     * @param  array<int, mixed>  $ids
     */
    private function removeGallery(TradespersonService $service, array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $service->images()->whereIn('id', array_map('intval', $ids))->get()->each(function ($image): void {
            Storage::disk(Uploads::disk())->delete($image->path);
            $image->delete();
        });
    }

    private function storeCover(Request $request): ?string
    {
        $file = $request->file('cover');

        return $file !== null ? $file->store('services', Uploads::disk()) : null;
    }

    /* ------------------------------------------------------------ portfolio */

    public function portfolio(): View
    {
        $profile = $this->proProfile($this->pro());

        return view('account.pro.portfolio', [
            'images' => $profile->portfolioImages()->get(),
            'limit' => PortfolioImage::LIMIT,
        ]);
    }

    public function storePortfolio(Request $request): RedirectResponse
    {
        $profile = $this->proProfile($this->pro());

        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:'.PortfolioImage::LIMIT],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'caption' => ['nullable', 'string', 'max:160'],
        ], [], ['images' => __('Photos'), 'images.*' => __('Photos'), 'caption' => __('Caption')]);

        $current = $profile->portfolioImages()->count();
        $files = $request->file('images', []);

        if ($current + count($files) > PortfolioImage::LIMIT) {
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

        return back()->with('status', __('Photos added to your portfolio.'));
    }

    public function updatePortfolio(Request $request, PortfolioImage $image): RedirectResponse
    {
        $profile = $this->proProfile($this->pro());
        abort_unless($image->tradesperson_id === $profile->id, 404);

        $data = $request->validate(['caption' => ['nullable', 'string', 'max:160']], [], ['caption' => __('Caption')]);
        $image->forceFill(['caption' => $data['caption'] ?: null])->save();

        return back()->with('status', __('Caption saved.'));
    }

    public function destroyPortfolio(PortfolioImage $image): RedirectResponse
    {
        $profile = $this->proProfile($this->pro());
        abort_unless($image->tradesperson_id === $profile->id, 404);

        Storage::disk(Uploads::disk())->delete($image->path);
        $image->delete();

        return back()->with('status', __('Photo removed.'));
    }
}
