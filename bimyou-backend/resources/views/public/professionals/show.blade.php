@extends('layouts.public')

@php
    $name = (string) $user->name;
    $categoryNames = $services->map(fn ($service) => __($service->category?->name))->filter()->unique()->values();
    $titleSuffix = $categoryNames->take(2)->implode(', ');
    $pageTitle = $titleSuffix !== '' ? $name.' — '.$titleSuffix : $name;
    $bioPlain = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $profile->bio)));
    $pageDescription = $bioPlain !== ''
        ? \Illuminate\Support\Str::limit($bioPlain, 155)
        : __(':name is a verified professional on BIMYON. See services, prices and reviews.', ['name' => $name]);
    $reviewPage = $reviews->currentPage();
    $canonical = $reviewPage > 1
        ? route('professionals.show', ['user' => $user->id, 'page' => $reviewPage])
        : route('professionals.show', ['user' => $user->id]);
@endphp

@section('title', $pageTitle)
@section('meta_description', $pageDescription)
@section('canonical', $canonical)
@section('og_type', 'profile')

@section('content')
<section class="border-b border-bimyon-line bg-gradient-to-b from-bimyon-soft to-white">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 md:py-14 lg:px-8">
        <nav class="mb-5 text-sm" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ route('services.index') }}" class="font-bold text-imperial-blue hover:underline">{{ __('Services') }}</a>
        </nav>
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
            @php $avatarUrl = \App\Support\Uploads::url($user->avatar_path); @endphp
            @if ($avatarUrl)
                <img src="{{ $avatarUrl }}" alt="" width="80" height="80" class="h-20 w-20 shrink-0 rounded-full shadow-card" style="object-fit: cover">
            @else
                <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-imperial-blue text-3xl font-bold text-bimyon-gold shadow-card" aria-hidden="true">{{ \App\Support\PublicSite::initial($name) }}</span>
            @endif
            <div class="min-w-0">
                <h1 dir="auto" class="text-3xl font-bold leading-snug text-bimyon-ink md:text-4xl">{{ $name }}</h1>
                <span class="mt-3 block h-1 w-14 rounded-full bg-bimyon-gold" aria-hidden="true"></span>
                @auth
                    @if (auth()->user()->role === \App\Enums\UserRole::Client)
                        @php $isFavorite = auth()->user()->favoriteTradespeople()->whereKey($user->id)->exists(); @endphp
                        <form method="POST" action="{{ route('dash.favorites.toggle', $user) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}">
                                <span aria-hidden="true">{{ $isFavorite ? '♥' : '♡' }}</span>
                                {{ $isFavorite ? __('Remove from favourites') : __('Add to favourites') }}
                            </button>
                        </form>
                    @endif
                @endauth
                <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-3 py-1 text-xs font-bold text-green-700 ring-1 ring-inset ring-green-600/20">
                        @include('public.partials.icon', ['icon' => 'check-circle', 'iconSize' => 'h-4 w-4'])
                        {{ __('Verified') }}
                    </span>
                    @if ($average !== null)
                        <span class="inline-flex items-center gap-2 text-sm font-medium text-bimyon-ink">
                            @include('public.partials.stars', ['rating' => $average, 'starClass' => 'text-lg'])
                            <span dir="ltr" class="font-bold">{{ number_format($average, 1) }}</span>
                            <span class="text-bimyon-muted">({{ $reviews->total() }})</span>
                        </span>
                    @else
                        <span class="text-sm text-bimyon-muted">{{ __('No reviews yet.') }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

<div class="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 lg:grid-cols-3 lg:px-8">
    <div class="space-y-10 lg:col-span-2">
        <div class="grid grid-cols-3 gap-3">
            <div class="card p-4 text-center">
                <p class="text-2xl font-bold text-imperial-blue">{{ $profile->years_experience }}</p>
                <p class="mt-1 text-xs text-bimyon-muted">{{ __('Years of experience') }}</p>
            </div>
            <div class="card p-4 text-center">
                <p class="text-2xl font-bold text-imperial-blue">{{ $profile->jobs_completed }}</p>
                <p class="mt-1 text-xs text-bimyon-muted">{{ __('Completed jobs') }}</p>
            </div>
            <div class="card p-4 text-center">
                <p class="text-2xl font-bold text-imperial-blue">{{ $reviews->total() }}</p>
                <p class="mt-1 text-xs text-bimyon-muted">{{ __('Reviews') }}</p>
            </div>
        </div>

        @if (filled($profile->bio))
            <section aria-labelledby="about-heading">
                <h2 id="about-heading" class="section-title mb-4 !text-xl md:!text-2xl">{{ __('About the professional') }}</h2>
                <div class="card p-6">
                    <p dir="auto" class="whitespace-pre-line leading-relaxed text-bimyon-ink">{{ $profile->bio }}</p>
                </div>
            </section>
        @endif

        @php $portfolio = $profile->portfolioImages; @endphp
        @if ($portfolio->isNotEmpty())
            <section aria-labelledby="portfolio-heading">
                <h2 id="portfolio-heading" class="section-title mb-4 !text-xl md:!text-2xl">{{ __('Portfolio') }}</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(12rem, 1fr)); gap: .75rem">
                    @foreach ($portfolio as $image)
                        <figure class="card overflow-hidden" style="margin: 0">
                            <img src="{{ $image->url() }}" alt="{{ $image->caption ?: __('Portfolio photo') }}" loading="lazy" style="display: block; width: 100%; aspect-ratio: 4 / 3; object-fit: cover">
                            @if ($image->caption)<figcaption class="p-3 text-sm text-bimyon-muted">{{ $image->caption }}</figcaption>@endif
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif

        <section aria-labelledby="services-heading">
            <h2 id="services-heading" class="section-title mb-4 !text-xl md:!text-2xl">{{ __('Services') }}</h2>
            @if ($services->isEmpty())
                <p class="card p-6 text-bimyon-muted">{{ __('This professional has not listed any services yet.') }}</p>
            @else
                <ul class="card divide-y divide-bimyon-line">
                    @foreach ($services as $service)
                        <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 p-4">
                            <span class="flex min-w-0 items-center gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[14px] bg-bimyon-gold-soft text-bimyon-gold-text">
                                    @include('public.partials.icon', ['icon' => 'wrench', 'iconSize' => 'h-5 w-5'])
                                </span>
                                @if ($service->category)
                                    <a href="{{ route('services.show', $service->category->slug) }}" class="font-bold text-bimyon-ink hover:text-imperial-blue hover:underline">{{ __($service->category->name) }}</a>
                                @else
                                    <span class="font-bold text-bimyon-ink">{{ __('Service') }}</span>
                                @endif
                            </span>
                            <span class="text-sm font-medium text-bimyon-gold-text">{{ \App\Support\PublicSite::priceLabel($service->price_type, (int) $service->base_price, true) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section id="reviews" aria-labelledby="reviews-heading" class="scroll-mt-24">
            <h2 id="reviews-heading" class="section-title mb-4 !text-xl md:!text-2xl">{{ __('Reviews') }}</h2>
            @if ($reviews->isEmpty())
                <p class="card p-6 text-bimyon-muted">{{ __('No reviews yet.') }}</p>
            @else
                <ul class="space-y-3">
                    @foreach ($reviews as $review)
                        <li class="card p-5">
                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                                <div class="flex items-center gap-3">
                                    @include('public.partials.stars', ['rating' => $review->rating, 'starClass' => 'text-base'])
                                    <span dir="auto" class="font-bold text-bimyon-ink">{{ \App\Support\PublicSite::shortName($review->client?->name) }}</span>
                                </div>
                                @if ($review->created_at)
                                    <time datetime="{{ $review->created_at->toDateString() }}" class="text-sm text-bimyon-muted">{{ $review->created_at->translatedFormat('j F Y') }}</time>
                                @endif
                            </div>
                            @if (filled($review->comment))
                                <p dir="auto" class="mt-3 whitespace-pre-line text-bimyon-ink">{{ $review->comment }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
                {{ $reviews->links('public.partials.pagination') }}
            @endif
        </section>
    </div>

    <aside class="lg:col-span-1" aria-labelledby="book-heading">
        <div class="card p-6 lg:sticky lg:top-24">
            <span class="flex h-11 w-11 items-center justify-center rounded-[14px] bg-bimyon-gold-soft text-bimyon-gold-text">
                @include('public.partials.icon', ['icon' => 'chat', 'iconSize' => 'h-6 w-6'])
            </span>
            <h2 id="book-heading" class="mt-4 text-xl font-bold text-bimyon-ink">{{ __('Book in the BIMYON app') }}</h2>
            <p class="mt-2 text-sm leading-relaxed text-bimyon-muted">{{ __('Bookings are made in the BIMYON mobile app. Create a client account, then send your request to :name.', ['name' => $name]) }}</p>

            @if ($stores['app_store'] || $stores['play_store'])
                <div class="mt-5 flex flex-col gap-3">
                    @if ($stores['app_store'])
                        <a href="{{ $stores['app_store'] }}" target="_blank" rel="noopener" class="btn btn-primary w-full" aria-label="{{ __('Download BIMYON on :store', ['store' => 'App Store']) }}"><span dir="ltr">App Store</span></a>
                    @endif
                    @if ($stores['play_store'])
                        <a href="{{ $stores['play_store'] }}" target="_blank" rel="noopener" class="btn btn-primary w-full" aria-label="{{ __('Download BIMYON on :store', ['store' => 'Google Play']) }}"><span dir="ltr">Google Play</span></a>
                    @endif
                </div>
            @endif

            @auth
                @if (auth()->id() !== $user->id)
                    <a href="{{ route('dash.chat.start', $user->id) }}" class="btn btn-gold mt-5 w-full">{{ __('Send a message') }}</a>
                @endif
            @endauth

            @guest
                <a href="{{ route('register.client') }}" class="btn btn-gold mt-5 w-full">{{ __('Create a client account') }}</a>
                <p class="mt-3 text-center text-sm text-bimyon-muted">
                    {{ __('Already registered?') }}
                    <a href="{{ route('login') }}" class="font-bold text-imperial-blue hover:underline">{{ __('Sign in') }}</a>
                </p>
            @endguest
        </div>
    </aside>
</div>
@endsection
