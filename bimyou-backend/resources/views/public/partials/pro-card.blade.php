@php
    /** @var \App\Models\TradespersonProfile $profile */
    $proName = (string) $profile->user->name;
    $reviewCount = (int) ($profile->reviews_count ?? 0);
    $hasRating = $reviewCount > 0 && (float) $profile->rating_avg > 0;
    $cardServices = $profile->services->take(3);
    $moreServices = $profile->services->count() - $cardServices->count();
@endphp
<article class="card flex h-full flex-col p-5">
    <div class="flex items-center gap-3">
        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-imperial-blue text-lg font-bold text-bimyon-gold" aria-hidden="true">{{ \App\Support\PublicSite::initial($proName) }}</span>
        <div class="min-w-0">
            <h2 class="truncate text-lg font-bold text-bimyon-ink">
                <a href="{{ route('professionals.show', $profile->user_id) }}" class="hover:text-imperial-blue hover:underline">{{ $proName }}</a>
            </h2>
            <p class="inline-flex items-center gap-1 text-xs font-bold text-green-700">
                @include('public.partials.icon', ['icon' => 'check-circle', 'iconSize' => 'h-4 w-4'])
                {{ __('Verified') }}
            </p>
        </div>
    </div>

    <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-bimyon-muted">
        @if ($hasRating)
            <span class="inline-flex items-center gap-1.5 font-medium text-bimyon-gold-text">
                @include('public.partials.stars', ['rating' => $profile->rating_avg, 'starClass' => 'text-sm'])
                <span dir="ltr">{{ number_format((float) $profile->rating_avg, 1) }}</span>
                <span class="font-normal text-bimyon-muted">({{ $reviewCount }})</span>
            </span>
        @endif
        <span>{{ __('Years of experience: :years', ['years' => $profile->years_experience]) }}</span>
        <span>{{ __('Completed jobs: :count', ['count' => $profile->jobs_completed]) }}</span>
    </div>

    @if ($profile->bio)
        <p class="mt-3 line-clamp-2 text-sm text-bimyon-ink">{{ $profile->bio }}</p>
    @endif

    @if ($cardServices->isNotEmpty())
        <ul class="mt-3 space-y-1 text-sm">
            @foreach ($cardServices as $service)
                <li class="flex items-baseline justify-between gap-3">
                    <span class="min-w-0 truncate text-bimyon-ink">{{ __($service->category?->name) }}</span>
                    <span class="shrink-0 text-bimyon-muted">{{ \App\Support\PublicSite::priceLabel($service->price_type, (int) $service->base_price, true) }}</span>
                </li>
            @endforeach
        </ul>
        @if ($moreServices > 0)
            <p class="mt-1 text-xs text-bimyon-muted">{{ __('+:count more services', ['count' => $moreServices]) }}</p>
        @endif
    @endif

    <div class="mt-auto pt-4">
        <a href="{{ route('professionals.show', $profile->user_id) }}" class="btn btn-sm btn-outline w-full">{{ __('View profile') }}</a>
    </div>
</article>
