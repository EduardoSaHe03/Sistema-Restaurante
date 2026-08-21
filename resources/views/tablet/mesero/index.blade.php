@extends('layouts.tablet-lite', [
    'title' => 'Mesas',
    'htmlClass' => '',
    'bodyClass' => 'waiter-tables-classic',
    'mainClass' => 'waiter-lite-main',
])

@section('content')
    @php
        $mesas = $areas->flatMap(fn ($area) => $area->mesas);
        $userId = auth()->id();
        $mesasOcupadas = $mesas->filter(fn ($mesa) => (bool) $mesa->ordenes->first())->count();
        $mesasLibres = $mesas->filter(fn ($mesa) => ! $mesa->ordenes->first() && $mesa->estado === 'DISPONIBLE')->count();
        $areaNames = $areas->pluck('nombre')->values();
    @endphp

    {{-- PATCH UI MESERO V3 - MESAS CLASICAS 8 PULGADAS --}}
    <style>
        .waiter-tables-classic {
            --mesa-orange: #f5a623;
            --mesa-orange-dark: #df8610;
            --mesa-gold: #ffc44d;
            --mesa-cream: #fff1c8;
            --mesa-blue: #075bd8;
            --mesa-blue-dark: #0649ad;
            --mesa-green: #08a43c;
            --mesa-red: #d83a31;
            --mesa-ink: #10264a;
            min-height: 100dvh;
            background: linear-gradient(180deg, #f7ad27 0%, #ffd878 38%, #fff0bc 100%);
            overscroll-behavior: none;
        }

        .waiter-tables-classic [hidden] { display: none !important; }

        .waiter-tables-shell {
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid #c9780d;
            background: linear-gradient(180deg, #ffba2f 0, #ffe1a0 20%, #fff0c6 100%);
            box-shadow: inset 0 0 0 1px rgba(255,255,255,.45);
        }

        .waiter-tables-topbar {
            min-height: 104px;
            display: grid;
            grid-template-columns: minmax(0,1fr) auto;
            align-items: center;
            gap: 16px;
            padding: 12px 18px;
            background: linear-gradient(180deg, #ffbe35 0%, #f5a212 100%);
            border-bottom: 2px solid #d5850c;
            box-shadow: 0 4px 12px rgba(107,64,5,.22);
        }

        .waiter-profile {
            min-width: 0;
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .waiter-avatar {
            width: 72px;
            height: 72px;
            flex: 0 0 72px;
            display: grid;
            place-items: center;
            border-radius: 999px;
            border: 3px solid rgba(255,255,255,.9);
            background: rgba(255,255,255,.92);
            font-size: 40px;
            box-shadow: 0 4px 12px rgba(94,56,6,.18);
        }

        .waiter-name {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: #fff;
            font-size: clamp(24px, 4.4vw, 36px);
            line-height: 1;
            font-weight: 1000;
            text-transform: uppercase;
            text-shadow: 0 2px 2px rgba(101,57,0,.24);
        }

        .waiter-top-actions {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .waiter-top-action {
            width: 66px;
            height: 66px;
            display: grid;
            place-items: center;
            border: 0;
            border-radius: 12px;
            background: transparent;
            color: #075bd8;
            font-size: 38px;
            font-weight: 1000;
            line-height: 1;
            cursor: pointer;
            touch-action: manipulation;
            transition: transform .08s ease, background .12s ease;
        }

        .waiter-top-action:active { transform: scale(.94); }
        .waiter-top-action:hover { background: rgba(255,255,255,.24); }
        .waiter-top-action.logout { color: #dd231b; }

        .waiter-area-nav {
            min-height: 92px;
            display: grid;
            grid-template-columns: 82px minmax(0, 250px) 82px;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 12px 22px;
            border-bottom: 1px solid rgba(172,105,12,.28);
            background: linear-gradient(180deg, #fff3cd 0%, #ffe3a4 100%);
        }

        .waiter-area-arrow {
            width: 76px;
            height: 68px;
            display: grid;
            place-items: center;
            border: 1px solid #d4a44d;
            border-radius: 12px;
            background: linear-gradient(180deg, #fffaf0 0%, #ffe9b9 100%);
            color: #075bd8;
            font-size: 42px;
            font-weight: 1000;
            box-shadow: 0 3px 8px rgba(117,78,16,.12);
            cursor: pointer;
            touch-action: manipulation;
        }

        .waiter-area-arrow:active { transform: scale(.96); }
        .waiter-area-arrow:disabled { opacity: .28; cursor: default; transform: none; }

        .waiter-area-title {
            min-width: 0;
            min-height: 68px;
            display: grid;
            place-items: center;
            padding: 8px 18px;
            border: 1px solid #c87809;
            border-radius: 12px;
            background: linear-gradient(180deg, #ffc04a 0%, #efa114 100%);
            color: #4b3105;
            font-size: clamp(20px, 3.6vw, 30px);
            font-weight: 1000;
            text-align: center;
            text-transform: uppercase;
            box-shadow: inset 0 1px 0 rgba(255,255,255,.45), 0 3px 8px rgba(105,64,4,.15);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .waiter-flash-stack {
            display: grid;
            gap: 6px;
            padding: 8px 14px 0;
        }

        .waiter-flash {
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 13px;
            font-weight: 900;
        }

        .waiter-flash.success { border: 1px solid #7ac894; background: #effbf3; color: #116b36; }
        .waiter-flash.error { border: 1px solid #ef9c96; background: #fff1f0; color: #a9211a; }
        .waiter-flash.warn { border: 1px solid #e2b55d; background: #fff8df; color: #8a5b07; }

        .waiter-tables-stage {
            min-height: 0;
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 12px 18px 10px;
        }

        .waiter-tables-grid {
            min-height: 0;
            flex: 1;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            grid-auto-rows: minmax(142px, 1fr);
            align-content: stretch;
            gap: 14px;
            overflow: hidden;
        }

        .waiter-table-card,
        .waiter-open-card {
            min-width: 0;
            min-height: 142px;
            position: relative;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid #d79b39;
            border-radius: 14px;
            background: #fff;
            text-decoration: none;
            color: var(--mesa-ink);
            box-shadow: 0 5px 13px rgba(104,68,13,.15);
            cursor: pointer;
            touch-action: manipulation;
            transition: transform .08s ease, box-shadow .12s ease;
        }

        .waiter-table-card:active,
        .waiter-open-card:active { transform: scale(.985); }

        .waiter-table-card.is-disabled,
        .waiter-open-card.is-disabled { opacity: .52; cursor: not-allowed; }

        .waiter-table-area {
            min-height: 39px;
            display: grid;
            place-items: center;
            padding: 5px 8px;
            background: linear-gradient(180deg, #ffb934 0%, #ec9612 100%);
            color: #fff;
            font-size: 16px;
            font-weight: 1000;
            text-transform: uppercase;
            text-shadow: 0 1px 1px rgba(98,55,0,.28);
        }

        .waiter-table-number {
            min-height: 72px;
            flex: 1;
            display: grid;
            place-items: center;
            padding: 8px 7px;
            color: #075bd8;
            font-size: clamp(32px, 6vw, 54px);
            font-weight: 1000;
            line-height: .98;
            text-align: center;
            overflow-wrap: anywhere;
        }

        .waiter-table-card.long-number .waiter-table-number {
            font-size: clamp(22px, 4.4vw, 38px);
        }

        .waiter-table-state {
            min-height: 43px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 6px 8px;
            color: #fff;
            font-size: 16px;
            font-weight: 1000;
            text-align: center;
        }

        .waiter-table-state.available { background: linear-gradient(180deg, #11ae49 0%, #059238 100%); }
        .waiter-table-state.occupied { background: linear-gradient(180deg, #e75145 0%, #c83329 100%); }
        .waiter-table-state.account { background: linear-gradient(180deg, #f29c27 0%, #dc7610 100%); }
        .waiter-table-state.reserved { background: linear-gradient(180deg, #8a61d0 0%, #6c45ad 100%); }
        .waiter-table-state.other { background: linear-gradient(180deg, #718096 0%, #526174 100%); }

        .waiter-table-pending {
            position: absolute;
            top: 46px;
            right: 7px;
            z-index: 2;
            min-width: 26px;
            height: 26px;
            display: grid;
            place-items: center;
            padding: 0 7px;
            border-radius: 999px;
            background: #fff3c9;
            color: #925c00;
            font-size: 11px;
            font-weight: 1000;
            box-shadow: 0 2px 5px rgba(0,0,0,.15);
        }

        .waiter-table-owner {
            position: absolute;
            left: 7px;
            right: 7px;
            bottom: 47px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: #5d6f84;
            font-size: 10px;
            font-weight: 900;
            text-align: center;
            text-transform: uppercase;
        }

        .waiter-open-card {
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 13px 9px;
            border-color: #e6b55c;
            background: linear-gradient(180deg, #fff 0%, #fffaf0 100%);
        }

        .waiter-open-icon {
            position: relative;
            display: grid;
            place-items: center;
            width: 76px;
            height: 76px;
            font-size: 56px;
            line-height: 1;
        }

        .waiter-open-icon::after {
            content: '✦';
            position: absolute;
            top: -2px;
            left: 0;
            color: #84bd00;
            font-size: 34px;
            text-shadow: 0 1px 1px rgba(0,0,0,.08);
        }

        .waiter-open-label {
            color: #075bd8;
            font-size: clamp(18px, 3.2vw, 28px);
            font-weight: 1000;
            text-align: center;
        }

        .waiter-page-info {
            min-height: 33px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 5px 8px 0;
            color: #7b591e;
            font-size: 12px;
            font-weight: 900;
            text-align: center;
        }

        .waiter-empty-area {
            grid-column: 1 / -1;
            min-height: 210px;
            display: grid;
            place-items: center;
            border: 2px dashed #d8ae68;
            border-radius: 14px;
            background: rgba(255,255,255,.72);
            color: #74511c;
            font-size: 18px;
            font-weight: 900;
            text-align: center;
            padding: 20px;
        }

        @media (max-width: 620px) {
            .waiter-tables-topbar { min-height: 82px; padding: 8px 10px; gap: 8px; }
            .waiter-avatar { width: 56px; height: 56px; flex-basis: 56px; font-size: 31px; }
            .waiter-top-actions { gap: 4px; }
            .waiter-top-action { width: 48px; height: 52px; font-size: 29px; }
            .waiter-area-nav { min-height: 74px; grid-template-columns: 64px minmax(0,220px) 64px; padding: 8px 10px; gap: 8px; }
            .waiter-area-arrow { width: 60px; height: 58px; font-size: 34px; }
            .waiter-area-title { min-height: 58px; font-size: 20px; }
            .waiter-tables-stage { padding: 9px 10px 8px; }
            .waiter-tables-grid { grid-template-columns: repeat(2, minmax(0,1fr)); grid-auto-rows: minmax(132px,1fr); gap: 9px; }
            .waiter-table-card, .waiter-open-card { min-height: 132px; }
            .waiter-table-number { font-size: clamp(30px,10vw,48px); }
        }

        @media (min-width: 1000px) {
            .waiter-tables-grid { grid-template-columns: repeat(4, minmax(0,1fr)); }
        }
    </style>

    <section class="waiter-tables-shell">
        <header class="waiter-tables-topbar">
            <div class="waiter-profile">
                <div class="waiter-avatar" aria-hidden="true">🧑‍🍳</div>
                <div class="waiter-name">{{ auth()->user()->name }}</div>
            </div>

            <div class="waiter-top-actions">
                <a
                    href="{{ route('mesero.index', ['current_team' => request()->route('current_team')]) }}"
                    class="waiter-top-action"
                    aria-label="Mesas"
                    title="Mesas"
                >🪑</a>

                <button type="button" class="waiter-top-action" data-reload-tables aria-label="Actualizar mesas" title="Actualizar">⟳</button>

                <form method="POST" action="{{ route('mesero.logout') }}">
                    @csrf
                    <button type="submit" class="waiter-top-action logout" aria-label="Salir" title="Salir">🚪</button>
                </form>
            </div>
        </header>

        <div class="waiter-area-nav">
            <button id="tables-nav-prev" type="button" class="waiter-area-arrow" aria-label="Anterior">←</button>
            <div id="tables-area-title" class="waiter-area-title">{{ $areaNames->first() ?? 'Mesas' }}</div>
            <button id="tables-nav-next" type="button" class="waiter-area-arrow" aria-label="Siguiente">→</button>
        </div>

        @if (session('status') || session('error') || ! $cajaAbierta)
            <div class="waiter-flash-stack">
                @if (session('status'))
                    <div class="waiter-flash success">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="waiter-flash error">{{ session('error') }}</div>
                @endif
                @if (! $cajaAbierta)
                    <div class="waiter-flash warn">Caja cerrada. Puedes consultar mesas abiertas, pero no abrir cuentas nuevas.</div>
                @endif
            </div>
        @endif

        <div class="waiter-tables-stage">
            <div id="tables-grid" class="waiter-tables-grid">
                @if ($cajaAbierta)
                    <a
                        href="{{ route('mesero.servicio-rapido', ['current_team' => request()->route('current_team')]) }}"
                        id="open-account-card"
                        class="waiter-open-card"
                        data-special-table-card
                    >
                        <div class="waiter-open-icon" aria-hidden="true">📄</div>
                        <div class="waiter-open-label">Abrir cuenta</div>
                    </a>
                @else
                    <div id="open-account-card" class="waiter-open-card is-disabled" data-special-table-card aria-disabled="true">
                        <div class="waiter-open-icon" aria-hidden="true">📄</div>
                        <div class="waiter-open-label">Abrir cuenta</div>
                    </div>
                @endif

                @foreach ($areas as $areaIndex => $area)
                    @foreach ($area->mesas as $mesa)
                        @php
                            $orden = $mesa->ordenes->first();
                            $pendientes = $orden ? (int) ($orden->pendientes_cantidad ?? 0) : 0;
                            $estado = $orden ? 'OCUPADA' : $mesa->estado;
                            if ($orden && $orden->estado === 'CUENTA_SOLICITADA') {
                                $estado = 'CUENTA_SOLICITADA';
                            }
                            $esMiMesa = $orden && (int) $orden->mesero_id === (int) $userId;
                            $esMesaOtroMesero = $orden && ! $esMiMesa;
                            $mesaBloqueadaPorCaja = ! $cajaAbierta && ! $orden;
                            $stateClass = match ($estado) {
                                'DISPONIBLE' => 'available',
                                'OCUPADA' => 'occupied',
                                'CUENTA_SOLICITADA' => 'account',
                                'RESERVADA' => 'reserved',
                                default => 'other',
                            };
                            $stateLabel = match ($estado) {
                                'DISPONIBLE' => 'Disponible',
                                'OCUPADA' => 'Ocupada',
                                'CUENTA_SOLICITADA' => 'Cuenta solicitada',
                                'RESERVADA' => 'Reservada',
                                default => str_replace('_', ' ', ucfirst(strtolower($estado))),
                            };
                            $numeroTexto = (string) $mesa->numero;
                            $numeroLargo = strlen($numeroTexto) > 8;
                        @endphp

                        @if ($mesaBloqueadaPorCaja)
                            <div
                                class="waiter-table-card is-disabled {{ $numeroLargo ? 'long-number' : '' }}"
                                data-table-card
                                data-area-index="{{ $areaIndex }}"
                                aria-disabled="true"
                            >
                                <div class="waiter-table-area">{{ $area->nombre }}</div>
                                <div class="waiter-table-number">{{ $mesa->numero }}</div>
                                <div class="waiter-table-state {{ $stateClass }}">🔒 Caja cerrada</div>
                            </div>
                        @else
                            <a
                                href="{{ route('mesero.mesa', ['current_team' => request()->route('current_team'), 'mesa' => $mesa]) }}"
                                class="waiter-table-card {{ $numeroLargo ? 'long-number' : '' }}"
                                data-table-card
                                data-area-index="{{ $areaIndex }}"
                            >
                                <div class="waiter-table-area">{{ $area->nombre }}</div>

                                @if ($pendientes > 0)
                                    <span class="waiter-table-pending">{{ $pendientes }}</span>
                                @endif

                                <div class="waiter-table-number">{{ $mesa->numero }}</div>

                                @if ($esMiMesa)
                                    <div class="waiter-table-owner">Mi mesa</div>
                                @elseif ($esMesaOtroMesero)
                                    <div class="waiter-table-owner">Consulta · {{ $orden->mesero?->name ?? 'Otro mesero' }}</div>
                                @endif

                                <div class="waiter-table-state {{ $stateClass }}">
                                    <span aria-hidden="true">{{ $estado === 'DISPONIBLE' ? '●' : ($estado === 'OCUPADA' ? '●' : '◆') }}</span>
                                    <span>{{ $stateLabel }}</span>
                                </div>
                            </a>
                        @endif
                    @endforeach
                @endforeach

                <div id="tables-empty-area" class="waiter-empty-area" hidden>
                    No hay mesas registradas en esta sección.
                </div>
            </div>

            <div id="tables-page-info" class="waiter-page-info">
                <span>{{ $mesasLibres }} disponibles</span>
                <span>·</span>
                <span>{{ $mesasOcupadas }} ocupadas</span>
            </div>
        </div>
    </section>

    <script>
        (function () {
            const cards = Array.from(document.querySelectorAll('[data-table-card]'));
            const special = document.querySelector('[data-special-table-card]');
            const empty = document.getElementById('tables-empty-area');
            const prev = document.getElementById('tables-nav-prev');
            const next = document.getElementById('tables-nav-next');
            const areaTitle = document.getElementById('tables-area-title');
            const pageInfo = document.getElementById('tables-page-info');
            const reload = document.querySelector('[data-reload-tables]');
            const areaNames = @json($areaNames);
            const perPage = 11;
            let areaIndex = 0;
            let page = 1;

            function areaCards(index) {
                return cards.filter(function (card) {
                    return Number(card.dataset.areaIndex) === Number(index);
                });
            }

            function totalPages(index) {
                return Math.max(1, Math.ceil(areaCards(index).length / perPage));
            }

            function previousTargetExists() {
                return page > 1 || areaIndex > 0;
            }

            function nextTargetExists() {
                return page < totalPages(areaIndex) || areaIndex < areaNames.length - 1;
            }

            function render() {
                if (areaNames.length === 0) {
                    cards.forEach(card => card.hidden = true);
                    if (special) special.hidden = false;
                    if (empty) {
                        empty.hidden = false;
                        empty.textContent = 'No hay mesas registradas.';
                    }
                    if (areaTitle) areaTitle.textContent = 'MESAS';
                    if (prev) prev.disabled = true;
                    if (next) next.disabled = true;
                    if (pageInfo) pageInfo.textContent = 'Sin mesas registradas';
                    return;
                }

                areaIndex = Math.max(0, Math.min(areaNames.length - 1, areaIndex));
                const current = areaCards(areaIndex);
                const pages = totalPages(areaIndex);
                page = Math.max(1, Math.min(pages, page));
                const start = (page - 1) * perPage;
                const end = start + perPage;

                cards.forEach(card => card.hidden = true);
                current.slice(start, end).forEach(card => card.hidden = false);

                if (special) special.hidden = false;
                if (empty) empty.hidden = current.length !== 0;
                if (areaTitle) areaTitle.textContent = areaNames[areaIndex] || 'MESAS';
                if (prev) prev.disabled = ! previousTargetExists();
                if (next) next.disabled = ! nextTargetExists();

                if (pageInfo) {
                    if (current.length === 0) {
                        pageInfo.textContent = 'Sin mesas en esta sección';
                    } else {
                        const from = start + 1;
                        const to = Math.min(end, current.length);
                        pageInfo.textContent = 'Página ' + page + ' de ' + pages + ' · Mesas ' + from + '-' + to + ' de ' + current.length;
                    }
                }
            }

            prev?.addEventListener('click', function () {
                if (page > 1) {
                    page -= 1;
                } else if (areaIndex > 0) {
                    areaIndex -= 1;
                    page = totalPages(areaIndex);
                }
                render();
            });

            next?.addEventListener('click', function () {
                if (page < totalPages(areaIndex)) {
                    page += 1;
                } else if (areaIndex < areaNames.length - 1) {
                    areaIndex += 1;
                    page = 1;
                }
                render();
            });

            reload?.addEventListener('click', function () {
                window.location.reload();
            });

            render();
        })();
    </script>
@endsection
