@extends('layouts.public')

@section('title', __('Pro dashboard'))

@section('content')
@php use App\Support\Money; @endphp
@include('public.partials.page-header', ['pageTitle' => __('Pro dashboard'), 'pageSubtitle' => __('Welcome back, :name.', ['name' => auth()->user()->name])])
<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="mb-8 flex flex-wrap justify-end gap-2">
        <a href="{{ route('provider.properties.index') }}" class="btn btn-sm btn-primary">
            @include('public.partials.icon', ['icon' => 'building', 'iconSize' => 'h-4 w-4'])
            {{ __('My properties') }}
            @if (($newPropertyInquiries ?? 0) > 0)<span class="rounded-full bg-red-600 px-2 text-xs font-bold text-white">{{ $newPropertyInquiries }}</span>@endif
        </a>
        <a href="{{ route('account') }}" class="btn btn-sm btn-outline">{{ __('Account settings') }}</a>
    </div>
    <div class="mb-10 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="card p-5">
            <p class="text-sm text-bimyon-muted">{{ __('Total earnings') }}</p>
            <p class="mt-1 text-2xl font-bold text-imperial-blue">{{ Money::format($earnings) }}</p>
        </div>
        <div class="card p-5">
            <p class="text-sm text-bimyon-muted">{{ __('Active jobs') }}</p>
            <p class="mt-1 text-2xl font-bold text-imperial-blue">{{ $jobs->whereIn('status', [\App\Enums\BookingStatus::Accepted, \App\Enums\BookingStatus::InProgress])->count() }}</p>
        </div>
        <div class="card p-5">
            <p class="text-sm text-bimyon-muted">{{ __('Open requests') }}</p>
            <p class="mt-1 text-2xl font-bold text-imperial-blue">{{ $pendingRequests->count() }}</p>
        </div>
    </div>

    @if ($pendingRequests->isNotEmpty())
        <section class="mb-10">
            <h2 class="mb-4 text-xl font-bold text-bimyon-ink">{{ __('New job requests') }}</h2>
            <div class="grid gap-4">
                @foreach ($pendingRequests as $booking)
                    <div class="card p-5">
                        <p class="font-bold text-bimyon-ink">{{ $booking->category->name }}</p>
                        <p class="mt-1 text-sm text-bimyon-muted">{{ $booking->description }}</p>
                        <p class="mt-2 text-sm text-bimyon-muted">{{ $booking->address }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section>
        <h2 class="mb-4 text-xl font-bold text-bimyon-ink">{{ __('Your jobs') }}</h2>
        @if ($jobs->isEmpty())
            <p class="card p-6 text-bimyon-muted">{{ __('No jobs yet. New requests in your area will appear here.') }}</p>
        @else
            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-bimyon-soft">
                            <tr>
                                <th class="px-4 py-3 text-start font-bold text-bimyon-ink">{{ __('Service') }}</th>
                                <th class="px-4 py-3 text-start font-bold text-bimyon-ink">{{ __('Client') }}</th>
                                <th class="px-4 py-3 text-start font-bold text-bimyon-ink">{{ __('Status') }}</th>
                                <th class="px-4 py-3 text-start font-bold text-bimyon-ink">{{ __('Scheduled') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-bimyon-line">
                            @foreach ($jobs as $job)
                                <tr>
                                    <td class="px-4 py-3">{{ $job->category->name }}</td>
                                    <td class="px-4 py-3 text-bimyon-muted">{{ $job->client->name }}</td>
                                    <td class="px-4 py-3">@include('public.partials.status-badge', ['bookingStatus' => $job->status->value])</td>
                                    <td class="px-4 py-3 text-bimyon-muted" dir="ltr"><span class="block text-start">{{ $job->scheduled_at?->format('Y-m-d') ?? '—' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
</div>
@endsection
