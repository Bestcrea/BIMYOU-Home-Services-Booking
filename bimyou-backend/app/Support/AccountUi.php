<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Notification;
use App\Models\User;

/**
 * Small helpers shared by the client and professional dashboards: icons,
 * navigation, status pills and the readable text of an inbox notification.
 */
final class AccountUi
{
    private const ICONS = [
        'home' => 'M3 11 12 3l9 8M5 10v10h5v-6h4v6h5V10',
        'grid' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
        'calendar' => 'M4 6.5h16V20H4zM4 10.5h16M8 3.5v4M16 3.5v4',
        'heart' => 'M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z',
        'star' => 'm12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9Z',
        'bell' => 'M6 9a6 6 0 1 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9ZM10 20a2 2 0 0 0 4 0',
        'support' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm0 5.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7ZM5.6 5.6l3.9 3.9M14.5 14.5l3.9 3.9M18.4 5.6l-3.9 3.9M9.5 14.5l-3.9 3.9',
        'help' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18ZM9.6 9.4a2.5 2.5 0 1 1 3.4 2.3c-.7.3-1 .8-1 1.5M12 16.5h.01',
        'settings' => 'M4 7h10M18 7h2M4 17h2M10 17h10M14 4v6M6 14v6',
        'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 20a8 8 0 0 1 16 0',
        'briefcase' => 'M4 8h16v11H4zM9 8V5h6v3M4 13h16',
        'image' => 'M4 5h16v14H4zM4 16l5-5 4 4 3-3 4 4M9 9.5h.01',
        'tag' => 'M3 12V4h8l10 10-8 8L3 12ZM7.5 7.5h.01',
        'wallet' => 'M4 7.5A2.5 2.5 0 0 1 6.5 5H19v3M4 7.5V18a2 2 0 0 0 2 2h13.5v-4M4 7.5h15.5V16M16.5 13.5h.01',
        'check' => 'M5 12.5l4.5 4.5L19 7.5',
        'clock' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm0 4.5V12l3 2',
        'building' => 'M5 21V5l7-2v18M12 8l7 2v11M3 21h18M8 8h1M8 12h1M8 16h1M15 13h1M15 17h1',
        'shield' => 'M12 3 4.5 6v5.5c0 4.5 3 8 7.5 9.5 4.5-1.5 7.5-5 7.5-9.5V6L12 3Zm-3 9 2.2 2.2L15.5 10',
        'logout' => 'M10 4H5v16h5M15 8l4 4-4 4M19 12H9',
        'search' => 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14ZM21 21l-5-5',
        'plus' => 'M12 5v14M5 12h14',
        'trash' => 'M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3',
        'edit' => 'M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z',
        'mail' => 'M3 6h18v12H3zM3 7l9 7 9-7',
        'globe' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18ZM3 12h18M12 3c2.6 2.6 4 5.6 4 9s-1.4 6.4-4 9c-2.6-2.6-4-5.6-4-9s1.4-6.4 4-9Z',
        'sun' => 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8ZM12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4',
        'moon' => 'M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5Z',
        'expand' => 'M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5',
        'menu' => 'M4 6h16M4 12h16M4 18h16',
        'collapse' => 'M4 5h16v14H4zM9 5v14',
        'phone' => 'M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z',
        'pin' => 'M12 21s-6.5-5.5-6.5-11a6.5 6.5 0 0 1 13 0c0 5.5-6.5 11-6.5 11ZM12 7.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5Z',
        'camera' => 'M4 8h3l2-3h6l2 3h3v11H4zM12 11a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z',
        'upload' => 'M12 15V4m0 0L8 8m4-4 4 4M5 19h14',
        'download' => 'M12 4v11m0 0 4-4m-4 4-4-4M5 19h14',
        'alert' => 'M12 4 2.5 20h19L12 4ZM12 10v5M12 17.5h.01',
        'chart' => 'M4 20V10M10 20V4M16 20v-7M22 20H2',
        'wrench' => 'M14.5 6.5a4 4 0 0 0-5 5L3 18l3 3 6.5-6.5a4 4 0 0 0 5-5l-2.5 2.5-2.5-.5-.5-2.5 2.5-2.5Z',
        'chat' => 'M4 5h16v11H9l-5 4V5ZM8 9.5h8M8 12.5h5',
        'swap' => 'M7 7h13l-3-3M17 17H4l3 3',
        'send' => 'M21 3 10 14M21 3l-7 18-4-7-7-4 18-7Z',
        'eye' => 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12ZM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z',
    ];

    public static function icon(string $name): string
    {
        $path = self::ICONS[$name] ?? self::ICONS['grid'];

        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$path.'"/></svg>';
    }

