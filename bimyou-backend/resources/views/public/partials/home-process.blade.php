@php
    $processSteps = [
        ['title' => __('Sign up'), 'text' => __('The professional creates an account and describes their services.')],
        ['title' => __('Send documents'), 'text' => __('Identity and qualification documents are uploaded securely.')],
        ['title' => __('Team review'), 'text' => __('Our team checks every document before approval.')],
        ['title' => __('Profile published'), 'text' => __('Once approved, the profile appears on the website and in the apps.')],
        ['title' => __('Ongoing quality'), 'text' => __('Client reviews and dispute handling help us keep standards high.')],
    ];
@endphp
<section class="pg-section pg-section--soft" aria-labelledby="process-title">
    <div class="pg-wrap">
        <div class="pg-head" data-reveal>
            <span class="pg-eyebrow">{{ __('Our process') }}</span>
            <h2 id="process-title" class="pg-h2">{{ __('How we select our professionals') }}</h2>
            <p class="pg-lead">{{ __('Every professional goes through the same steps before appearing on BIMYON.') }}</p>
        </div>
        <div class="stp" data-stepper style="--n: {{ count($processSteps) }}">
            <div class="stp-track" aria-hidden="true"><span class="stp-fill"></span></div>
            <ol class="stp-list">
                @foreach ($processSteps as $step)
                    <li class="stp-item">
                        <span class="stp-badge">{{ $loop->iteration }}</span>
                        <div>
                            <h3>{{ $step['title'] }}</h3>
                            <p>{{ $step['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
        <div class="mt-10 text-center" data-reveal>
            <a href="{{ route('become-a-pro') }}" class="btn btn-lg btn-gold">{{ __('Become a pro') }}</a>
        </div>
    </div>
</section>
