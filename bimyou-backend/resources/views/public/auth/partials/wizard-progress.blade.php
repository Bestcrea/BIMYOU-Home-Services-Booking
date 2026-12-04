<ol class="wizard-steps" aria-label="{{ __('Progress') }}">
    @foreach ($labels as $label)
        <li><span class="num"><span>{{ $loop->iteration }}</span></span><span>{{ $label }}</span></li>
    @endforeach
</ol>
