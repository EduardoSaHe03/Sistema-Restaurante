@if ($enabled ?? false)
    <script>
        window.addEventListener('load', function () {
            var printKey = @json((string) ($printKey ?? request()->fullUrl()));
            var storageKey = 'restaurant.printed.' + printKey;
            var delay = Number(@json((int) ($delay ?? 250)));

            try {
                if (window.sessionStorage && window.sessionStorage.getItem(storageKey)) {
                    return;
                }

                if (window.sessionStorage) {
                    window.sessionStorage.setItem(storageKey, String(Date.now()));
                }
            } catch (error) {
                // Si sessionStorage falla, se conserva el flujo normal de impresion.
            }

            window.setTimeout(function () {
                window.print();
            }, Number.isFinite(delay) ? delay : 250);
        });
    </script>
@endif
