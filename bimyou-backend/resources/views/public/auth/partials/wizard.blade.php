{{-- Step-by-step form behaviour. Without JavaScript every step stays visible and the form still posts normally. --}}
<style>
    .wizard-steps, .wizard-actions, .wizard-counter { display: none; }
    .wizard-steps { margin: 0 0 1.5rem; padding: 0; list-style: none; }
    .wizard-steps li { position: relative; flex: 1; display: flex; flex-direction: column; align-items: center; gap: .35rem; text-align: center; font-size: .7rem; font-weight: 600; color: #9ca3af; }
    .wizard-steps .num { position: relative; z-index: 1; display: grid; place-items: center; width: 1.6rem; height: 1.6rem; border-radius: 9999px; background: #fff; border: 1.5px solid #e5e7eb; color: #9ca3af; font-size: .72rem; font-weight: 700; transition: all .2s; }
    .wizard-steps li:not(:last-child)::after { content: ''; position: absolute; top: .8rem; height: 1.5px; background: #e5e7eb; inset-inline-start: calc(50% + 1.2rem); inset-inline-end: calc(-50% + 1.2rem); transition: background .2s; }
    .wizard-steps li.is-current { color: #021F94; }
    .wizard-steps li.is-current .num { border-color: #021F94; color: #021F94; box-shadow: 0 0 0 3px rgba(2, 31, 148, .1); }
    .wizard-steps li.is-done { color: #021F94; }
    .wizard-steps li.is-done .num { background: #021F94; border-color: #021F94; color: #fff; }
    .wizard-steps li.is-done .num span { display: none; }
    .wizard-steps li.is-done .num::after { content: '\2713'; }
    .wizard-steps li.is-done::after { background: #021F94; }
    .wizard-title { font-size: 1rem; font-weight: 700; margin: 0 0 1rem; color: #0f172a; }
    .wizard-step > * + * { margin-top: .85rem; }
    .wizard-step .field-label { font-size: .8rem; margin-bottom: .3rem; }
    .wizard-step .field { min-height: 2.6rem; padding-top: .5rem; padding-bottom: .5rem; border-radius: 10px; font-size: .9rem; }
    .wizard-step .field-error { font-size: .78rem; }
    .wizard-step .text-xs { font-size: .72rem; }
    .wizard-ready .wizard-steps { display: flex; }
    .wizard-ready .wizard-actions { display: flex; }
    .wizard-ready .wizard-step { display: none; animation: wizard-in .25s ease; }
    .wizard-ready .wizard-step.is-active { display: block; }
    .wizard-ready .wizard-fallback { display: none; }
    @keyframes wizard-in { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: none; } }
    .wizard-actions { flex-direction: column; gap: .25rem; margin-top: 1.4rem; }
    .wizard-actions .btn, .wizard-fallback { width: 100%; min-height: 2.75rem; padding-top: .5rem; padding-bottom: .5rem; border-radius: 10px; font-size: .92rem; font-weight: 700; justify-content: center; }
    .wizard-actions [data-wizard-submit] { display: none; }
    .wizard-ready.is-last .wizard-actions [data-wizard-submit] { display: inline-flex; }
    .wizard-ready.is-last .wizard-actions [data-wizard-next] { display: none; }
    .wizard-actions .wizard-back { order: 2; display: none; width: 100%; padding: .55rem; background: none; border: 0; color: #6b7280; font-size: .82rem; font-weight: 600; cursor: pointer; }
    .wizard-actions .wizard-back:hover { color: #021F94; }
    .wizard-ready.not-first .wizard-actions .wizard-back { display: block; }
    [dir="rtl"] .wizard-back .arrow { display: inline-block; transform: scaleX(-1); }
    .wizard-fallback { margin-top: 1.4rem; }
    .consent-box { display: flex; gap: .7rem; align-items: flex-start; padding: .75rem .9rem; border: 1px solid #e5e7eb; border-radius: 12px; background: #f8f9fc; }
    .consent-box.has-error { border-color: #dc2626; }
    .consent-box input[type=checkbox] { width: 1.1rem; height: 1.1rem; margin-top: .15rem; flex: none; accent-color: #021F94; }
    .consent-box label { font-size: .8rem; line-height: 1.5; color: #374151; }
    .consent-box a { color: #021F94; font-weight: 700; text-decoration: underline; }
    .wizard-compact h1 { font-size: 1.3rem; }
    .wizard-compact > p:first-of-type { font-size: .82rem; }
</style>
<script>
    (function () {
        var form = document.querySelector('form[data-wizard]');
        if (!form) { return; }

        var steps = Array.prototype.slice.call(form.querySelectorAll('.wizard-step'));
        var dots = Array.prototype.slice.call(form.querySelectorAll('.wizard-steps li'));
        var back = form.querySelector('[data-wizard-back]');
        var next = form.querySelector('[data-wizard-next]');
        var counter = form.querySelector('[data-wizard-counter]');
        var template = counter ? counter.getAttribute('data-template') : '';
        var current = 0;

        function show(index) {
            current = Math.max(0, Math.min(steps.length - 1, index));
            steps.forEach(function (step, i) { step.classList.toggle('is-active', i === current); });
            dots.forEach(function (dot, i) {
                dot.classList.toggle('is-current', i === current);
                dot.classList.toggle('is-done', i < current);
            });
            form.classList.toggle('is-last', current === steps.length - 1);
            form.classList.toggle('not-first', current > 0);
            if (counter) { counter.textContent = template.replace(':current', current + 1).replace(':total', steps.length); }
        }

        function valid(step) {
            var password = form.querySelector('[name=password]');
            var confirm = form.querySelector('[name=password_confirmation]');
            if (confirm && password && step.contains(confirm)) {
                confirm.setCustomValidity(confirm.value === password.value ? '' : confirm.getAttribute('data-mismatch'));
            }
            var fields = step.querySelectorAll('input, select, textarea');
            for (var i = 0; i < fields.length; i++) {
                if (!fields[i].checkValidity()) {
                    fields[i].reportValidity();
                    return false;
                }
            }
            return true;
        }

        form.addEventListener('input', function (event) {
            if (event.target.name === 'password' || event.target.name === 'password_confirmation') {
                var confirm = form.querySelector('[name=password_confirmation]');
                if (confirm) { confirm.setCustomValidity(''); }
            }
        });

        form.classList.add('wizard-ready');

        // Start on the first step that has a server-side error, if any.
        var start = 0;
        for (var i = 0; i < steps.length; i++) {
            if (steps[i].querySelector('[aria-invalid="true"]')) { start = i; break; }
        }
        show(start);

        next.addEventListener('click', function () { if (valid(steps[current])) { show(current + 1); } });
        if (back) { back.addEventListener('click', function () { show(current - 1); }); }

        form.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA' && current < steps.length - 1) {
                event.preventDefault();
                if (valid(steps[current])) { show(current + 1); }
            }
        });

        form.addEventListener('submit', function (event) {
            for (var i = 0; i < steps.length; i++) {
                if (!valid(steps[i])) { event.preventDefault(); event.stopImmediatePropagation(); show(i); return; }
            }
        });
    })();
</script>
