@extends('layouts.public')

@section('title', __($category->name))
@section('meta_description', __('Find verified :name on BIMYON. Browse approved professionals, read reviews, and book with confidence.', ['name' => __($category->name)]))
@if ($sort !== 'rating' || $pros->currentPage() > 1)
    @section('robots', 'noindex,follow')
@endif

@section('content')
@php
    $sortOptions = [
        'rating' => __('Best rated'),
        'reviews' => __('Most reviews'),
        'name' => __('Name'),
    ];
@endphp
@include('public.partials.page-header', ['pageTitle' => __($category->name), 'pageSubtitle' => __('Book a verified :name professional through BIMYON. All pros are identity-checked and reviewed by real customers.', ['name' => mb_strtolower(__($category->name))])])
<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    @if ($category->parent || $category->children->isNotEmpty())
        <div class="mb-8 flex flex-wrap items-center gap-2 text-sm">
            @if ($category->parent)
                <span class="text-bimyon-muted">{{ __('Part of') }}</span>
                <a href="{{ route('services.show', $category->parent->slug) }}" class="font-bold text-imperial-blue hover:underline">{{ __($category->parent->name) }}</a>
            @endif
            @if ($category->children->isNotEmpty())
                <span class="text-bimyon-muted">{{ __('Specialisms') }}:</span>
                <ul class="flex flex-wrap gap-2">
                    @foreach ($category->children as $child)
                        <li><a href="{{ route('services.show', $child->slug) }}" class="chip hover:bg-bimyon-gold hover:text-bimyon-ink">{{ __($child->name) }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    @if ($pros->total() === 0)
        <div class="card p-6 text-bimyon-muted">
            {{ __('No approved professionals in this category yet.') }}
            <a href="{{ route('become-a-pro') }}" class="font-bold text-imperial-blue hover:underline">{{ __('Join as a pro') }}</a>
        </div>
    @else
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-bimyon-muted" role="status">{{ __('Professionals: :count', ['count' => $pros->total()]) }}</p>
            <nav class="flex flex-wrap items-center gap-2" aria-label="{{ __('Sort professionals') }}">
                <span class="text-sm text-bimyon-muted">{{ __('Sort by') }}</span>
                @foreach ($sortOptions as $value => $label)
                    <a href="{{ route('services.show', ['slug' => $category->slug] + ($value === 'rating' ? [] : ['sort' => $value])) }}"
                       @if ($sort === $value) aria-current="true" @endif
                       class="rounded-full border px-3 py-1.5 text-sm font-medium transition {{ $sort === $value ? 'border-imperial-blue bg-imperial-blue text-white' : 'border-bimyon-line bg-white text-bimyon-ink hover:border-imperial-blue' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($pros as $profile)
                @include('public.partials.pro-card', ['profile' => $profile])
            @endforeach
        </div>

        {{ $pros->links('public.partials.pagination') }}
    @endif
</div>
@endsection