    /**
     * Sidebar groups for the signed-in client or professional.
     *
     * @return list<array{title: string, items: list<array{route: string, label: string, icon: string, match: string|list<string>, badge?: int}>}>
     */
    public static function nav(User $user, int $unread = 0): array
    {
        $pro = $user->role === UserRole::Tradesperson;
        $agent = $user->role === UserRole::Agent;

        $messages = 0;

        try {
            $messages = app(\App\Services\ChatService::class)->unreadCount($user);
        } catch (\Throwable) {
            // The badge is a convenience: never break the page for it.
        }

        $account = [
            ['route' => 'dash.chat', 'label' => __('Messages'), 'icon' => 'chat', 'match' => 'dash.chat*', 'badge' => $messages],
            ['route' => 'account.spaces', 'label' => __('My spaces'), 'icon' => 'swap', 'match' => 'account.spaces*'],
            ['route' => 'dash.notifications', 'label' => __('Notifications'), 'icon' => 'bell', 'match' => 'dash.notifications*', 'badge' => $unread],
            ['route' => 'dash.support', 'label' => __('Support'), 'icon' => 'support', 'match' => 'dash.support*'],
            ['route' => 'dash.help', 'label' => __('Help'), 'icon' => 'help', 'match' => 'dash.help*'],
            ['route' => 'dash.settings', 'label' => __('Settings'), 'icon' => 'settings', 'match' => 'dash.settings*'],
        ];

        if ($agent) {
            $newInquiries = 0;

            try {
                $newInquiries = \App\Models\PropertyInquiry::query()
                    ->where('status', \App\Enums\PropertyInquiryStatus::New->value)
                    ->whereHas('property', fn ($q) => $q->where('user_id', $user->id))
                    ->count();
            } catch (\Throwable) {
            }

            return [
                ['title' => __('Dashboard'), 'items' => [
                    ['route' => 'dashboard', 'label' => __('Overview'), 'icon' => 'home', 'match' => 'dashboard'],
                ]],
                ['title' => __('Real estate'), 'items' => [
                    ['route' => 'provider.properties.index', 'label' => __('My properties'), 'icon' => 'building', 'match' => ['provider.properties.index', 'provider.properties.edit']],
                    ['route' => 'provider.properties.create', 'label' => __('Add a property'), 'icon' => 'plus', 'match' => 'provider.properties.create'],
                    ['route' => 'provider.properties.inquiries', 'label' => __('Requests and visits'), 'icon' => 'calendar', 'match' => 'provider.properties.inquiries', 'badge' => $newInquiries],
                ]],
                ['title' => __('My showcase'), 'items' => [
                    ['route' => 'dash.agent.profile', 'label' => __('Agency profile'), 'icon' => 'user', 'match' => 'dash.agent.profile*'],
                    ['route' => 'dash.agent.reviews', 'label' => __('Customer reviews'), 'icon' => 'star', 'match' => 'dash.agent.reviews*'],
                ]],
                ['title' => __('Account'), 'items' => $account],
            ];
        }

        if (! $pro) {
            return [
                ['title' => __('Dashboard'), 'items' => [
                    ['route' => 'dashboard', 'label' => __('Overview'), 'icon' => 'home', 'match' => 'dashboard'],
                ]],
                ['title' => __('Discover'), 'items' => [
                    ['route' => 'dash.services', 'label' => __('Services'), 'icon' => 'grid', 'match' => 'dash.services*'],
                    ['route' => 'dash.favorites', 'label' => __('Favourite professionals'), 'icon' => 'heart', 'match' => 'dash.favorites*'],
                ]],
                ['title' => __('My activity'), 'items' => [
                    ['route' => 'dash.bookings', 'label' => __('My bookings'), 'icon' => 'calendar', 'match' => 'dash.bookings*'],
                    ['route' => 'dash.reviews', 'label' => __('My reviews'), 'icon' => 'star', 'match' => 'dash.reviews*'],
                ]],
                ['title' => __('Account'), 'items' => $account],
            ];
        }

        // Badges: open requests matching the professional's services, new property inquiries.
        $requests = 0;
        $inquiries = 0;

        try {
            $profile = $user->tradespersonProfile;

            if ($profile !== null) {
                $requests = \App\Models\Booking::query()
                    ->whereIn('category_id', $profile->services()->pluck('category_id'))
                    ->where('status', BookingStatus::Pending)
                    ->whereNull('tradesperson_id')
                    ->count();
            }

            $inquiries = \App\Models\PropertyInquiry::query()
                ->where('status', \App\Enums\PropertyInquiryStatus::New->value)
                ->whereHas('property', fn ($q) => $q->where('user_id', $user->id))
                ->count();
        } catch (\Throwable) {
            // The badges are a convenience: never break the page for them.
        }

        return [
            ['title' => __('Dashboard'), 'items' => [
                ['route' => 'dashboard', 'label' => __('Overview'), 'icon' => 'home', 'match' => 'dashboard'],
            ]],
            ['title' => __('Missions'), 'items' => [
                ['route' => 'dash.requests', 'label' => __('Mission requests'), 'icon' => 'briefcase', 'match' => 'dash.requests', 'badge' => $requests],
                ['route' => 'dash.jobs', 'label' => __('My missions'), 'icon' => 'check', 'match' => 'dash.jobs*'],
                ['route' => 'dash.my-services', 'label' => __('Missions I offer'), 'icon' => 'tag', 'match' => 'dash.my-services*'],
            ]],
            ['title' => __('My showcase'), 'items' => [
                ['route' => 'dash.profile', 'label' => __('Profile and photo'), 'icon' => 'user', 'match' => 'dash.profile*'],
                ['route' => 'dash.portfolio', 'label' => __('Portfolio'), 'icon' => 'image', 'match' => 'dash.portfolio*'],
                ['route' => 'dash.reviews', 'label' => __('Customer reviews'), 'icon' => 'star', 'match' => 'dash.reviews*'],
            ]],
            ['title' => __('Real estate'), 'items' => [
                ['route' => 'provider.properties.index', 'label' => __('My properties'), 'icon' => 'building', 'match' => ['provider.properties.index', 'provider.properties.edit']],
                ['route' => 'provider.properties.create', 'label' => __('Add a property'), 'icon' => 'plus', 'match' => 'provider.properties.create'],
                ['route' => 'provider.properties.inquiries', 'label' => __('Inquiries'), 'icon' => 'mail', 'match' => 'provider.properties.inquiries', 'badge' => $inquiries],
            ]],
            ['title' => __('Account'), 'items' => $account],
        ];
    }

