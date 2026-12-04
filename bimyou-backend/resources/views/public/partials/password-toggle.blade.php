{{-- Eye button on password fields. CSS for the <x-password-input> component; with $enhance = true a small script also adds the eye to plain password inputs. --}}
@once
<style>
    .pw-wrap { position: relative; display: block; width: 100%; }
    .pw-wrap > input { width: 100%; padding-inline-end: 2.9rem; }
    .pw-eye { position: absolute; top: 50%; inset-inline-end: .35rem; display: inline-flex; align-items: center; justify-content: center; width: 2.3rem; height: 2.3rem; margin: 0; padding: 0; transform: translateY(-50%); border: 0; border-radius: .6rem; background: transparent; color: #6B7690; cursor: pointer; }
    .pw-eye:hover { background: rgba(2, 31, 148, .08); color: #021F94; }
    .pw-eye:focus-visible { outline: 3px solid #C2A15E; outline-offset: 1px; }
    .pw-eye svg { width: 1.25rem; height: 1.25rem; }
    [data-admin-theme="dark"] .pw-eye { color: #A9B4D0; }
    [data-admin-theme="dark"] .pw-eye:hover { background: rgba(255, 255, 255, .1); color: #fff; }
    [x-cloak] { display: none !important; }
</style>
@endonce
@if (! empty($enhance))
<script>
(function () {
    var showLabel = @json(__('Show password'));
    var hideLabel = @json(__('Hide password'));
    var eyeOn = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
    var eyeOff = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.6 5.1A10.4 10.4 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4M6.5 6.5C3.7 8.2 2 12 2 12s3.6 7 10 7c1.6 0 3-.4 4.3-1M9.9 9.9a3 3 0 0 0 4.2 4.2M3 3l18 18"/></svg>';

    function enhance(input) {
        if (input.dataset.pwEye || (input.parentNode && input.parentNode.classList.contains('pw-wrap'))) { return; }
        input.dataset.pwEye = '1';
        var wrap = document.createElement('span');
        wrap.className = 'pw-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pw-eye';
        btn.setAttribute('aria-label', showLabel);
        btn.setAttribute('aria-pressed', 'false');
        btn.title = showLabel;
        btn.innerHTML = eyeOn;
        btn.addEventListener('click', function () {
            var visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            btn.innerHTML = visible ? eyeOff : eyeOn;
            btn.setAttribute('aria-pressed', visible ? 'true' : 'false');
            var label = visible ? hideLabel : showLabel;
            btn.setAttribute('aria-label', label);
            btn.title = label;
        });
        wrap.appendChild(btn);
    }

    function run() { document.querySelectorAll('input[type="password"]').forEach(enhance); }

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();
</script>
@endif
