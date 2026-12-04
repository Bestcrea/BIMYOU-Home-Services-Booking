<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<body style="font-family: Arial, sans-serif; color: #0E1B3D; line-height: 1.6;">
    <h2 style="color: #021F94;">{{ $inquiry->type === \App\Enums\PropertyInquiryType::Visit ? __('New visit request') : __('New message') }}</h2>
    <p>{{ __('About your listing:') }} <strong>{{ $property->title }}</strong></p>
    <p><strong>{{ __('Name') }}:</strong> {{ $inquiry->name }}</p>
    @if ($inquiry->email)<p><strong>{{ __('Email') }}:</strong> {{ $inquiry->email }}</p>@endif
    @if ($inquiry->phone)<p><strong>{{ __('Phone') }}:</strong> <span dir="ltr">{{ $inquiry->phone }}</span></p>@endif
    @if ($inquiry->preferred_at)<p><strong>{{ __('Preferred visit date') }}:</strong> <span dir="ltr">{{ $inquiry->preferred_at->format('Y-m-d H:i') }}</span></p>@endif
    <p style="white-space: pre-line;">{{ $inquiry->message }}</p>
    <p><a href="{{ route('provider.properties.inquiries') }}">{{ __('Open your inquiries') }}</a></p>
    <p style="color: #6B7690; font-size: 12px;">BIMYON</p>
</body>
</html>
