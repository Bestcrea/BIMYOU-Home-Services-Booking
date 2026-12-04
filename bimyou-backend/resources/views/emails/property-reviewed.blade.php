<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<body style="font-family: Arial, sans-serif; color: #0E1B3D; line-height: 1.6;">
    @if ($property->isPublished())
        <h2 style="color: #1E8E4E;">{{ __('Your listing is published') }}</h2>
        <p><strong>{{ $property->title }}</strong></p>
        <p><a href="{{ route('properties.show', $property->slug) }}">{{ __('View the listing') }}</a></p>
    @else
        <h2 style="color: #B42318;">{{ __('Your listing was not approved') }}</h2>
        <p><strong>{{ $property->title }}</strong></p>
        @if ($property->rejection_reason)<p>{{ $property->rejection_reason }}</p>@endif
        <p><a href="{{ route('provider.properties.edit', $property->id) }}">{{ __('Edit and resubmit') }}</a></p>
    @endif
    <p style="color: #6B7690; font-size: 12px;">BIMYON</p>
</body>
</html>