    /**
     * @return array{0: string, 1: string} label and pill class
     */
    public static function bookingStatus(BookingStatus|string $status): array
    {
        $value = $status instanceof BookingStatus ? $status->value : $status;

        return match ($value) {
            'pending' => [__('Pending'), 'ac-p-warn'],
            'accepted' => [__('Accepted'), 'ac-p-info'],
            'in_progress' => [__('In progress'), 'ac-p-vio'],
            'completed' => [__('Completed'), 'ac-p-ok'],
            'cancelled' => [__('Cancelled'), 'ac-p-mute'],
            'disputed' => [__('Disputed'), 'ac-p-bad'],
            default => [(string) $value, 'ac-p-mute'],
        };
    }

    /**
     * Readable title, body and optional link of an inbox notification.
     *
     * @return array{title: string, body: string, url: ?string}
     */
    public static function describe(Notification $notification): array
    {
        $payload = is_array($notification->payload) ? $notification->payload : [];

        foreach (['title', 'message'] as $field) {
            $key = $payload[$field.'_key'] ?? null;

            if (is_string($key) && str_starts_with($key, 'api.')) {
                $payload[$field] = __($key);
            }
        }

        $title = (string) ($payload['title'] ?? '');
        $body = (string) ($payload['message'] ?? '');
        $url = null;
        $bookingId = $payload['booking_id'] ?? null;

        switch ($notification->type) {
            case 'booking.offered':
                $title = $title ?: __('New booking request');
                $body = $body ?: __('A client is looking for a professional in your area.');
                $url = route('dash.jobs');
                break;
            case 'booking.status_changed':
                $status = self::bookingStatus((string) ($payload['status'] ?? ''))[0];
                $title = $title ?: __('Booking updated');
                $body = $body ?: __('Booking #:id is now: :status', ['id' => $bookingId, 'status' => $status]);
                $url = route($notification->user?->role === \App\Enums\UserRole::Tradesperson ? 'dash.jobs' : 'dash.bookings');
                break;
            case 'message.new':
                $title = $title ?: __('New message');
                $body = $body ?: __('You have a new message on booking #:id.', ['id' => $bookingId]);
                break;
            case 'chat.message':
                $title = $title ?: __('New message');
                $url = route('dash.chat', ['c' => $payload['conversation_id'] ?? null]);
                break;
            case 'property.inquiry':
            case 'property.visit_accepted':
            case 'property.visit_declined':
                $url = $notification->user?->canPublishProperties() ? route('provider.properties.inquiries') : null;
                break;
            case 'payment.captured':
                $title = $title ?: __('Payment received');
                $body = $body ?: __('A payment of :amount was confirmed.', ['amount' => Money::format((int) ($payload['amount'] ?? 0))]);
                break;
            case 'admin.announcement':
                $title = $title ?: __('Announcement');
                break;
            default:
                $title = $title ?: __('Notification');
        }

        return ['title' => $title, 'body' => $body, 'url' => $url];
    }

    public static function money(int $minor): string
    {
        return Money::format($minor);
    }
}
