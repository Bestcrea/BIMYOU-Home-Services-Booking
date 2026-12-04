@php
    $playUrl = (string) config('bimyou.play_store_url');
    $appleUrl = (string) config('bimyou.app_store_url');
@endphp
@if ($playUrl !== '' || $appleUrl !== '')
<section class="pg-section" style="padding-top: 0" aria-labelledby="app-title">
    <div class="pg-wrap" data-reveal>
        <div class="pg-cta">
            <div>
                <h2 id="app-title">{{ __('Get the BIMYON app') }}</h2>
                <p>{{ __('Book a professional, chat, pay and leave a review, all from your phone.') }}</p>
            </div>
            <div class="pg-cta-actions">
                @if ($playUrl !== '')
                    <a href="{{ $playUrl }}" target="_blank" rel="noopener" class="btn btn-lg btn-gold">Google Play</a>
                @endif
                @if ($appleUrl !== '')
                    <a href="{{ $appleUrl }}" target="_blank" rel="noopener" class="btn btn-lg btn-outline">App Store</a>
                @endif
            </div>
        </div>
    </div>
</section>
@endif
