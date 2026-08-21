<script>
    (function () {
        const selector = 'input:not([type="hidden"]):not([disabled]):not([readonly]), textarea:not([disabled]):not([readonly]), select:not([disabled])';
        let styleElement = null;

        function ensureStyle() {
            if (styleElement) {
                return styleElement;
            }

            styleElement = document.createElement('style');
            styleElement.textContent = 'body.touch-keyboard-open{padding-bottom:var(--touch-keyboard-inset,0px)}';
            document.head.appendChild(styleElement);

            return styleElement;
        }

        function viewportInset() {
            if (! window.visualViewport) {
                return 0;
            }

            return Math.max(0, window.innerHeight - window.visualViewport.height - window.visualViewport.offsetTop);
        }

        function revealFocusedField() {
            const active = document.activeElement;

            if (! active || ! active.matches(selector)) {
                document.body.classList.remove('touch-keyboard-open');
                document.documentElement.style.removeProperty('--touch-keyboard-inset');

                return;
            }

            ensureStyle();

            const inset = viewportInset();
            document.documentElement.style.setProperty('--touch-keyboard-inset', `${inset + 18}px`);
            document.body.classList.toggle('touch-keyboard-open', inset > 0);

            window.setTimeout(function () {
                active.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'smooth' });
            }, 80);
        }

        document.addEventListener('focusin', function (event) {
            if (event.target instanceof HTMLElement && event.target.matches(selector)) {
                revealFocusedField();
            }
        });

        document.addEventListener('focusout', function () {
            window.setTimeout(revealFocusedField, 120);
        });

        window.visualViewport?.addEventListener('resize', revealFocusedField);
        window.visualViewport?.addEventListener('scroll', revealFocusedField);
    })();
</script>
