{{-- Double-click protection: forms marked data-once are submitted only once; the buttons are disabled while the page loads. --}}
<script>
    (function () {
        var forms = document.querySelectorAll('form[data-once]');

        function release(form) {
            delete form.dataset.submitting;
            form.removeAttribute('aria-busy');
            form.querySelectorAll('button[type="submit"]').forEach(function (button) {
                button.disabled = false;
            });
        }

        forms.forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.dataset.submitting === '1') {
                    event.preventDefault();
                    return;
                }

                form.dataset.submitting = '1';
                form.setAttribute('aria-busy', 'true');

                // After the submit event, so the browser still sends the form.
                window.setTimeout(function () {
                    form.querySelectorAll('button[type="submit"]').forEach(function (button) {
                        button.disabled = true;
                    });
                }, 0);
            });
        });

        // Coming back with the browser's back button must not leave the form locked.
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                forms.forEach(release);
            }
        });
    })();
</script>
