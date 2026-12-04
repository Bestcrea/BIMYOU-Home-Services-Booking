{{--
    Friendly error page inside the public site layout (header, footer, language switcher).
    Used by 401, 403, 404, 419 and 429. 500 and 503 use errors/minimal instead: they must
    keep working when the database, the session or a middleware is what failed.

    Expects: $errorCode, $errorTitle, $errorMessage; optional $errorActionHref, $errorActionLabel.
--}}
@extends('layouts.public')

@section('title', $errorCode.' — '.$errorTitle)
@section('meta_description', $errorMessage)

@section('content')
<div class="bg-gradient-to-b from-bimyon-soft to-white px-4 py-16 sm:py-24">
    <div class="mx-auto max-w-xl text-center">
        <p dir="ltr" class="text-7xl font-bold leading-none text-bimyon-gold sm:text-8xl" aria-hidden="true">{{ $errorCode }}</p>
        <h1 class="mt-6 text-3xl font-bold leading-snug text-bimyon-ink">{{ $errorTitle }}</h1>
        <span class="mx-auto mt-3 block h-1 w-14 rounded-full bg-bimyon-gold" aria-hidden="true"></span>
        <p class="mt-4 text-bimyon-muted">{{ $errorMessage }}</p>
        <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <a href="{{ route('home') }}" class="btn btn-lg btn-gold w-full sm:w-auto">{{ __('Back to home') }}</a>
            @if (! empty($errorActionHref))
                <a href="{{ $errorActionHref }}" class="btn btn-lg btn-outline w-full sm:w-auto">{{ $errorActionLabel ?? '' }}</a>
            @endif
        </div>
    </div>
</div>
@endsection
