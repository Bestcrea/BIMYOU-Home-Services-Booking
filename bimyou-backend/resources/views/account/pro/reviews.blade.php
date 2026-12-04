@extends('layouts.account')

@section('title', __('Reviews received'))
@section('account_title', __('Reviews received'))

@section('account_content')
@php use App\Support\AccountUi as Ui; @endphp
<div class="ac-grid ac-g3" style="margin-bottom: 1rem">
    <div class="ac-card ac-kpi"><div class="ac-kpi-top">{{ __('Rating') }}<span class="ac-kpi-ic">{!! Ui::icon('star') !!}</span></div><div class="ac-kpi-v">{{ $total > 0 ? number_format($average, 1) : '—' }}</div><div class="ac-kpi-foot"><span class="ac-stars">{{ str_repeat('★', (int) round($average)) }}{{ str_repeat('☆', 5 - (int) round($average)) }}</span></div></div>
    <div class="ac-card ac-kpi"><div class="ac-kpi-top">{{ __('Reviews') }}<span class="ac-kpi-ic">{!! Ui::icon('check') !!}</span></div><div class="ac-kpi-v">{{ $total }}</div></div>
</div>
<div class="ac-card">
    @forelse ($reviews as $r)
        <div class="ac-n-row">
            <div class="ac-grow">
                <div class="ac-n-title">{{ \App\Support\PublicSite::shortName($r->client?->name) }} <span class="ac-stars">{{ str_repeat('★', (int) $r->rating) }}{{ str_repeat('☆', 5 - (int) $r->rating) }}</span></div>
                @if ($r->comment)<div>{{ $r->comment }}</div>@endif
                <div class="ac-muted">{{ $r->booking?->category?->name ? __($r->booking->category->name) : '' }} · {{ $r->created_at?->format('Y-m-d') }}</div>
            </div>
        </div>
    @empty
        <div class="ac-empty">{!! Ui::icon('star') !!}{{ __('No review yet. Reviews appear after a client rates a completed job.') }}</div>
    @endforelse
</div>
{{ $reviews->links('account.partials.pager') }}
@endsection
