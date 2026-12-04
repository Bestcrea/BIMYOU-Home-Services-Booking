<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<body style="font-family: Arial, sans-serif; color: #0E1B3D; line-height: 1.6;">
    <h2 style="color: #021F94;">{{ __('New contact message') }}</h2>
    <p><strong>{{ __('Name') }}:</strong> {{ $contact->name }}</p>
    <p><strong>{{ __('Email') }}:</strong> {{ $contact->email }}</p>
    @if ($contact->phone)<p><strong>{{ __('Phone') }}:</strong> <span dir="ltr">{{ $contact->phone }}</span></p>@endif
    @if ($contact->subject)<p><strong>{{ __('Subject') }}:</strong> {{ $contact->subject }}</p>@endif
    <p style="white-space: pre-line;">{{ $contact->message }}</p>
    <p style="color: #6B7690; font-size: 12px;">BIMYON</p>
</body>
</html>
