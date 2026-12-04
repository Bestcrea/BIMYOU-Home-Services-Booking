@extends('layouts.public')

@section('title', $title ?? __('Sign in'))

@section('content')
<div class="min-h-[60vh] bg-gradient-to-b from-bimyon-soft to-white px-4 py-10 sm:py-16">
    <div class="mx-auto max-w-md">
        <div class="card p-6 sm:p-8">
            <div class="mb-6 flex justify-center">
                <img src="{{ asset('images/logo_mark.png') }}" alt="BIMYON" width="62" height="56" class="h-14 w-auto">
            </div>
            @include('public.partials.form-errors')
            @yield('guest_content')
        </div>
    </div>
</div>
@include('public.partials.submit-guard')
@endsection
