@extends('layouts.public')

@section('title', __('Pricing'))
@section('meta_description', __('BIMYON pricing for clients and tradespeople. Transparent fees, no hidden charges.'))

@section('content')
@include('public.partials.page-header', ['pageTitle' => __('Pricing'), 'pageSubtitle' => null])
<div class="mx-auto max-w-3xl px-4 py-12">
    <div class="grid gap-6 md:grid-cols-2">
        <div class="card p-6">
            <span class="flex h-11 w-11 items-center justify-center rounded-[14px] bg-bimyon-gold-soft text-bimyon-gold-text">
                @include('public.partials.icon', ['icon' => 'user', 'iconSize' => 'h-6 w-6'])
            </span>
            <h2 class="mt-4 text-xl font-bold text-bimyon-ink">{{ __('For clients') }}</h2>
            <p class="mb-4 mt-2 text-3xl font-bold text-imperial-blue">{{ __('Free to join') }}</p>
            <p class="text-bimyon-muted">{{ __('Browse pros, book jobs, and pay through BIMYON at no extra cost beyond the quoted job price.') }}</p>
        </div>
        <div class="card p-6">
            <span class="flex h-11 w-11 items-center justify-center rounded-[14px] bg-bimyon-gold-soft text-bimyon-gold-text">
                @include('public.partials.icon', ['icon' => 'briefcase', 'iconSize' => 'h-6 w-6'])
            </span>
            <h2 class="mt-4 text-xl font-bold text-bimyon-ink">{{ __('For tradespeople') }}</h2>
            <p class="mb-4 mt-2 text-3xl font-bold text-imperial-blue">{{ __(':pct% platform fee', ['pct' => config('bimyou.platform_fee_pct')]) }}</p>
            <p class="text-bimyon-muted">{{ __('BIMYON retains this percentage of each payment made for a completed job. The rest is paid out to the professional.') }}</p>
        </div>
    </div>
</div>
@endsection
