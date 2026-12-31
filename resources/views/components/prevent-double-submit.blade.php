<script>
    (function () {
        if (window.__spvDoubleSubmitBound) return;
        window.__spvDoubleSubmitBound = true;

        document.addEventListener('submit', function (e) {
            if (e.defaultPrevented) return;
            const form = e.target;
            if (!form || form.tagName !== 'FORM') return;
            if (String(form.method || '').toUpperCase() !== 'POST') return;
            if (form.hasAttribute('data-allow-resubmit')) return;

            if (form.dataset.spvSubmitting === 'true') {
                e.preventDefault();
                return;
            }

            form.dataset.spvSubmitting = 'true';
            const buttons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
            buttons.forEach(function (btn) {
                if (!btn.disabled) {
                    btn.dataset.spvWasEnabled = 'true';
                    btn.disabled = true;
                    btn.classList.add('opacity-60', 'cursor-not-allowed');
                }
            });

            // Fallback reset after 15s if form triggers a file download without page reload
            setTimeout(function () {
                delete form.dataset.spvSubmitting;
                buttons.forEach(function (btn) {
                    if (btn.dataset.spvWasEnabled === 'true') {
                        btn.disabled = false;
                        btn.classList.remove('opacity-60', 'cursor-not-allowed');
                        delete btn.dataset.spvWasEnabled;
                    }
                });
            }, 15000);
        });
    })();
</script>
