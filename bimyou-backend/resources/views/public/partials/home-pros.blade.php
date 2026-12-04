@php
    $pct = (string) config('bimyou.platform_fee_pct');
    $proBenefits = [
        ['icon' => 'tag', 'text' => __('Free to join. A platform fee of :pct% applies only to paid jobs.', ['pct' => $pct])],
        ['icon' => 'wrench', 'text' => __('Choose your services, your prices and your working area.')],
        ['icon' => 'chat', 'text' => __('Chat with clients, follow your jobs and your earnings in the app.')],
        ['icon' => 'building', 'text' => __('Publish properties for sale or rent, reviewed by our team. Real estate commission: :pct%.', ['pct' => rtrim(rtrim(number_format(\App\Support\Pricing::realEstatePct(), 2, '.', ''), '0'), '.')])],
    ];
    $proSteps = [
        ['title' => __('Create your account'), 'text' => __('Sign up on the website or in the BIMYON Pro app.')],
        ['title' => __('Send your documents'), 'text' => __('Upload your ID card, certificate and insurance for review.')],
        ['title' => __('Get approved and receive requests'), 'text' => __('Once approved, your profile is public and clients can book you.')],
    ];
@endphp
@once
@push('head')
    <style>
        .pr-wrap { display: grid; gap: 2rem; padding: 2.25rem 1.5rem; border-radius: 2rem; background: linear-gradient(135deg, #021F94 0%, #0E1B3D 100%); color: #fff; box-shadow: 0 24px 60px rgba(2,31,148,.25); }
        @media (min-width: 900px) { .pr-wrap { grid-template-columns: 1.1fr .9fr; padding: 3.25rem 3.25rem; align-items: center; } }
        .pr-wrap h2 { font-size: 1.8rem; line-height: 1.25; font-weight: 800; }
        @media (min-width: 768px) { .pr-wrap h2 { font-size: 2.3rem; } }
        .pr-lead { margin-top: .8rem; max-width: 34rem; color: rgba(255,255,255,.8); line-height: 1.7; }
        .pr-list { margin: 1.5rem 0 0; padding: 0; list-style: none; display: grid; gap: .8rem; }
        .pr-list li { display: flex; align-items: flex-start; gap: .75rem; line-height: 1.55; }
        .pr-list .pr-ico { display: inline-flex; flex: none; width: 2.25rem; height: 2.25rem; align-items: center; justify-content: center; border-radius: .75rem; background: rgba(194,161,94,.2); color: #E9CF93; }
        .pr-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin-top: 1.75rem; }
        .pr-steps { margin: 0; padding: 1.5rem; list-style: none; display: grid; gap: 1.25rem; border-radius: 1.5rem; background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.14); }
        .pr-steps li { display: grid; grid-template-columns: 2.5rem 1fr; gap: .9rem; align-items: start; }
        .pr-step-n { display: inline-flex; width: 2.5rem; height: 2.5rem; align-items: center; justify-content: center; border-radius: 50%; background: #C2A15E; color: #0E1B3D; font-weight: 800; }
        .pr-steps strong { display: block; font-weight: 800; }
        .pr-steps span.pr-t { display: block; margin-top: .2rem; font-size: .95rem; color: rgba(255,255,255,.75); line-height: 1.55; }
    </style>
@endpush
@endonce
<section class="pg-section" aria-labelledby="pros-title">
    <div class="pg-wrap" data-reveal>
        <div class="pr-wrap">
            <div>
                <span class="pg-eyebrow">{{ __('For professionals') }}</span>
                <h2 id="pros-title" style="margin-top: .9rem">{{ __('Are you a tradesperson?') }}</h2>
                <p class="pr-lead">{{ __('Join BIMYON to reach new clients, manage bookings, and get paid securely.') }}</p>
                <ul class="pr-list">
                    @foreach ($proBenefits as $benefit)
                        <li><span class="pr-ico">@include('public.partials.icon', ['icon' => $benefit['icon'], 'iconSize' => 'h-5 w-5'])</span><span>{{ $benefit['text'] }}</span></li>
                    @endforeach
                </ul>
                <div class="pr-actions">
                    <a href="{{ route('become-a-pro') }}" class="btn btn-lg btn-gold">{{ __('Become a pro') }}</a>
                    <a href="{{ route('register.tradesperson') }}" class="btn btn-lg" style="background: rgba(255,255,255,.12); color: #fff">{{ __('Register as pro') }}</a>
                </div>
            </div>
            <ol class="pr-steps">
                @foreach ($proSteps as $step)
                    <li>
                        <span class="pr-step-n" aria-hidden="true">{{ $loop->iteration }}</span>
                        <div><strong>{{ $step['title'] }}</strong><span class="pr-t">{{ $step['text'] }}</span></div>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>
