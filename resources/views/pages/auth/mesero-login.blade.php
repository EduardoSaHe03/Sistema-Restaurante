@extends('layouts.tablet-lite', [
    'title' => 'Acceso mesero',
    'bodyClass' => 'waiter-pin-page',
    'mainClass' => 'waiter-lite-main',
])

@section('content')
    <style>
        :root {
            color-scheme: dark;
            --pin-bg: #102f4b;
            --pin-panel: #153a5b;
            --pin-panel-soft: #1a4368;
            --pin-line: rgba(255,255,255,.16);
            --pin-text: #ffffff;
            --pin-muted: #b9c8d7;
            --pin-accent: #f4a623;
            --pin-accent-dark: #d8890f;
        }

        .waiter-pin-page {
            min-height: 100dvh;
            overflow: hidden;
            background:
                radial-gradient(circle at 50% -20%, rgba(39, 93, 135, .58), transparent 48%),
                var(--pin-bg);
            color: var(--pin-text);
            overscroll-behavior: none;
        }

        .waiter-pin-shell {
            width: min(100%, 520px);
            min-height: 100dvh;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 14px 22px max(14px, env(safe-area-inset-bottom));
        }

        .waiter-pin-brand {
            display: grid;
            justify-items: center;
            gap: 7px;
            margin-bottom: 12px;
            text-align: center;
        }

        .waiter-pin-logo {
            width: 72px;
            height: 72px;
            object-fit: contain;
            border-radius: 14px;
            background: #050505;
            border: 1px solid rgba(244,166,35,.45);
            box-shadow: 0 10px 28px rgba(0,0,0,.22);
        }

        .waiter-pin-title {
            margin: 0;
            font-size: clamp(22px, 4.6vw, 30px);
            line-height: 1.05;
            font-weight: 900;
            letter-spacing: -.02em;
        }

        .waiter-pin-subtitle {
            margin: 0;
            color: var(--pin-muted);
            font-size: 14px;
            font-weight: 700;
        }

        .waiter-pin-form {
            display: grid;
            gap: 10px;
        }

        .waiter-pin-dots {
            height: 54px;
            display: grid;
            grid-template-columns: repeat(4, 54px);
            justify-content: center;
            align-items: center;
            gap: 12px;
            border: 1px solid var(--pin-line);
            border-radius: 15px;
            background: rgba(7, 26, 42, .28);
        }

        .waiter-pin-dot {
            width: 17px;
            height: 17px;
            justify-self: center;
            border: 2px solid rgba(255,255,255,.55);
            border-radius: 999px;
            background: transparent;
            transition: transform .08s ease, background .08s ease, border-color .08s ease;
        }

        .waiter-pin-dot.is-filled {
            border-color: var(--pin-accent);
            background: var(--pin-accent);
            transform: scale(1.08);
        }

        .waiter-pin-error,
        .waiter-pin-status {
            min-height: 38px;
            display: grid;
            place-items: center;
            padding: 7px 12px;
            border-radius: 11px;
            font-size: 13px;
            font-weight: 800;
            text-align: center;
        }

        .waiter-pin-error {
            border: 1px solid rgba(255, 132, 132, .45);
            background: rgba(134, 25, 25, .28);
            color: #ffd4d4;
        }

        .waiter-pin-status {
            border: 1px solid rgba(122, 211, 159, .36);
            background: rgba(18, 101, 59, .24);
            color: #d8ffe7;
        }

        .waiter-pin-keypad {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }

        .waiter-pin-key {
            min-height: 54px;
            border: 1px solid rgba(255,255,255,.13);
            border-radius: 12px;
            background: linear-gradient(180deg, var(--pin-panel-soft), var(--pin-panel));
            color: #fff;
            font-size: 24px;
            font-weight: 900;
            line-height: 1;
            cursor: pointer;
            touch-action: manipulation;
            box-shadow: inset 0 1px 0 rgba(255,255,255,.05), 0 4px 10px rgba(0,0,0,.12);
        }

        .waiter-pin-key:active { transform: scale(.97); }

        .waiter-pin-key.is-backspace {
            color: #dce8f4;
            font-size: 18px;
        }

        .waiter-pin-submit {
            min-height: 54px;
            border: 1px solid #f6bb55;
            border-radius: 12px;
            background: linear-gradient(180deg, #ffb83f, var(--pin-accent));
            color: #3f2703;
            font-size: 17px;
            font-weight: 1000;
            cursor: pointer;
            touch-action: manipulation;
            box-shadow: 0 6px 16px rgba(112, 67, 5, .22);
        }

        .waiter-pin-submit:disabled {
            opacity: .42;
            cursor: default;
            box-shadow: none;
        }

        .waiter-pin-submit:not(:disabled):active { transform: scale(.97); }

        .waiter-pin-help {
            margin: 2px 0 0;
            color: #8fa7bc;
            font-size: 11px;
            font-weight: 700;
            text-align: center;
        }

        @media (max-height: 520px) and (orientation: landscape) {
            .waiter-pin-shell { width: min(100%, 760px); padding: 10px 18px; }
            .waiter-pin-brand { grid-template-columns: auto 1fr; justify-items: start; align-items: center; text-align: left; margin-bottom: 8px; }
            .waiter-pin-logo { width: 56px; height: 56px; grid-row: span 2; }
            .waiter-pin-title { font-size: 22px; }
            .waiter-pin-subtitle { font-size: 12px; }
            .waiter-pin-dots { height: 45px; }
            .waiter-pin-key { min-height: 43px; }
            .waiter-pin-submit { min-height: 43px; }
            .waiter-pin-form { gap: 7px; }
            .waiter-pin-keypad { gap: 6px; }
        }
    </style>

    <section class="waiter-pin-shell" aria-labelledby="waiter-pin-title">
        <div class="waiter-pin-brand">
            <img class="waiter-pin-logo" src="{{ asset('images/restaurante_demo-logo.png') }}" alt="Restaurante Restaurante Demo">
            <h1 id="waiter-pin-title" class="waiter-pin-title">Acceso mesero</h1>
            <p class="waiter-pin-subtitle">Ingresa tu PIN de 4 números</p>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="waiter-pin-form" data-waiter-pin-form autocomplete="off">
            @csrf
            <input type="hidden" name="auth_mode" value="mesero">
            <input type="hidden" name="login" value="mesero-pin">
            <input type="hidden" name="password" value="" data-waiter-pin-value>

            <div class="waiter-pin-dots" aria-label="PIN de cuatro digitos" aria-live="polite">
                <span class="waiter-pin-dot" data-pin-dot></span>
                <span class="waiter-pin-dot" data-pin-dot></span>
                <span class="waiter-pin-dot" data-pin-dot></span>
                <span class="waiter-pin-dot" data-pin-dot></span>
            </div>

            @if ($errors->any())
                <div class="waiter-pin-error" role="alert">
                    PIN incorrecto o mesero no disponible. Intenta nuevamente.
                </div>
            @elseif (session('status'))
                <div class="waiter-pin-status" role="status">{{ session('status') }}</div>
            @endif

            <div class="waiter-pin-keypad" aria-label="Teclado numerico">
                @foreach ([1,2,3,4,5,6,7,8,9] as $digit)
                    <button type="button" class="waiter-pin-key" data-pin-key="{{ $digit }}">{{ $digit }}</button>
                @endforeach
                <button type="button" class="waiter-pin-key is-backspace" data-pin-backspace aria-label="Borrar ultimo digito">⌫</button>
                <button type="button" class="waiter-pin-key" data-pin-key="0">0</button>
                <button type="submit" class="waiter-pin-submit" data-pin-submit disabled>Entrar</button>
            </div>

            <p class="waiter-pin-help">Solo meseros autorizados</p>
        </form>
    </section>

    @push('scripts')
        <script>
            (function () {
                const form = document.querySelector('[data-waiter-pin-form]');
                if (!form) return;

                const valueInput = form.querySelector('[data-waiter-pin-value]');
                const dots = Array.from(form.querySelectorAll('[data-pin-dot]'));
                const submit = form.querySelector('[data-pin-submit]');
                let pin = '';
                let submitting = false;

                const render = function () {
                    valueInput.value = pin;
                    dots.forEach(function (dot, index) {
                        dot.classList.toggle('is-filled', index < pin.length);
                    });
                    submit.disabled = pin.length !== 4 || submitting;
                };

                const addDigit = function (digit) {
                    if (submitting || pin.length >= 4) return;
                    pin += String(digit).replace(/\D/g, '').slice(0, 1);
                    render();
                };

                form.querySelectorAll('[data-pin-key]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        addDigit(button.dataset.pinKey || '');
                    });
                });

                form.querySelector('[data-pin-backspace]')?.addEventListener('click', function () {
                    if (submitting) return;
                    pin = pin.slice(0, -1);
                    render();
                });

                document.addEventListener('keydown', function (event) {
                    if (/^\d$/.test(event.key)) {
                        event.preventDefault();
                        addDigit(event.key);
                    } else if (event.key === 'Backspace') {
                        event.preventDefault();
                        pin = pin.slice(0, -1);
                        render();
                    } else if (event.key === 'Enter' && pin.length === 4) {
                        event.preventDefault();
                        form.requestSubmit();
                    }
                });

                form.addEventListener('submit', function (event) {
                    if (pin.length !== 4 || submitting) {
                        event.preventDefault();
                        return;
                    }

                    submitting = true;
                    valueInput.value = pin;
                    submit.disabled = true;
                    submit.textContent = 'Entrando...';
                });

                render();
            })();
        </script>
    @endpush
@endsection
