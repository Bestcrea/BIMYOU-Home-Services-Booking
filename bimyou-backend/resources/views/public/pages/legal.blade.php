@extends('layouts.public')

@section('title', __($title))

@section('content')
@include('public.partials.page-header', ['pageTitle' => __($title), 'pageSubtitle' => null])
<div class="mx-auto max-w-3xl px-4 py-12">
    <div @if (! empty($contentLocale))lang="{{ $contentLocale }}" dir="{{ $contentLocale === 'ar' ? 'rtl' : 'ltr' }}" @endif class="card space-y-4 p-6 leading-relaxed text-bimyon-ink sm:p-8">
        {{ $content }}
    </div>
</div>
@endsection
