@extends('layouts.public')

@section('title', __('Dashboard'))

@section('content')
@php use App\Support\Money; @endphp
@include('public.partials.page-header', ['pageTitle' => __('Your dashboard'), 'pageSubtitle' => __('Welcome back, :name.', ['name' => auth()->user()->name])])
<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="mb-8 flex justify-end">
        <a href="{{ route('account') }}" class="btn btn-sm btn-outline">{{ __('Account settings') }}</a>
    </div>
    @if ($activeBookings->isNotEmpty())
        <section class="mb-10">
            <h2 class="mb-4 text-xl font-bold text-bimyon-ink">{{ __('Active jobs') }}</h2>
            <div class="grid gap-4">
                @foreach ($activeBookings as $booking)
                    <div class="card p-5">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <p class="font-bold text-bimyon-ink">{{ $booking->category->name }}</p>
                                <p class="mt-1 text-sm text-bimyon-muted">{{ $booking->description }}</p>
                                <p class="mt-2 text-sm text-bimyon-muted">{{ __('Pro: :name', ['name' => $booking->tradesperson?->name ?? __('Awaiting match')]) }}</p>
                            </div>
                            @include('public.partials.status-badge', ['bookingStatus' => $booking->status->value])
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section>
        <h2 class="mb-4 text-xl font-bold text-bimyon-ink">{{ __('Booking history') }}</h2>
        @if ($bookings->isEmpty())
            @php
                $browseLink = '<a href="'.e(route('services.index')).'" class="font-bold text-imperial-blue hover:underline">'.e(__('Browse services')).'</a>';
            @endphp
            <div class="card p-6 text-bimyon-muted">
                {!! __('No bookings yet. :link to get started.', ['link' => $browseLink]) !!}
            </div>
        @else
            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-bimyon-soft">
                            <tr>
                                <th class="px-4 py-3 text-start font-bold text-bimyon-ink">{{ __('Service') }}</th>
                                <th class="px-4 py-3 text-start font-bold text-bimyon-ink">{{ __('Tradesperson') }}</th>
                                <th class="px-4 py-3 text-start font-bold text-bimyon-ink">{{ __('Status') }}</th>
                                <th class="px-4 py-3 text-start font-bold text-bimyon-ink">{{ __('Date') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-bimyon-line">
                            @foreach ($bookings as $booking)
                                <tr>
                                    <td class="px-4 py-3">{{ $booking->category->name }}</td>
                                    <td class="px-4 py-3 text-bimyon-muted">{{ $booking->tradesperson?->name ?? '—' }}</td>
                                    <td class="px-4 py-3">@include('public.partials.status-badge', ['bookingStatus' => $booking->status->value])</td>
                                    <td class="px-4 py-3 text-bimyon-muted" dir="ltr"><span class="block text-start">{{ $booking->created_at->format('Y-m-d') }}</span></td>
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
