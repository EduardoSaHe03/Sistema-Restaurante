@extends('layouts.tablet', [
    'title' => 'Mesa '.$mesa->numero,
    'htmlClass' => '',
    'showHeader' => false,
    'bodyClass' => 'waiter-touch-ui waiter-classic-pos min-h-screen bg-[#f4f6f8] text-[#10264a] antialiased',
    'mainClass' => 'min-h-screen p-0 md:p-1',
])

@section('content')
    @php
        $currentTeam = request()->route('current_team');
        $modoConsulta = $modoConsulta ?? false;
    @endphp



    {{-- PATCH UI MESERO V3 - 2026-08-18
         Mesas + Revisar pedido + Opciones unificadas para tablet 8".
         Conserva rutas/controladores/BD; cambia UI y comportamiento local de comentarios/eliminar. --}}
    <style>
        .waiter-classic-pos {
            --pos-orange: #f5a623;
            --pos-orange-dark: #df8610;
            --pos-gold: #ffc44d;
            --pos-cream: #fff4d5;
            --pos-blue: #075bd8;
            --pos-blue-dark: #0649ad;
            --pos-green: #0b9a36;
            --pos-ink: #16202b;
            --pos-border: #9e6315;
            background: linear-gradient(180deg, #ef9d22 0%, #f4b33d 42%, #ffd062 100%);
            color: var(--pos-ink);
            overscroll-behavior: none;
        }

        .waiter-classic-pos main {
            min-height: 100dvh;
            background: transparent;
        }

        .waiter-classic-pos main > div {
            padding-bottom: 84px !important;
        }

        .waiter-classic-pos main > div > section {
            min-height: 100dvh !important;
            border: 0 !important;
            border-radius: 0 !important;
            background: linear-gradient(180deg, #f5a623 0%, #f8bf4f 28%, #f5cf80 100%) !important;
            box-shadow: none !important;
            padding: 8px !important;
        }

        .waiter-classic-pos #waiter-pos-header {
            margin: -8px -8px 8px !important;
            padding: 7px 8px 8px !important;
            border: 0 !important;
            border-bottom: 2px solid #c5730a !important;
            border-radius: 0 !important;
            background: linear-gradient(180deg, #ffbb2f 0%, #f29a16 100%) !important;
            box-shadow: 0 4px 10px rgba(79, 47, 6, .22) !important;
        }

        .waiter-classic-pos #waiter-pos-header > div:first-child {
            gap: 6px !important;
            padding-bottom: 6px !important;
            border-bottom-color: rgba(112, 64, 5, .35) !important;
            flex-wrap: nowrap !important;
        }

        .waiter-classic-pos .waiter-classic-table-label {
            height: 44px;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 0 10px;
            border: 1px solid rgba(104, 59, 4, .38);
            border-radius: 7px;
            background: rgba(255,255,255,.22);
            color: #fff;
            font-size: 14px;
            font-weight: 1000;
            text-shadow: 0 1px 1px rgba(0,0,0,.28);
            white-space: nowrap;
        }

        .waiter-classic-pos .waiter-classic-table-label span { font-size: 20px; }

        .waiter-classic-pos #header-mesas-button,
        .waiter-classic-pos #header-logout-button,
        .waiter-classic-pos #service-time-toggle,
        .waiter-classic-pos #header-search-button {
            height: 44px !important;
            border: 1px solid rgba(255,255,255,.72) !important;
            border-radius: 7px !important;
            background: linear-gradient(180deg, #1475ef 0%, #0756cb 100%) !important;
            color: #fff !important;
            box-shadow: inset 0 0 0 1px rgba(0,0,0,.17), 0 2px 5px rgba(38,63,96,.22) !important;
            text-shadow: 0 1px 1px rgba(0,0,0,.23);
        }

        .waiter-classic-pos #header-mesas-button,
        .waiter-classic-pos #header-logout-button,
        .waiter-classic-pos #service-time-toggle {
            padding-left: 10px !important;
            padding-right: 10px !important;
        }

        .waiter-classic-pos #header-search-button { margin-left: auto !important; width: 44px !important; }

        .waiter-classic-pos #waiter-pos-header > div:nth-child(2) {
            margin-top: 6px !important;
            color: #533107 !important;
        }

        .waiter-classic-pos #waiter-pos-header > div:nth-child(2) > span {
            border: 1px solid rgba(117,70,11,.22);
            background: rgba(255,247,218,.64) !important;
            color: #5a3708 !important;
            border-radius: 6px !important;
        }

        .waiter-classic-pos #catalog-normal-shell > .sticky {
            top: 102px !important;
            margin: 0 -8px 6px !important;
            padding: 0 !important;
            background: linear-gradient(180deg, #f4a124 0%, #f7bd45 100%) !important;
            border-bottom: 1px solid rgba(130,77,8,.38);
        }

        .waiter-classic-pos [data-menu-shell] {
            margin-top: 0 !important;
            display: grid !important;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 0 !important;
            padding: 0 !important;
            border-top: 1px solid rgba(122,73,9,.28);
            border-left: 1px solid rgba(122,73,9,.28);
        }

        .waiter-classic-pos .menu-filter-option {
            min-width: 0 !important;
            height: 54px !important;
            justify-content: center !important;
            gap: 4px !important;
            padding: 4px !important;
            border: 0 !important;
            border-right: 1px solid rgba(122,73,9,.32) !important;
            border-bottom: 1px solid rgba(122,73,9,.32) !important;
            border-radius: 0 !important;
            background: linear-gradient(180deg, #ffc651 0%, #f4a426 100%) !important;
            color: #51320b !important;
            font-size: 11px !important;
            text-transform: uppercase;
            box-shadow: none !important;
        }

        .waiter-classic-pos .menu-filter-option svg { width: 23px !important; height: 23px !important; }
        .waiter-classic-pos .menu-filter-option[data-menu-filter="todo"] {
            background: linear-gradient(180deg, #fff29b 0%, #ffd24f 100%) !important;
            color: #2f3513 !important;
        }

        .waiter-classic-pos #product-catalog {
            padding: 0 0 88px !important;
            margin: 0 !important;
            scrollbar-width: thin;
            scrollbar-color: #986518 #f8d57f;
        }

        .waiter-classic-pos #category-overview > .flex:first-child {
            display: none !important;
        }

        .waiter-classic-pos #category-grid {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 3px !important;
            padding: 2px !important;
        }

        .waiter-classic-pos #category-grid [data-category-tile] {
            min-height: 92px !important;
            display: flex !important;
            align-items: stretch !important;
            justify-content: center !important;
            overflow: hidden !important;
            border: 1px solid #b57b23 !important;
            border-radius: 2px !important;
            background: linear-gradient(180deg, #f8ca79 0%, #efb956 100%) !important;
            color: #173b5d !important;
            box-shadow: inset 0 1px 0 rgba(255,255,255,.42) !important;
        }

        .waiter-classic-pos #category-grid [data-category-tile] > div:first-child {
            display: none !important;
        }

        .waiter-classic-pos #category-grid [data-category-tile] > div:last-child {
            width: 100%;
            min-height: 92px;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 8px 5px !important;
            text-align: center !important;
        }

        .waiter-classic-pos #category-grid [data-category-tile] > div:last-child > span:first-child {
            display: block !important;
            font-size: clamp(13px, 2.6vw, 18px) !important;
            line-height: 1.08 !important;
            font-weight: 1000 !important;
            text-transform: uppercase;
            color: #185b83 !important;
            text-shadow: 0 1px 0 rgba(255,255,255,.6);
        }

        .waiter-classic-pos #category-grid [data-category-tile] > div:last-child > span:not(:first-child) {
            display: none !important;
        }

        .waiter-classic-pos #category-back-bar {
            margin-bottom: 4px !important;
            padding: 5px !important;
            border: 1px solid #ae741d !important;
            border-radius: 3px !important;
            background: #f3bd61 !important;
            box-shadow: none !important;
        }

        .waiter-classic-pos #category-back-button {
            height: 42px !important;
            border-radius: 3px !important;
            background: linear-gradient(180deg, #126fdc 0%, #0758c9 100%) !important;
            color: #fff !important;
        }

        .waiter-classic-pos [data-section-block] [data-section-heading] { display: none !important; }
        .waiter-classic-pos [data-category-block] > h3 {
            margin: 4px 0 !important;
            padding: 5px 8px !important;
            border: 1px solid #ab7119;
            background: #f2b856;
            color: #573300 !important;
            font-size: 13px !important;
            text-transform: uppercase;
        }

        .waiter-classic-pos [data-category-block] > div.grid {
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 3px !important;
        }

        .waiter-classic-pos form[data-product-card] {
            min-height: 112px;
            border: 1px solid #aa711d !important;
            border-radius: 3px !important;
            background: linear-gradient(180deg, #fff4d4 0%, #f1c36e 100%) !important;
            padding: 5px !important;
            box-shadow: none !important;
        }

        .waiter-classic-pos form[data-product-card] > img,
        .waiter-classic-pos form[data-product-card] > div:first-of-type:not(.mt-2) {
            height: 52px !important;
            border-radius: 2px !important;
        }

        .waiter-classic-pos form[data-product-card] .mt-2 {
            margin-top: 5px !important;
        }

        .waiter-classic-pos form[data-product-card] .text-base.font-black {
            font-size: 13px !important;
            line-height: 1.05 !important;
            color: #173f61 !important;
        }

        .waiter-classic-pos form[data-product-card] button[type="submit"] {
            width: 38px !important;
            height: 38px !important;
            border-radius: 4px !important;
            background: linear-gradient(180deg, #18a948 0%, #088c32 100%) !important;
        }

        .waiter-classic-pos form[data-product-card] [data-favorite-toggle] {
            width: 34px !important;
            height: 34px !important;
            border-radius: 4px !important;
        }

        .waiter-classic-pos #product-pagination {
            margin-top: 4px !important;
            border: 1px solid #a66b15 !important;
            border-radius: 3px !important;
            background: #f7d389 !important;
        }

        .waiter-classic-pos #product-pagination button {
            border-color: #0a4dac !important;
            border-radius: 3px !important;
            background: linear-gradient(180deg, #1473e9 0%, #0758c9 100%) !important;
            color: #fff !important;
        }

        .waiter-classic-pos #order-summary-toggle {
            inset: auto 8px 7px 8px !important;
            min-height: 62px !important;
            display: grid !important;
            grid-template-columns: minmax(0,1fr) auto !important;
            gap: 8px !important;
            padding: 5px 6px 5px 10px !important;
            border: 2px solid #0647a6 !important;
            border-radius: 4px !important;
            background: linear-gradient(180deg, #1478ee 0%, #0559d0 100%) !important;
            color: #fff !important;
            box-shadow: 0 5px 14px rgba(3,53,126,.35) !important;
        }

        .waiter-classic-pos #order-summary-toggle > span:first-child > span:first-child {
            display: none !important;
        }

        .waiter-classic-pos #order-summary-toggle .text-lg,
        .waiter-classic-pos #order-summary-toggle .text-sm,
        .waiter-classic-pos #order-summary-toggle .text-\[\#7789a0\] {
            color: #fff !important;
        }

        .waiter-classic-pos #order-summary-toggle > span:last-child {
            min-width: 154px !important;
            height: 50px !important;
            border: 1px solid rgba(255,255,255,.65) !important;
            border-radius: 3px !important;
            background: rgba(0,54,151,.32) !important;
            box-shadow: inset 0 0 0 1px rgba(0,0,0,.15) !important;
            font-size: 14px !important;
            text-transform: uppercase;
        }

        .waiter-classic-pos.waiter-order-review-open #order-summary-toggle { display: none !important; }

        .waiter-classic-pos #order-summary-panel {
            inset: 4px !important;
            width: auto !important;
            max-width: none !important;
            max-height: calc(100dvh - 8px) !important;
            border: 2px solid #b87819 !important;
            border-radius: 8px !important;
            background: linear-gradient(180deg, #f2b24b 0%, #f9e3ae 18%, #fff8e6 100%) !important;
            padding: 7px !important;
            box-shadow: 0 12px 36px rgba(42,27,5,.42) !important;
        }

        .waiter-classic-pos #order-summary-panel [data-order-review-header] {
            min-height: 86px;
            margin: 0 0 7px !important;
            padding: 9px 10px !important;
            border: 1px solid #a86b12;
            border-radius: 6px;
            background: linear-gradient(180deg, #ffbd38 0%, #ed9518 100%);
        }

        .waiter-classic-pos #order-summary-panel [data-order-review-header] h2 {
            margin-top: 2px !important;
            font-size: clamp(22px, 3.4vw, 30px) !important;
            line-height: 1 !important;
            text-transform: uppercase;
            color: #fff !important;
            text-shadow: 0 1px 1px rgba(0,0,0,.25);
        }

        .waiter-classic-pos #order-summary-panel [data-order-review-header] .text-slate-400,
        .waiter-classic-pos #order-summary-panel [data-order-review-header] .text-slate-500 {
            color: #fff5d6 !important;
        }

        .waiter-classic-pos #order-summary-panel [data-order-review-header] > .flex:last-child {
            gap: 10px !important;
        }

        .waiter-classic-pos #order-review-notes-mode,
        .waiter-classic-pos #order-review-delete-mode,
        .waiter-classic-pos #order-summary-close {
            min-height: 56px !important;
            border: 1px solid rgba(255,255,255,.82) !important;
            border-radius: 8px !important;
            background: linear-gradient(180deg, #1678ed 0%, #0758c8 100%) !important;
            color: #fff !important;
            box-shadow: inset 0 0 0 1px rgba(0,0,0,.13), 0 2px 6px rgba(36,70,118,.22) !important;
            font-size: 15px !important;
            font-weight: 1000 !important;
            touch-action: manipulation;
        }

        .waiter-classic-pos #order-review-notes-mode {
            min-width: 150px !important;
            justify-content: center;
            padding-left: 14px !important;
            padding-right: 14px !important;
        }

        .waiter-classic-pos #order-review-delete-mode {
            min-width: 135px !important;
            justify-content: center;
            padding-left: 14px !important;
            padding-right: 14px !important;
        }

        .waiter-classic-pos #order-summary-close {
            width: 58px !important;
            min-width: 58px !important;
            font-size: 28px !important;
        }

        .waiter-classic-pos #order-review-mode-banner {
            margin-bottom: 6px !important;
            border-radius: 6px !important;
            font-size: 13px !important;
        }

        .waiter-classic-pos [data-order-review-scroll] {
            padding: 6px !important;
            border: 1px solid #c7964c;
            border-radius: 6px;
            background: #fffaf0;
            scrollbar-width: auto;
            scrollbar-color: #c9c9c9 #303030;
        }

        .waiter-classic-pos [data-order-review-scroll]::-webkit-scrollbar { width: 13px; }
        .waiter-classic-pos [data-order-review-scroll]::-webkit-scrollbar-track { background: #303030; border-radius: 8px; }
        .waiter-classic-pos [data-order-review-scroll]::-webkit-scrollbar-thumb { background: #c9c9c9; border: 2px solid #303030; border-radius: 8px; }

        .waiter-classic-pos [data-review-item] {
            position: relative;
            min-height: 104px;
            margin-bottom: 8px;
            padding: 12px 13px !important;
            border: 1px solid #d4b474 !important;
            border-radius: 10px !important;
            background: #fffdf8 !important;
            box-shadow: 0 2px 6px rgba(84,53,6,.06) !important;
            transition: border-color .12s ease, box-shadow .12s ease, background .12s ease;
        }

        .waiter-classic-pos #order-summary-panel[data-review-mode="notes"] [data-review-item],
        .waiter-classic-pos #order-summary-panel[data-review-mode="delete"] [data-review-item] {
            cursor: pointer;
        }

        .waiter-classic-pos [data-review-item][data-review-selected="1"] {
            border-color: #f0a21a !important;
            background: #fffaf0 !important;
            box-shadow: inset 0 0 0 1px #f0a21a, 0 3px 9px rgba(153,91,5,.12) !important;
        }

        .waiter-classic-pos .review-item-main {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: start;
            gap: 12px;
        }

        .waiter-classic-pos .review-product-title {
            color: #101b2d;
            font-size: clamp(19px, 3.1vw, 27px);
            line-height: 1.08;
            font-weight: 1000;
            overflow-wrap: anywhere;
        }

        .waiter-classic-pos .review-product-qty {
            display: inline-block;
            min-width: 22px;
            margin-right: 3px;
            color: #101b2d;
        }

        .waiter-classic-pos .review-note-line {
            margin-top: 8px;
            color: #555d66;
            font-size: clamp(15px, 2.4vw, 20px);
            line-height: 1.2;
            font-weight: 650;
            overflow-wrap: anywhere;
        }

        .waiter-classic-pos .review-note-line .review-note-label {
            font-weight: 800;
        }

        .waiter-classic-pos .review-modifiers {
            margin-top: 6px;
            display: grid;
            gap: 2px;
            color: #6c7580;
            font-size: 12px;
            line-height: 1.2;
            font-weight: 750;
        }

        .waiter-classic-pos .review-item-actions {
            min-width: 64px;
            display: grid;
            gap: 8px;
            justify-items: end;
        }

        .waiter-classic-pos .review-item-action {
            width: 62px;
            height: 62px;
            display: grid;
            place-items: center;
            border: 1px solid #dfc28a;
            border-radius: 10px;
            background: linear-gradient(180deg, #fffdf6 0%, #fff5dd 100%);
            color: #5d4a1e;
            font-size: 31px;
            line-height: 1;
            box-shadow: 0 2px 5px rgba(90,58,8,.08);
            touch-action: manipulation;
        }

        .waiter-classic-pos .review-item-action:active { transform: scale(.95); }

        .waiter-classic-pos #order-summary-panel[data-review-mode="notes"] .review-item-action[data-review-item-action="notes"] {
            border-color: #e2a329;
            background: #fff6df;
        }

        .waiter-classic-pos #order-summary-panel[data-review-mode="delete"] .review-item-action[data-review-item-action="notes"] {
            display: none !important;
        }

        .waiter-classic-pos .review-item-action[data-review-item-action="delete"] {
            display: none;
            border-color: #e8a0a0;
            background: #fff0f0;
            color: #b82020;
        }

        .waiter-classic-pos #order-summary-panel[data-review-mode="delete"] .review-item-action[data-review-item-action="delete"] {
            display: grid !important;
        }

        .waiter-classic-pos [data-review-note-form] {
            margin-top: 10px !important;
        }

        .waiter-classic-pos [data-review-note-form] textarea {
            min-height: 94px !important;
            border-radius: 8px !important;
            border: 2px solid #1171db !important;
            background: #fff !important;
            padding: 12px 14px !important;
            color: #263442 !important;
            font-size: 16px !important;
            line-height: 1.25 !important;
            resize: vertical !important;
        }

        .waiter-classic-pos [data-review-notes-actions],
        .waiter-classic-pos [data-review-delete-actions] {
            margin-top: 6px !important;
            background: transparent !important;
        }

        .waiter-classic-pos [data-review-notes-actions] button,
        .waiter-classic-pos [data-review-delete-actions] button {
            min-height: 48px !important;
            font-size: 14px !important;
        }

        .waiter-classic-pos [data-order-review-footer] {
            margin-top: 6px !important;
            padding-top: 6px !important;
            border-top: 1px solid #b9822c !important;
            gap: 7px !important;
        }

        .waiter-classic-pos [data-order-review-footer] > button[data-order-summary-close] {
            min-height: 54px !important;
            border: 1px solid #0b58bb !important;
            border-radius: 7px !important;
            background: linear-gradient(180deg, #1978e5 0%, #0758c9 100%) !important;
            color: #fff !important;
            font-size: 15px !important;
            text-transform: uppercase;
        }

        .waiter-classic-pos [data-order-review-footer] > div.grid {
            min-height: 72px;
            border: 1px solid #b6812e;
            border-radius: 7px !important;
            background: linear-gradient(90deg, #f8d37d 0%, #ffd761 100%) !important;
            color: #243b54;
        }

        .waiter-classic-pos [data-order-review-footer] > div.grid .text-2xl {
            font-size: clamp(28px, 4.4vw, 42px) !important;
        }

        .waiter-classic-pos [data-direct-send-button] {
            height: 72px !important;
            border: 2px solid #0648a9 !important;
            border-radius: 8px !important;
            background: linear-gradient(180deg, #1680f1 0%, #055bd1 100%) !important;
            box-shadow: 0 4px 12px rgba(4,70,160,.3) !important;
            font-size: clamp(18px, 3vw, 24px) !important;
        }

        @media (max-width: 720px) {
            .waiter-classic-pos #order-summary-panel [data-order-review-header] {
                min-height: 78px;
                padding: 7px !important;
            }
            .waiter-classic-pos #order-review-notes-mode { min-width: 126px !important; padding: 0 9px !important; }
            .waiter-classic-pos #order-review-delete-mode { min-width: 112px !important; padding: 0 9px !important; }
            .waiter-classic-pos #order-review-notes-mode,
            .waiter-classic-pos #order-review-delete-mode { min-height: 52px !important; font-size: 13px !important; }
            .waiter-classic-pos #order-summary-close { min-height: 52px !important; width: 54px !important; min-width: 54px !important; }
            .waiter-classic-pos [data-review-item] { min-height: 96px; padding: 10px !important; }
            .waiter-classic-pos .review-item-action { width: 56px; height: 56px; font-size: 28px; }
        }

        @media (max-width: 540px) {
            .waiter-classic-pos #order-summary-panel [data-order-review-header] { align-items: flex-start !important; }
            .waiter-classic-pos #order-summary-panel [data-order-review-header] > .flex:last-child { gap: 6px !important; }
            .waiter-classic-pos #order-review-notes-mode,
            .waiter-classic-pos #order-review-delete-mode {
                min-width: 52px !important;
                width: 52px !important;
                padding: 0 !important;
            }
            .waiter-classic-pos #order-review-notes-mode span:last-child,
            .waiter-classic-pos #order-review-delete-mode span:last-child { display: none !important; }
            .waiter-classic-pos .review-product-title { font-size: 18px; }
            .waiter-classic-pos .review-note-line { font-size: 15px; }
        }

        .waiter-classic-pos #catalog-search-mode label {
            border-radius: 4px !important;
            border-color: #0759c8 !important;
        }

        @media (max-width: 720px) {
            .waiter-classic-pos .waiter-classic-table-label { padding: 0 7px; font-size: 12px; }
            .waiter-classic-pos #header-mesas-button span:last-child,
            .waiter-classic-pos #header-logout-button span:last-child { display: none; }
            .waiter-classic-pos #header-mesas-button,
            .waiter-classic-pos #header-logout-button { width: 44px !important; padding: 0 !important; justify-content: center !important; }
            .waiter-classic-pos #service-time-toggle { max-width: 128px; padding: 0 7px !important; font-size: 11px !important; }
            .waiter-classic-pos #service-time-toggle svg { display: none; }
            .waiter-classic-pos #waiter-pos-header > div:nth-child(2) > span:nth-of-type(2),
            .waiter-classic-pos #connection-status { display: none !important; }
            .waiter-classic-pos #category-back-bar > span { display: none; }
            .waiter-classic-pos #category-grid [data-category-tile] { min-height: 82px !important; }
            .waiter-classic-pos #category-grid [data-category-tile] > div:last-child { min-height: 82px; }
            .waiter-classic-pos form[data-product-card] { min-height: 102px; }
            .waiter-classic-pos #order-summary-toggle > span:first-child .text-sm { display: none; }
        }

        @media (max-width: 430px) {
            .waiter-classic-pos [data-menu-shell] { grid-template-columns: repeat(5, minmax(64px,1fr)); overflow-x: auto; }
            .waiter-classic-pos .menu-filter-option { font-size: 9px !important; }
            .waiter-classic-pos #category-grid { grid-template-columns: repeat(3, minmax(0,1fr)) !important; }
            .waiter-classic-pos #category-grid [data-category-tile] > div:last-child > span:first-child { font-size: 12px !important; }
            .waiter-classic-pos [data-category-block] > div.grid { grid-template-columns: repeat(2, minmax(0,1fr)) !important; }
            .waiter-classic-pos #order-summary-toggle > span:last-child { min-width: 118px !important; font-size: 11px !important; }
            .waiter-classic-pos #order-review-notes-mode { min-width: 42px; }
        }


        /* PATCH UI MESERO V3 - MODAL OPCIONES UNIFICADO */
        .waiter-classic-pos #modifier-modal {
            background: rgba(35, 26, 11, .48) !important;
            padding: 8px !important;
            backdrop-filter: blur(7px);
        }

        .waiter-classic-pos #modifier-modal > div {
            align-items: center !important;
            min-height: 100% !important;
        }

        .waiter-classic-pos #modifier-modal-form {
            display: flex !important;
            flex-direction: column !important;
            width: min(96vw, 760px) !important;
            max-width: 760px !important;
            max-height: min(95dvh, 940px) !important;
            overflow: hidden !important;
            border: 2px solid #efa51d !important;
            border-radius: 28px !important;
            background: #fffdf8 !important;
            color: #10233f !important;
            box-shadow: 0 30px 90px rgba(28, 18, 4, .42) !important;
        }

        .waiter-classic-pos .modifier-ref-header {
            flex: 0 0 auto;
            padding: 20px 22px 18px;
            border-bottom: 1px solid #dc8c0d;
            background: linear-gradient(135deg, #ffc74f 0%, #ffae22 64%, #ffb72f 100%);
        }

        .waiter-classic-pos .modifier-ref-eyebrow {
            color: #7a500d;
            font-size: 16px;
            line-height: 1;
            font-weight: 1000;
            letter-spacing: .02em;
            text-transform: uppercase;
        }

        .waiter-classic-pos #modifier-modal-title {
            margin-top: 7px !important;
            color: #111b27 !important;
            font-size: clamp(30px, 5vw, 42px) !important;
            line-height: 1 !important;
            font-weight: 1000 !important;
        }

        .waiter-classic-pos #modifier-modal-price {
            margin-top: 10px !important;
            color: #075bd8 !important;
            font-size: clamp(16px, 2.7vw, 20px) !important;
            line-height: 1.2 !important;
            font-weight: 1000 !important;
        }

        .waiter-classic-pos #modifier-modal-help {
            margin-top: 8px !important;
            color: #344255 !important;
            font-size: 15px !important;
            line-height: 1.35 !important;
            font-weight: 700 !important;
        }

        .waiter-classic-pos #modifier-modal [data-modal-window-controls] {
            display: flex !important;
            flex: 0 0 auto;
            gap: 10px !important;
            margin-left: 10px;
        }

        .waiter-classic-pos #modifier-modal .window-control-button {
            display: grid !important;
            width: 56px !important;
            height: 56px !important;
            place-items: center !important;
            border: 1px solid rgba(159, 100, 12, .38) !important;
            border-radius: 14px !important;
            background: rgba(255, 255, 255, .76) !important;
            color: #17202a !important;
            font-size: 28px !important;
            font-weight: 900 !important;
            box-shadow: 0 3px 9px rgba(113, 67, 4, .12) !important;
        }

        .waiter-classic-pos #modifier-modal .window-control-button:active {
            transform: scale(.95);
        }

        .waiter-classic-pos .modifier-ref-quantity {
            flex: 0 0 auto;
            padding: 17px 22px 13px;
            background: #fffdf8;
        }

        .waiter-classic-pos .modifier-ref-step-heading,
        .waiter-classic-pos .modifier-ref-unit-heading,
        .waiter-classic-pos .modifier-ref-note-heading {
            display: flex;
            align-items: center;
            gap: 11px;
            color: #10233f;
            font-size: 19px;
            line-height: 1.15;
            font-weight: 1000;
        }

        .waiter-classic-pos .modifier-ref-step-badge {
            display: inline-grid;
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            place-items: center;
            border-radius: 999px;
            background: linear-gradient(180deg, #1475ef 0%, #075bd8 100%);
            color: #fff;
            font-size: 20px;
            font-weight: 1000;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,.38), 0 3px 8px rgba(7,91,216,.18);
        }

        .waiter-classic-pos .modifier-ref-quantity-card {
            display: grid;
            grid-template-columns: 1fr auto;
            align-items: center;
            gap: 14px;
            min-height: 94px;
            margin-top: 10px;
            padding: 10px 14px 10px 22px;
            border: 1px solid #edc986;
            border-radius: 17px;
            background: #fffefa;
        }

        .waiter-classic-pos #modifier-modal-quantity {
            width: 130px !important;
            height: 70px !important;
            padding: 0 !important;
            border: 0 !important;
            background: transparent !important;
            color: #10233f !important;
            font-size: 42px !important;
            line-height: 70px !important;
            font-weight: 1000 !important;
            text-align: center !important;
            outline: none !important;
            box-shadow: none !important;
            appearance: textfield;
        }

        .waiter-classic-pos #modifier-modal-quantity::-webkit-inner-spin-button,
        .waiter-classic-pos #modifier-modal-quantity::-webkit-outer-spin-button {
            margin: 0;
            appearance: none;
        }

        .waiter-classic-pos .modifier-ref-qty-actions {
            display: flex;
            gap: 12px;
        }

        .waiter-classic-pos .modifier-ref-qty-actions button {
            display: grid !important;
            width: 70px !important;
            height: 70px !important;
            place-items: center !important;
            border: 1px solid #e8c98e !important;
            border-radius: 16px !important;
            background: linear-gradient(180deg, #fffefb 0%, #fffaf0 100%) !important;
            color: #10233f !important;
            font-size: 38px !important;
            line-height: 1 !important;
            font-weight: 900 !important;
            box-shadow: 0 3px 9px rgba(73, 44, 5, .08) !important;
        }

        .waiter-classic-pos .modifier-ref-qty-actions button:active {
            transform: scale(.95);
            background: #fff2d5 !important;
        }

        .waiter-classic-pos #modifier-modal-options {
            min-height: 0 !important;
            flex: 1 1 auto !important;
            overflow-y: auto !important;
            padding: 0 22px 12px !important;
            scrollbar-width: thin;
            scrollbar-color: #c9a45c #fff5df;
        }

        .waiter-classic-pos .modifier-ref-unit-card {
            border: 1px solid #edcf96;
            border-radius: 17px;
            background: #fffefa;
            padding: 15px;
        }

        .waiter-classic-pos .modifier-ref-unit-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 13px;
        }

        .waiter-classic-pos .modifier-ref-unit-state {
            flex: 0 0 auto;
            border-radius: 999px;
            background: #eaf2ff;
            padding: 7px 12px;
            color: #075bd8;
            font-size: 11px;
            line-height: 1;
            font-weight: 1000;
            text-transform: uppercase;
        }

        .waiter-classic-pos .modifier-ref-group {
            margin-top: 10px;
            padding: 14px;
            border: 1px solid #efd6aa;
            border-radius: 15px;
            background: #fffcf6;
        }

        .waiter-classic-pos .modifier-ref-group:first-of-type {
            margin-top: 0;
        }

        .waiter-classic-pos .modifier-ref-group-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 11px;
            color: #152236;
            font-size: 18px;
            font-weight: 1000;
        }

        .waiter-classic-pos .modifier-ref-required,
        .waiter-classic-pos .modifier-ref-optional {
            flex: 0 0 auto;
            border-radius: 999px;
            padding: 5px 9px;
            font-size: 10px;
            line-height: 1;
            font-weight: 1000;
            text-transform: uppercase;
        }

        .waiter-classic-pos .modifier-ref-required {
            border: 1px solid #f0c1af;
            background: #fff0e9;
            color: #c6381f;
        }

        .waiter-classic-pos .modifier-ref-optional {
            border: 1px solid #d9e1eb;
            background: #f3f6f9;
            color: #607083;
        }

        .waiter-classic-pos .modifier-ref-options-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .waiter-classic-pos .modifier-ref-option {
            display: flex;
            min-height: 66px;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 10px 13px;
            border: 1px solid #e4d4b5;
            border-radius: 15px;
            background: #fff;
            color: #13243d;
            font-size: 16px;
            font-weight: 900;
            box-shadow: 0 3px 9px rgba(60, 42, 13, .07);
            cursor: pointer;
            user-select: none;
            transition: border-color .12s ease, box-shadow .12s ease, transform .12s ease, background .12s ease;
        }

        .waiter-classic-pos .modifier-ref-option:active {
            transform: scale(.985);
        }

        .waiter-classic-pos .modifier-ref-option[data-selected="1"] {
            border: 2px solid #075bd8 !important;
            background: #f7fbff !important;
            color: #10233f !important;
            box-shadow: 0 0 0 2px rgba(7,91,216,.07), 0 4px 11px rgba(7,91,216,.09) !important;
        }

        .waiter-classic-pos .modifier-ref-option-left {
            display: flex;
            min-width: 0;
            align-items: center;
            gap: 9px;
        }

        .waiter-classic-pos .modifier-ref-option-mark {
            display: grid;
            width: 31px;
            height: 31px;
            flex: 0 0 31px;
            place-items: center;
            border: 1px solid #b9b2a6;
            border-radius: 999px;
            background: #fff;
            color: transparent;
            font-size: 18px;
            line-height: 1;
            font-weight: 1000;
        }

        .waiter-classic-pos .modifier-ref-option-mark[data-selected="1"] {
            border: 2px solid #075bd8 !important;
            color: #075bd8 !important;
        }

        .waiter-classic-pos .modifier-ref-option-name {
            min-width: 0;
            overflow-wrap: anywhere;
            line-height: 1.13;
        }

        .waiter-classic-pos .modifier-ref-option-delta {
            flex: 0 0 auto;
            color: #075bd8;
            font-size: 12px;
            font-weight: 1000;
        }

        .waiter-classic-pos .modifier-ref-footer {
            flex: 0 0 auto;
            padding: 0 22px 18px;
            border-top: 0 !important;
            background: #fffdf8 !important;
        }

        .waiter-classic-pos .modifier-ref-note-card {
            padding: 13px 15px;
            border: 1px solid #edcf96;
            border-radius: 17px;
            background: #fffefa;
        }

        .waiter-classic-pos #modifier-modal-note {
            width: 100% !important;
            height: 54px !important;
            margin-top: 10px;
            padding: 0 14px !important;
            border: 1px solid #d9d3c8 !important;
            border-radius: 12px !important;
            background: #fff !important;
            color: #14233e !important;
            font-size: 16px !important;
            font-weight: 700 !important;
            outline: none !important;
        }

        .waiter-classic-pos #modifier-modal-note:focus {
            border-color: #075bd8 !important;
            box-shadow: 0 0 0 3px rgba(7,91,216,.10) !important;
        }

        .waiter-classic-pos #modifier-apply-all {
            min-height: 42px !important;
            margin-top: 8px !important;
            border: 1px solid #bcd5f6 !important;
            border-radius: 12px !important;
            background: #edf5ff !important;
            color: #075bd8 !important;
            font-size: 12px !important;
            font-weight: 1000 !important;
        }

        .waiter-classic-pos #modifier-modal-error {
            margin-top: 8px !important;
            border: 1px solid #f1b7ad !important;
            border-radius: 12px !important;
            background: #fff0ed !important;
            padding: 9px 11px !important;
            color: #b8291b !important;
            font-size: 12px !important;
            font-weight: 1000 !important;
        }

        .waiter-classic-pos .modifier-ref-actions {
            display: grid;
            grid-template-columns: minmax(0, .72fr) minmax(0, 1.28fr);
            gap: 12px;
            margin-top: 12px;
        }

        .waiter-classic-pos .modifier-ref-actions.has-prev {
            grid-template-columns: minmax(0, .7fr) minmax(0, .7fr) minmax(0, 1.25fr);
        }

        .waiter-classic-pos #modifier-modal-cancel,
        .waiter-classic-pos #modifier-modal-prev,
        .waiter-classic-pos #modifier-modal-submit {
            min-height: 62px !important;
            border-radius: 14px !important;
            font-size: 18px !important;
            font-weight: 1000 !important;
        }

        .waiter-classic-pos #modifier-modal-cancel,
        .waiter-classic-pos #modifier-modal-prev {
            border: 1px solid #e2b968 !important;
            background: #fffefb !important;
            color: #14233e !important;
        }

        .waiter-classic-pos #modifier-modal-submit {
            border: 1px solid #0752c1 !important;
            background: linear-gradient(180deg, #1777f0 0%, #075bd8 100%) !important;
            color: #fff !important;
            box-shadow: 0 8px 18px rgba(7,91,216,.20) !important;
        }

        .waiter-classic-pos #modifier-modal-submit:disabled {
            opacity: .48 !important;
            box-shadow: none !important;
        }

        .waiter-classic-pos .modifier-ref-steps {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            margin-top: 12px;
            color: #17253a;
            font-size: 12px;
            font-weight: 850;
        }

        .waiter-classic-pos .modifier-ref-step-mini {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }

        .waiter-classic-pos .modifier-ref-step-mini b {
            display: inline-grid;
            width: 25px;
            height: 25px;
            place-items: center;
            border-radius: 999px;
            background: #075bd8;
            color: #fff;
            font-size: 13px;
            font-weight: 1000;
        }

        .waiter-classic-pos .modifier-ref-step-arrow {
            color: #778496;
            font-size: 20px;
            font-weight: 500;
        }

        @media (max-width: 820px) {
            .waiter-classic-pos #modifier-modal { padding: 5px !important; }
            .waiter-classic-pos #modifier-modal-form {
                width: calc(100vw - 10px) !important;
                max-height: calc(100dvh - 10px) !important;
                border-radius: 22px !important;
            }
            .waiter-classic-pos .modifier-ref-header { padding: 14px 14px 13px; }
            .waiter-classic-pos #modifier-modal-title { font-size: 31px !important; }
            .waiter-classic-pos #modifier-modal-price { margin-top: 7px !important; font-size: 16px !important; }
            .waiter-classic-pos #modifier-modal-help { margin-top: 5px !important; font-size: 13px !important; }
            .waiter-classic-pos #modifier-modal .window-control-button {
                width: 46px !important;
                height: 46px !important;
                border-radius: 12px !important;
                font-size: 23px !important;
            }
            .waiter-classic-pos #modifier-modal [data-modal-window-controls] { gap: 6px !important; }
            .waiter-classic-pos .modifier-ref-quantity { padding: 12px 14px 9px; }
            .waiter-classic-pos .modifier-ref-step-heading,
            .waiter-classic-pos .modifier-ref-unit-heading,
            .waiter-classic-pos .modifier-ref-note-heading { font-size: 17px; gap: 8px; }
            .waiter-classic-pos .modifier-ref-step-badge { width: 31px; height: 31px; flex-basis: 31px; font-size: 17px; }
            .waiter-classic-pos .modifier-ref-quantity-card { min-height: 76px; margin-top: 8px; padding: 7px 9px 7px 14px; }
            .waiter-classic-pos #modifier-modal-quantity { width: 90px !important; height: 56px !important; font-size: 34px !important; line-height: 56px !important; }
            .waiter-classic-pos .modifier-ref-qty-actions { gap: 7px; }
            .waiter-classic-pos .modifier-ref-qty-actions button { width: 56px !important; height: 56px !important; font-size: 31px !important; }
            .waiter-classic-pos #modifier-modal-options { padding: 0 14px 9px !important; }
            .waiter-classic-pos .modifier-ref-unit-card { padding: 11px; }
            .waiter-classic-pos .modifier-ref-unit-state { padding: 6px 8px; font-size: 9px; }
            .waiter-classic-pos .modifier-ref-group { padding: 10px; }
            .waiter-classic-pos .modifier-ref-group-title { font-size: 16px; }
            .waiter-classic-pos .modifier-ref-options-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 7px; }
            .waiter-classic-pos .modifier-ref-option { min-height: 56px; padding: 8px 9px; font-size: 14px; }
            .waiter-classic-pos .modifier-ref-option-mark { width: 27px; height: 27px; flex-basis: 27px; font-size: 15px; }
            .waiter-classic-pos .modifier-ref-footer { padding: 0 14px 12px; }
            .waiter-classic-pos .modifier-ref-note-card { padding: 10px; }
            .waiter-classic-pos #modifier-modal-note { height: 48px !important; margin-top: 7px; }
            .waiter-classic-pos .modifier-ref-actions { gap: 8px; margin-top: 9px; }
            .waiter-classic-pos #modifier-modal-cancel,
            .waiter-classic-pos #modifier-modal-prev,
            .waiter-classic-pos #modifier-modal-submit { min-height: 54px !important; font-size: 16px !important; }
            .waiter-classic-pos .modifier-ref-steps { gap: 5px; margin-top: 8px; font-size: 10px; }
            .waiter-classic-pos .modifier-ref-step-mini { gap: 4px; }
            .waiter-classic-pos .modifier-ref-step-mini b { width: 21px; height: 21px; font-size: 11px; }
            .waiter-classic-pos .modifier-ref-step-arrow { font-size: 16px; }
        }

        @media (max-width: 620px) {
            .waiter-classic-pos .modifier-ref-options-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .waiter-classic-pos .modifier-ref-steps .modifier-ref-step-mini span { display: none; }
            .waiter-classic-pos .modifier-ref-step-arrow { margin: 0 2px; }
        }
    </style>

    @if (! $orden)
        <section class="mx-auto grid min-h-[calc(100vh-32px)] max-w-5xl place-items-center">
            <div class="w-full max-w-xl rounded-[18px] border border-white/80 bg-white p-6 shadow-[0_24px_80px_rgba(37,72,108,0.18)]">
                <a href="{{ route('mesero.index', ['current_team' => $currentTeam]) }}" class="mb-8 inline-flex h-12 items-center rounded-full border border-[#d8e5f2] px-5 text-sm font-black text-[#14233e] active:scale-95">
                    Mesas
                </a>

                <div class="text-center">
                    <img src="{{ asset('images/restaurante_demo-logo.png') }}" alt="Restaurante Restaurante Demo" class="mx-auto mb-5 h-20 w-20 rounded-xl bg-black object-contain p-1">
                    <div class="text-sm font-black uppercase tracking-wide text-slate-400">{{ $mesa->area->nombre }}</div>
                    <h1 class="mt-2 text-5xl font-black text-[#14233e]">Mesa {{ $mesa->numero }}</h1>
                    <div class="mt-3 text-sm font-semibold text-slate-500">Capacidad {{ $mesa->capacidad }}</div>
                </div>

                @if ($cajaAbierta)
                    <form method="POST" action="{{ route('mesero.abrir-mesa', ['current_team' => $currentTeam, 'mesa' => $mesa]) }}" class="mt-8 grid gap-5">
                        @csrf
                        <label class="grid gap-2 text-sm font-black uppercase tracking-wide text-slate-500">
                            Comensales
                            <input name="numero_personas" type="number" min="1" value="2" class="h-16 rounded-2xl border border-[#d8e5f2] bg-[#f8fbff] px-5 text-3xl font-black text-[#14233e] outline-none focus:border-[#174a92]">
                        </label>

                        <button type="submit" class="h-16 rounded-2xl bg-[#071a35] text-xl font-black text-white shadow-[0_16px_30px_rgba(7,26,53,0.22)] active:scale-[0.98]">
                            Abrir mesa
                        </button>
                    </form>
                @else
                    <div class="mt-8 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-center text-sm font-black leading-6 text-amber-800">
                        Caja cerrada. Pide que abran caja antes de tomar una orden.
                    </div>
                @endif
            </div>
        </section>
    @else
        @php
            $detallesPendientes = $orden->detalles->where('estado', 'PENDIENTE')->values();
            $detallesEnviados = $orden->detalles->filter(fn ($detalle) => ! in_array($detalle->estado, ['PENDIENTE', 'CANCELADO'], true))->values();
            $detallesEnProceso = $orden->detalles->whereIn('estado', ['ENVIADO', 'ACEPTADO', 'PREPARANDO'])->values();
            $detallesPendientesCantidad = (int) $detallesPendientes->sum(fn ($detalle) => (int) $detalle->cantidad);
            $cuentaSolicitada = $orden->estado === 'CUENTA_SOLICITADA';
            $orderingLocked = $cuentaSolicitada || $modoConsulta || ! $cajaAbierta;
            $puedeSolicitarCuenta = $detallesPendientes->isEmpty()
                && $detallesEnProceso->isEmpty()
                && $orden->detalles->where('estado', '!=', 'CANCELADO')->isNotEmpty()
                && ! in_array($orden->estado, ['CUENTA_SOLICITADA', 'PAGADA', 'CANCELADA'], true);
            $subtotalPendiente = $detallesPendientes->sum(fn ($detalle) => (float) $detalle->precio_unitario * (int) $detalle->cantidad);
            $totalPendiente = $subtotalPendiente;
            $estadoPedidoEtiqueta = str_replace('_', ' ', $orden->estado);
            $tiempoActual = max(1, min(3, (int) ($orden->tiempo_actual ?? 2)));
            $tiempoServicio = match ($tiempoActual) {
                2 => ['etiqueta' => 'Segundo tiempo', 'icono' => '🕑', 'clase' => 'border-[#cfe0f4] bg-[#eef6ff] text-[#245d96]'],
                3 => ['etiqueta' => 'Tercer tiempo', 'icono' => '🕐', 'clase' => 'border-[#efd6df] bg-[#fff3f7] text-[#8b4b63]'],
                default => ['etiqueta' => 'Primer tiempo', 'icono' => '🕒', 'clase' => 'border-[#e7e0d3] bg-[#fbfaf5] text-[#56624d]'],
            };
            $seccionesCatalogo = ['comida' => 'Comida', 'bebida' => 'Bebida'];
            $palabrasBebida = ['BEBIDA', 'BEBIDAS', 'BARRA', 'COCTEL', 'COCTELES', 'CAFE', 'CAFES', 'REFRESCO', 'REFRESCOS', 'AGUA', 'JUGO', 'JUGOS', 'VINO', 'VINOS', 'CERVEZA', 'CERVEZAS'];
            $normalizar = fn ($valor) => strtoupper(\Illuminate\Support\Str::ascii((string) $valor));
            $prioridadCategorias = [
                'MAS VENDIDOS' => 0,
                'FAVORITOS' => 1,
                'DESAYUNO' => 2,
                'ENTRADA' => 3,
                'CARNE' => 4,
                'BEBIDA' => 5,
            ];
            $categoriasConProductos = $categorias
                ->filter(fn ($categoria) => $categoria->productos->isNotEmpty())
                ->sortBy(function ($categoria) use ($normalizar, $prioridadCategorias) {
                    $nombre = $normalizar($categoria->nombre);

                    foreach ($prioridadCategorias as $texto => $peso) {
                        if (str_contains($nombre, $texto)) {
                            return $peso;
                        }
                    }

                    return 100 + (int) ($categoria->orden ?? 0);
                })
                ->values();
            $seccionProducto = function ($producto, $categoria) use ($normalizar, $palabrasBebida) {
                $texto = $normalizar(
                    ($producto->nombre ?? '').' '.
                    ($categoria->nombre ?? '').' '.
                    ($producto->estacionPreparacion->codigo ?? '').' '.
                    ($producto->estacionPreparacion->nombre ?? '')
                );

                foreach ($palabrasBebida as $palabra) {
                    if (str_contains($texto, $palabra)) {
                        return 'bebida';
                    }
                }

                return 'comida';
            };
        @endphp

        <div class="min-h-[100dvh] pb-24">
            <section class="flex min-h-[calc(100dvh-8px)] min-w-0 flex-col rounded-[26px] border border-white bg-[#fbfcfe] p-3 shadow-[0_16px_45px_rgba(15,35,65,0.09)] sm:p-4">
                @if (! $cajaAbierta)
                    <div class="mb-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-black text-amber-800">
                        Caja cerrada. No se pueden agregar, editar ni enviar productos hasta que caja este abierta.
                    </div>
                @endif

                @if ($modoConsulta)
                    <div class="mb-3 rounded-2xl border border-[#cfe0f4] bg-[#f8fbff] px-4 py-3 text-sm font-black text-[#174a92]">
                        Modo consulta. Esta mesa la atiende {{ $orden->mesero?->name ?? 'otro mesero' }}; puedes verla, pero no modificarla.
                    </div>
                @endif

                <header id="waiter-pos-header" class="sticky top-0 z-40 -mx-3 -mt-3 mb-5 rounded-[24px] border border-[#e5eaf1] bg-white px-4 py-3 shadow-[0_9px_28px_rgba(15,35,65,0.08)] sm:-mx-4 sm:-mt-4 sm:px-5">
                    <div class="flex flex-wrap items-center gap-2 border-b border-[#edf1f5] pb-3">
                        <div class="waiter-classic-table-label" aria-label="Mesa actual">
                            <span aria-hidden="true">🧾</span>
                            <strong>MESA {{ $mesa->numero }}</strong>
                        </div>

                        <a
                            id="header-mesas-button"
                            href="{{ route('mesero.index', ['current_team' => $currentTeam]) }}"
                            data-pending-count="{{ $detallesPendientesCantidad }}"
                            class="inline-flex h-11 items-center gap-2 rounded-2xl border border-[#dfe6ee] bg-white px-4 text-sm font-black text-[#10264a] shadow-[0_5px_14px_rgba(15,35,65,0.07)] transition active:scale-95"
                        >
                            <span class="text-lg" aria-hidden="true">🍽️</span>
                            <span>Mesas</span>
                        </a>

                        <form id="header-logout-form" method="POST" action="{{ route('mesero.logout') }}">
                            @csrf
                            <button
                                id="header-logout-button"
                                type="button"
                                class="inline-flex h-11 items-center gap-2 rounded-2xl border border-[#e5e5e5] bg-white px-4 text-sm font-black text-[#10264a] shadow-[0_5px_14px_rgba(15,35,65,0.07)] transition active:scale-95"
                            >
                                <span class="text-lg" aria-hidden="true">🚪</span>
                                <span>Salir</span>
                            </button>
                        </form>

                        <div class="relative">
                            <button
                                id="service-time-toggle"
                                type="button"
                                @disabled($orderingLocked)
                                class="inline-flex h-11 items-center gap-2 rounded-2xl border px-4 text-sm font-black shadow-[0_5px_14px_rgba(15,35,65,0.07)] transition active:scale-95 disabled:cursor-not-allowed disabled:opacity-50 {{ $tiempoServicio['clase'] }}"
                                aria-controls="service-time-menu"
                                aria-expanded="false"
                            >
                                <span class="text-lg" aria-hidden="true">{{ $tiempoServicio['icono'] }}</span>
                                <span>{{ $tiempoServicio['etiqueta'] }}</span>
                                <svg viewBox="0 0 24 24" class="h-4 w-4 fill-none stroke-current" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>

                            <div id="service-time-menu" class="absolute left-0 top-[calc(100%+8px)] z-[75] hidden w-60 overflow-hidden rounded-2xl border border-[#e1e7ef] bg-white p-2 shadow-[0_18px_45px_rgba(15,35,65,0.18)]">
                                @foreach ([
                                    1 => ['icono' => '🕒', 'etiqueta' => 'Primer tiempo', 'sub' => 'Entradas y botanas'],
                                    2 => ['icono' => '🕑', 'etiqueta' => 'Segundo tiempo', 'sub' => 'Platos principales'],
                                    3 => ['icono' => '🕐', 'etiqueta' => 'Tercer tiempo', 'sub' => 'Postres y cafe'],
                                ] as $numeroTiempo => $opcionTiempo)
                                    <form method="POST" action="{{ route('mesero.actualizar-tiempo', ['current_team' => $currentTeam, 'orden' => $orden]) }}">
                                        @csrf
                                        <input type="hidden" name="tiempo" value="{{ $numeroTiempo }}">
                                        <button
                                            type="submit"
                                            class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left transition active:scale-[0.98] {{ $tiempoActual === $numeroTiempo ? 'bg-[#f1f6f4]' : 'hover:bg-slate-50' }}"
                                        >
                                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white text-lg shadow-sm">{{ $opcionTiempo['icono'] }}</span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-sm font-black text-[#10264a]">{{ $opcionTiempo['etiqueta'] }}</span>
                                                <span class="block text-[11px] font-semibold text-slate-500">{{ $opcionTiempo['sub'] }}</span>
                                            </span>
                                            @if ($tiempoActual === $numeroTiempo)
                                                <span class="text-emerald-600">✓</span>
                                            @endif
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        </div>

                        <button
                            id="header-search-button"
                            type="button"
                            class="ml-auto inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-[#dfe6ee] bg-[#082a55] text-xl text-white shadow-[0_8px_18px_rgba(8,42,85,0.18)] transition active:scale-95"
                            aria-controls="catalog-search-mode"
                            aria-expanded="false"
                            aria-label="Buscar productos"
                        >
                            🔍
                        </button>
                    </div>

                    <div class="mt-3 flex min-w-0 items-center gap-2 text-xs font-black text-slate-500">
                        <span class="shrink-0 rounded-xl bg-[#eef4fb] px-3 py-2 text-base text-[#10264a]">Mesa {{ $mesa->numero }}</span>

                        <span class="inline-flex h-9 shrink-0 items-center gap-2 rounded-xl bg-[#eef6ff] px-3 text-xs font-black text-[#315f97]">
                            <svg viewBox="0 0 24 24" class="h-5 w-5 fill-none stroke-current" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            {{ $orden->numero_personas }} comensales
                        </span>

                        <span id="connection-status" class="hidden h-9 shrink-0 items-center gap-2 rounded-xl bg-[#edf7f1] px-3 text-xs font-black uppercase text-[#176b4b] md:inline-flex">
                            <svg viewBox="0 0 24 24" class="h-5 w-5 fill-none stroke-current" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>
                            <span data-connection-label>Conectado</span>
                        </span>

                        <span class="ml-auto inline-flex h-9 shrink-0 items-center gap-2 rounded-xl px-3 text-xs font-black uppercase {{ $cuentaSolicitada ? 'bg-amber-50 text-amber-700' : 'bg-[#edf7f1] text-[#176b4b]' }}">
                            <span class="h-2 w-2 rounded-full {{ $cuentaSolicitada ? 'bg-amber-500' : 'bg-[#1d9b69]' }}"></span>
                            {{ $estadoPedidoEtiqueta }}
                        </span>

                        <button
                            id="order-summary-toggle-primary-hidden"
                            type="button"
                            data-order-summary-trigger
                            data-order-summary-primary
                            class="hidden"
                            aria-controls="order-summary-panel"
                            aria-expanded="false"
                        >
                            <span class="flex min-w-0 items-center gap-3">
                                <svg viewBox="0 0 24 24" class="h-6 w-6 shrink-0 fill-none stroke-current" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M3 4h2l2.4 10.2a2 2 0 0 0 2 1.55h7.8a2 2 0 0 0 2-1.6L21 7H6"/></svg>
                                <span class="truncate text-base font-black">{{ $detallesPendientesCantidad }} producto{{ $detallesPendientesCantidad === 1 ? '' : 's' }} · ${{ number_format($totalPendiente, 2) }}</span>
                            </span>
                            <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0 fill-none stroke-current" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                    </div>
                </header>

                <div id="header-confirm-modal" class="fixed inset-0 z-[120] hidden bg-[#071a35]/55 p-3 backdrop-blur-sm">
                    <div class="flex min-h-full items-center justify-center">
                        <section class="w-full max-w-md rounded-3xl bg-white p-5 text-[#10264a] shadow-[0_28px_80px_rgba(7,26,53,0.38)]">
                            <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-[#eef4fb] text-2xl">!</div>
                            <h2 id="header-confirm-title" class="mt-4 text-center text-2xl font-black">Confirmar</h2>
                            <p id="header-confirm-message" class="mt-2 text-center text-sm font-bold leading-6 text-slate-500"></p>
                            <div class="mt-5 grid grid-cols-2 gap-2">
                                <button id="header-confirm-cancel" type="button" class="h-12 rounded-2xl border border-[#d8e5f2] bg-white text-sm font-black text-[#10264a] active:scale-[0.98]">Cancelar</button>
                                <button id="header-confirm-accept" type="button" class="h-12 rounded-2xl bg-[#087b55] text-sm font-black text-white shadow-[0_12px_24px_rgba(8,123,85,0.22)] active:scale-[0.98]">Continuar</button>
                            </div>
                        </section>
                    </div>
                </div>

                @if (session('status'))
                    <div class="mb-3 rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2 text-xs font-black text-emerald-700">
                        {{ session('status') }}
                    </div>
                    <div id="flash-toast" class="fixed right-3 top-3 z-[80] max-w-sm rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-black text-emerald-800 shadow-[0_18px_40px_rgba(16,185,129,0.24)]">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-3 rounded-xl border border-red-100 bg-red-50 px-3 py-2 text-xs font-black text-red-700">
                        {{ session('error') }}
                    </div>
                    <div id="flash-toast" class="fixed right-3 top-3 z-[80] max-w-sm rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-black text-red-800 shadow-[0_18px_40px_rgba(239,68,68,0.24)]">
                        {{ session('error') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-3 rounded-xl border border-red-100 bg-red-50 px-3 py-2 text-xs font-black text-red-700">
                        {{ $errors->first() }}
                    </div>
                    <div id="flash-toast" class="fixed right-3 top-3 z-[80] max-w-sm rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-black text-red-800 shadow-[0_18px_40px_rgba(239,68,68,0.24)]">
                        {{ $errors->first() }}
                    </div>
                @endif

                @if ($cuentaSolicitada)
                    <div class="mb-3 rounded-xl border border-amber-100 bg-amber-50 px-3 py-2 text-xs font-black text-amber-700">
                        Cuenta solicitada. Los productos ya no se pueden agregar desde esta pantalla.
                    </div>
                @endif

                <section id="catalog-search-mode" class="hidden min-h-0 flex-1 flex-col pb-24" aria-label="Busqueda de productos">
                    <div class="sticky top-[74px] z-30 -mx-1 mb-3 bg-[#fbfcfe] px-1 pb-2 pt-1 md:top-[78px]">
                        <label class="flex h-14 items-center gap-3 rounded-[18px] border-2 border-[#082a55] bg-white px-4 shadow-[0_12px_28px_rgba(8,42,85,0.13)]">
                            <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0 fill-none stroke-[#082a55]" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                            <input id="product-search" type="search" placeholder="Buscar platillo, bebida o categoria..." class="min-w-0 flex-1 bg-transparent text-base font-black text-[#10264a] outline-none placeholder:text-[#9aa9bc]">
                            <button id="product-search-clear" type="button" class="hidden grid h-9 w-9 place-items-center rounded-full bg-[#f0f3f7] text-xl font-black text-slate-500 active:scale-95" aria-label="Limpiar busqueda">×</button>
                            <button id="product-search-exit" type="button" class="grid h-10 w-10 place-items-center rounded-full bg-[#10264a] text-xl font-black text-white active:scale-95" aria-label="Cerrar busqueda">×</button>
                        </label>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto pr-1">
                        <div class="mb-2 flex items-center justify-between px-1">
                            <h2 class="text-lg font-black text-[#10264a]">Resultados</h2>
                            <span id="product-search-count" class="text-xs font-black uppercase text-slate-400">Escribe para buscar</span>
                        </div>
                        <div id="product-search-intro" class="rounded-[18px] border border-dashed border-[#cbd9e8] bg-white px-4 py-8 text-center text-sm font-black text-slate-500">
                            Busca cualquier platillo, bebida o categoria.
                        </div>
                        <div id="product-search-results" class="space-y-2"></div>
                        <div id="product-search-empty" class="hidden rounded-[18px] border border-dashed border-[#cbd9e8] bg-white px-4 py-8 text-center text-sm font-black text-slate-500">
                            Sin resultados para esta busqueda.
                        </div>
                    </div>
                </section>

                <div id="catalog-normal-shell" class="flex min-h-0 flex-1 flex-col">
                    <div class="sticky top-[74px] z-30 -mx-1 mb-3 bg-[#fbfcfe] px-1 pb-1 pt-1 md:top-[78px]">

                    <div class="mt-2 flex flex-wrap gap-2 pb-1" data-menu-shell>
                        <span id="menu-filter-label" class="sr-only">Todo</span>
                        <button type="button" data-menu-filter="todo" data-menu-label="Todo" class="menu-filter-option inline-flex h-10 shrink-0 items-center gap-2 rounded-[14px] border border-[#dbe4ee] bg-[#082a55] px-3 text-xs font-black text-white shadow-sm active:scale-[0.98] sm:h-11 sm:px-4 sm:text-sm">
                            <svg viewBox="0 0 24 24" class="h-5 w-5 fill-none stroke-current" stroke-width="2" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/></svg>
                            Todo
                        </button>
                        <button type="button" data-menu-filter="comida" data-menu-label="Comida" class="menu-filter-option inline-flex h-10 shrink-0 items-center gap-2 rounded-[14px] border border-[#dbe4ee] bg-white px-3 text-xs font-black text-[#10264a] shadow-sm active:scale-[0.98] sm:h-11 sm:px-4 sm:text-sm">
                            <svg viewBox="0 0 24 24" class="h-5 w-5 fill-none stroke-[#f59e0b]" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 17h16"/><path d="M6 17a6 6 0 0 1 12 0"/><path d="M12 7V5"/><path d="M9 5h6"/><path d="M3 20h18"/></svg>
                            Comida
                        </button>
                        <button type="button" data-menu-filter="bebida" data-menu-label="Bebidas" class="menu-filter-option inline-flex h-10 shrink-0 items-center gap-2 rounded-[14px] border border-[#dbe4ee] bg-white px-3 text-xs font-black text-[#10264a] shadow-sm active:scale-[0.98] sm:h-11 sm:px-4 sm:text-sm">
                            <svg viewBox="0 0 24 24" class="h-5 w-5 fill-none stroke-[#1682dd]" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 7h14l-1 14H6L5 7Z"/><path d="M8 3h8"/><path d="M12 3v4"/></svg>
                            Bebidas
                        </button>
                        <button type="button" data-menu-filter="postres" data-menu-label="Postres" class="menu-filter-option inline-flex h-10 shrink-0 items-center gap-2 rounded-[14px] border border-[#dbe4ee] bg-white px-3 text-xs font-black text-[#10264a] shadow-sm active:scale-[0.98] sm:h-11 sm:px-4 sm:text-sm">
                            <svg viewBox="0 0 24 24" class="h-5 w-5 fill-none stroke-[#8a4fd3]" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h16v10H4z"/><path d="M6 10c1-4 11-4 12 0"/><path d="M8 6c0-1 1-2 2-2s2 1 2 2"/><path d="M12 6c0-1 1-2 2-2s2 1 2 2"/></svg>
                            Postres
                        </button>
                        <button type="button" data-menu-filter="favoritos" data-menu-label="Favoritos" class="menu-filter-option inline-flex h-10 shrink-0 items-center gap-2 rounded-[14px] border border-[#dbe4ee] bg-white px-3 text-xs font-black text-[#10264a] shadow-sm active:scale-[0.98] sm:h-11 sm:px-4 sm:text-sm">
                            <svg viewBox="0 0 24 24" class="h-5 w-5 fill-none stroke-[#ef476f]" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8Z"/></svg>
                            Favoritos
                        </button>
                    </div>
                </div>

                <div id="category-back-bar" class="mb-4 hidden items-center justify-between gap-3 rounded-[18px] border border-[#dfe7f0] bg-white px-4 py-3 shadow-sm">
                    <button id="category-back-button" type="button" class="inline-flex h-11 items-center gap-2 rounded-xl bg-[#f3f6fa] px-4 text-base font-black text-[#10264a] active:scale-95">
                        <span class="text-xl">←</span>
                        <span id="active-category-name">Productos</span>
                    </button>
                    <span class="text-sm font-bold text-slate-400">Toca un producto para agregarlo</span>
                </div>

                <div id="product-catalog" class="min-h-0 flex-1 space-y-4 overflow-y-auto pb-24 pr-1">
                    <div id="category-overview" class="space-y-2">
                        <div class="flex items-center gap-3 px-1">
                            <svg viewBox="0 0 24 24" class="h-6 w-6 fill-none stroke-[#11734f]" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 3v7M3 3v4a3 3 0 0 0 6 0V3M6 10v11M16 3v18M20 3c-3 2-4 5-4 9h4V3Z"/></svg>
                            <h2 class="text-xl font-black tracking-[-0.01em] text-[#10264a]">Elige una categoría</h2>
                        </div>

                        <div id="category-grid" class="grid grid-cols-2 gap-2.5 pb-1 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                            @foreach ($categoriasConProductos as $categoria)
                                @php
                                    $productoPortada = $categoria->productos->first(fn ($producto) => filled($producto->imagen_path)) ?? $categoria->productos->first();
                                    $categorySections = $categoria->productos
                                        ->map(fn ($producto) => $seccionProducto($producto, $categoria))
                                        ->unique()
                                        ->values()
                                        ->implode(' ');
                                    $nombreCategoriaNormalizado = $normalizar($categoria->nombre);
                                    $categoriaTema = match (true) {
                                        str_contains($nombreCategoriaNormalizado, 'DESAYUNO') => ['icon' => '☼', 'circle' => 'bg-[#fff8e9] text-[#f2a30b]'],
                                        str_contains($nombreCategoriaNormalizado, 'ENTRADA') => ['icon' => '☆', 'circle' => 'bg-[#fff1e9] text-[#f06c24]'],
                                        str_contains($nombreCategoriaNormalizado, 'CARNE') => ['icon' => '◎', 'circle' => 'bg-[#fff0f3] text-[#ef476f]'],
                                        str_contains($nombreCategoriaNormalizado, 'BURRITO') => ['icon' => '◇', 'circle' => 'bg-[#eef9f3] text-[#17835a]'],
                                        str_contains($nombreCategoriaNormalizado, 'ENSALADA') => ['icon' => '♧', 'circle' => 'bg-[#eef9ef] text-[#399a45]'],
                                        str_contains($nombreCategoriaNormalizado, 'KID') => ['icon' => '☺', 'circle' => 'bg-[#f6efff] text-[#7c4bd2]'],
                                        str_contains($nombreCategoriaNormalizado, 'POLLO') => ['icon' => '◌', 'circle' => 'bg-[#fff7eb] text-[#b57427]'],
                                        str_contains($nombreCategoriaNormalizado, 'MARISCO') => ['icon' => '≈', 'circle' => 'bg-[#eef7ff] text-[#2474be]'],
                                        str_contains($nombreCategoriaNormalizado, 'PASTA') => ['icon' => '≋', 'circle' => 'bg-[#fff7e8] text-[#f0a114]'],
                                        str_contains($nombreCategoriaNormalizado, 'BEBIDA') => ['icon' => '◫', 'circle' => 'bg-[#eef7ff] text-[#1682dd]'],
                                        default => ['icon' => '•', 'circle' => 'bg-[#f2f5f8] text-[#60748e]'],
                                    };
                                @endphp

                                <button
                                    type="button"
                                    data-category-tile="categoria:{{ $categoria->id }}"
                                    data-category-label="{{ $categoria->nombre }}"
                                    data-category-sections="{{ $categorySections }}"
                                    class="group grid min-h-[118px] overflow-hidden rounded-[16px] border border-[#e1e7ee] bg-white text-left shadow-[0_8px_18px_rgba(15,35,65,0.07)] transition duration-150 active:scale-[0.985]"
                                >
                                    <div class="relative h-16 overflow-hidden bg-[#eef2f6] md:h-[72px]">
                                        @if ($productoPortada?->imagen_path)
                                            <img src="{{ asset($productoPortada->imagen_path) }}" alt="{{ $categoria->nombre }}" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-200 group-active:scale-[1.02]">
                                        @else
                                            <div class="grid h-full w-full place-items-center bg-[linear-gradient(135deg,#fff5de,#f3dfbb)]">
                                                <span class="text-xl font-black text-[#8d6b39]">{{ strtoupper(substr($categoria->nombre, 0, 2)) }}</span>
                                            </div>
                                        @endif
                                        <span class="absolute right-2 top-2 grid h-8 w-8 place-items-center rounded-full bg-white/95 text-lg font-normal leading-none shadow-sm {{ $categoriaTema['circle'] }}">{{ $categoriaTema['icon'] }}</span>
                                    </div>

                                    <div class="grid min-w-0 gap-1 px-3 py-2 [&>.shrink-0]:hidden">
                                        <span class="line-clamp-2 break-words text-base font-black leading-tight text-[#10264a]">{{ $categoria->nombre }}</span>
                                        <span class="text-xs font-bold text-[#60748e]">{{ $categoria->productos->count() }} producto{{ $categoria->productos->count() === 1 ? '' : 's' }}</span>
                                        <span class="shrink-0 text-2xl font-light leading-none text-[#70839a]">›</span>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    @foreach ($seccionesCatalogo as $sectionKey => $sectionLabel)
                        @php
                            $hayProductosSeccion = $categoriasConProductos->contains(function ($categoria) use ($seccionProducto, $sectionKey) {
                                return $categoria->productos->contains(fn ($producto) => $seccionProducto($producto, $categoria) === $sectionKey);
                            });
                        @endphp

                        @if ($hayProductosSeccion)
                            <section data-section-block="{{ $sectionKey }}" class="hidden space-y-3">
                                <div data-section-heading class="flex items-end justify-between gap-3 border-b border-[#e6eef7] pb-2">
                                    <h2 class="text-xl font-black text-[#14233e]">{{ $sectionLabel }}</h2>
                                    <span class="rounded-full bg-[#edf4fb] px-3 py-1 text-xs font-black text-[#174a92]">{{ $sectionLabel }}</span>
                                </div>

                                @foreach ($categoriasConProductos as $categoria)
                                    @php
                                        $productosSeccion = $categoria->productos
                                            ->filter(fn ($producto) => $seccionProducto($producto, $categoria) === $sectionKey)
                                            ->values();
                                    @endphp

                                    @if ($productosSeccion->isNotEmpty())
                                        <section data-category-block data-section="{{ $sectionKey }}" data-category-id="{{ $categoria->id }}" class="space-y-2">
                                            <h3 data-category-title class="text-lg font-black text-[#10264a]">{{ $categoria->nombre }}</h3>

                                            <div class="grid gap-3 [grid-template-columns:repeat(auto-fit,minmax(150px,1fr))] xl:[grid-template-columns:repeat(auto-fit,minmax(180px,1fr))]">
                                                @foreach ($productosSeccion as $producto)
                                                    @php
                                                        $partesNombre = array_values(array_filter(explode(' ', $producto->nombre)));
                                                        $iniciales = strtoupper(substr($partesNombre[0] ?? $producto->nombre, 0, 1).substr($partesNombre[1] ?? '', 0, 1));
                                                        $tieneModificadores = (int) ($producto->modificadores_activos_count ?? 0) > 0;
                                                    @endphp

                                                    <form
                                                        method="POST"
                                                        action="{{ route('mesero.agregar-producto', ['current_team' => $currentTeam, 'orden' => $orden]) }}"
                                                        class="product-card relative cursor-pointer overflow-hidden rounded-[16px] border border-[#e0e7ef] bg-white p-2.5 shadow-[0_8px_18px_rgba(15,35,65,0.07)] transition active:scale-[0.985]"
                                                        data-product-card
                                                        data-product-name="{{ strtolower($producto->nombre.' '.$categoria->nombre.' '.($producto->estacionPreparacion->nombre ?? '')) }}"
                                                        data-section="{{ $sectionKey }}"
                                                        data-category-id="{{ $categoria->id }}"
                                                        data-product-id="{{ $producto->id }}"
                                                        data-product-title="{{ $producto->nombre }}"
                                                        data-product-category="{{ $categoria->nombre }}"
                                                        data-product-price="{{ number_format((float) $producto->precio, 2, '.', '') }}"
                                                        data-product-has-modifiers="{{ $tieneModificadores ? '1' : '0' }}"
                                                        data-product-modifiers-loaded="{{ $tieneModificadores ? '0' : '1' }}"
                                                        data-product-modifiers-url="{{ route('mesero.producto-opciones', ['current_team' => $currentTeam, 'producto' => $producto]) }}"
                                                        data-product-modifiers='[]'
                                                    >
                                                        @csrf
                                                        <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                                                        <input type="hidden" name="cantidad" value="1">

                                                        @if ($producto->imagen_path)
                                                            <img src="{{ asset($producto->imagen_path) }}" alt="{{ $producto->nombre }}" loading="lazy" decoding="async" class="h-[96px] w-full rounded-[14px] object-cover md:h-[108px] xl:h-36">
                                                        @else
                                                            <div class="grid h-[96px] w-full place-items-center rounded-[14px] bg-[radial-gradient(circle_at_30%_20%,#fff7cf,#f1b56a_45%,#7d321f_100%)] md:h-[108px] xl:h-36">
                                                                <span class="rounded-full bg-white/90 px-3 py-2 text-xl font-black text-[#14233e] shadow-sm">{{ $iniciales }}</span>
                                                            </div>
                                                        @endif

                                                        <div class="mt-2 flex items-end justify-between gap-2">
                                                            <div class="min-w-0">
                                                                <div class="break-words text-base font-black leading-tight text-[#10264a]">{{ $producto->nombre }}</div>
                                                                <div class="mt-0.5 hidden break-words text-xs font-semibold leading-tight text-slate-500 xl:block">{{ $categoria->nombre }}</div>
                                                                <div class="mt-1 text-base font-black text-[#10264a]">${{ number_format((float) $producto->precio, 2) }}</div>
                                                                @if ($tieneModificadores)
                                                                    <div class="mt-1 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-black uppercase text-amber-700">Opciones</div>
                                                                @endif
                                                            </div>

                                                            <div class="flex shrink-0 items-center gap-2">
                                                                <button type="button" data-favorite-toggle="{{ $producto->id }}" class="grid h-10 w-10 place-items-center rounded-xl border border-[#dbe4ee] bg-white text-lg font-black text-[#ef476f] shadow-sm active:scale-95" aria-label="Favorito">
                                                                    ♡
                                                                </button>
                                                                <button type="submit" class="grid h-12 w-12 place-items-center rounded-2xl bg-[#087b55] text-3xl font-medium leading-none text-white shadow-[0_8px_18px_rgba(8,123,85,0.22)] active:scale-95" aria-label="Agregar producto">+</button>
                                                            </div>
                                                        </div>
                                                    </form>
                                                @endforeach
                                            </div>
                                        </section>
                                    @endif
                                @endforeach
                            </section>
                        @endif
                    @endforeach

                    <div id="product-empty-state" class="hidden rounded-xl border border-dashed border-[#cbd9e8] bg-[#f8fbff] p-8 text-center text-lg font-black text-[#14233e]">
                        Sin productos en esta vista
                    </div>
                </div>
                <div id="product-pagination" class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#d8e5f2] bg-[#f8fbff] px-3 py-2 text-xs font-black text-[#31527f]">
                    <span id="product-pagination-info">Productos</span>
                    <div class="flex items-center gap-2">
                        <button id="product-pagination-prev" type="button" class="h-9 rounded-lg border border-[#d8e5f2] bg-white px-3 active:scale-95">Anterior</button>
                        <span id="product-pagination-page" class="min-w-20 text-center text-[#10264a]">1 / 1</span>
                        <button id="product-pagination-next" type="button" class="h-9 rounded-lg border border-[#d8e5f2] bg-white px-3 active:scale-95">Siguiente</button>
                    </div>
                </div>
                </div>
            </section>

            <aside id="order-summary-panel" class="waiter-order-review fixed inset-x-0 bottom-0 z-50 hidden max-h-[min(85dvh,calc(100dvh-1rem))] flex-col overflow-hidden rounded-t-[24px] border border-[#d8e5f2] bg-[#f8fbff] p-3 text-[#14233e] shadow-[0_-18px_70px_rgba(7,26,53,0.24)] sm:inset-x-4 sm:bottom-4 sm:max-h-[min(82dvh,calc(100dvh-2rem))] sm:rounded-[22px] xl:inset-x-auto xl:left-3 xl:right-auto xl:top-14 xl:bottom-auto xl:w-[min(94vw,520px)] xl:max-h-[calc(100dvh-4.25rem)] xl:rounded-[16px] xl:shadow-[0_28px_80px_rgba(7,26,53,0.28)]" data-order-review-panel>
                <header class="waiter-order-review-header mb-2 flex shrink-0 items-center justify-between gap-3" data-order-review-header>
                    <div class="min-w-0">
                        <div class="break-all text-[11px] font-black uppercase tracking-wide text-slate-400">Orden {{ $orden->folio }}</div>
                        <h2 class="mt-0.5 text-lg font-black leading-tight">Revisar pedido</h2>
                        <div class="mt-1 text-xs font-bold text-slate-500">Mesa {{ $mesa->numero }} · {{ $orden->numero_personas }} comensales</div>
                    </div>
                    <div class="flex shrink-0 items-center">
                        <button id="order-review-notes-mode" type="button" class="inline-flex items-center gap-2 active:scale-95" title="Comentarios" aria-label="Activar modo comentarios" data-review-mode-button="notes">
                            <span class="text-2xl leading-none" aria-hidden="true">💬</span>
                            <span>Comentarios</span>
                        </button>
                        <button id="order-review-delete-mode" type="button" class="inline-flex items-center gap-2 active:scale-95" title="Eliminar" aria-label="Activar modo eliminar" data-review-mode-button="delete">
                            <span class="text-2xl leading-none" aria-hidden="true">🗑</span>
                            <span>Eliminar</span>
                        </button>
                        <button id="order-summary-close" type="button" class="grid place-items-center font-black active:scale-95" aria-label="Cerrar revisar pedido" title="Cerrar">
                            ×
                        </button>
                    </div>
                </header>

                <div id="order-review-mode-banner" class="mb-2 hidden shrink-0 rounded-lg border px-3 py-2 text-xs font-black" data-review-mode-banner></div>

                <div class="waiter-order-review-list min-h-0 flex-1 space-y-1 overflow-y-auto pr-1" data-order-review-scroll>
                    @forelse ($detallesPendientes as $detalle)
                        @php
                            $detalleProductoModificadores = $detalle->producto?->modificadores
                                ?->map(fn ($modificador) => [
                                    'id' => $modificador->id,
                                    'nombre' => $modificador->nombre,
                                    'tipo' => $modificador->tipo_seleccion,
                                    'obligatorio' => (bool) $modificador->obligatorio,
                                    'min' => (int) $modificador->min_selecciones,
                                    'max' => $modificador->max_selecciones ? (int) $modificador->max_selecciones : null,
                                    'opciones' => $modificador->opciones
                                        ->map(fn ($opcion) => [
                                            'id' => $opcion->id,
                                            'nombre' => $opcion->nombre,
                                            'precio_delta' => (float) $opcion->precio_delta,
                                        ])
                                        ->values(),
                                ])
                                ->values() ?? collect();
                            $detalleSeleccionActual = collect($detalle->modificadores_resumen ?? [])
                                ->groupBy('modificador_id')
                                ->map(fn ($opciones) => $opciones->pluck('opcion_id')->map(fn ($id) => (string) $id)->values())
                                ->all();
                            $detallePrecioBase = max(0, (float) $detalle->precio_unitario - collect($detalle->modificadores_resumen ?? [])->sum(fn ($item) => (float) ($item['precio_delta'] ?? 0)));
                        @endphp
                        <article class="text-[#14233e]" data-review-item data-detail-id="{{ $detalle->id }}" data-detail-title="{{ $detalle->producto->nombre }}" data-review-selected="0">
                            <div class="review-item-main">
                                <div class="min-w-0">
                                    <div class="review-product-title">
                                        <span class="review-product-qty">{{ (int) $detalle->cantidad }}</span>
                                        <span>{{ $detalle->producto->nombre }}</span>
                                    </div>

                                    <div class="review-note-line" data-review-note-display>
                                        <span class="review-note-label">Nota:</span>
                                        <span data-review-note-text>{{ filled($detalle->observaciones) ? $detalle->observaciones : 'Sin nota' }}</span>
                                    </div>

                                    @if (! empty($detalle->modificadores_resumen))
                                        <div class="review-modifiers">
                                            @foreach ($detalle->modificadores_resumen as $modificadorResumen)
                                                <div>
                                                    {{ $modificadorResumen['modificador'] ?? 'Opción' }}: {{ $modificadorResumen['opcion'] ?? '' }}
                                                    @if ((float) ($modificadorResumen['precio_delta'] ?? 0) > 0)
                                                        +${{ number_format((float) $modificadorResumen['precio_delta'], 2) }}
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <div class="review-item-actions" data-review-item-actions>
                                    <button
                                        type="button"
                                        class="review-item-action"
                                        data-review-item-action="notes"
                                        aria-label="Editar comentario de {{ $detalle->producto->nombre }}"
                                        title="Editar comentario"
                                    >📝</button>

                                    <button
                                        type="button"
                                        class="review-item-action"
                                        data-review-item-action="delete"
                                        aria-label="Eliminar {{ $detalle->producto->nombre }}"
                                        title="Eliminar producto"
                                    >🗑</button>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('mesero.actualizar-detalle', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}" class="hidden" data-review-note-form data-async-order-form>
                                @csrf
                                @method('PATCH')
                                <textarea name="observaciones" maxlength="255" rows="2" placeholder="Agregar o editar nota...">{{ $detalle->observaciones }}</textarea>
                            </form>

                            <form method="POST" action="{{ route('mesero.eliminar-detalle', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}" class="hidden" data-review-delete-form data-async-order-form>
                                @csrf
                                @method('DELETE')
                            </form>
                        </article>
                    @empty
                        <div class="grid min-h-36 place-items-center rounded-xl border border-dashed border-[#cbd9e8] bg-white p-5 text-center">
                            <div>
                                <div class="text-lg font-black">Sin productos nuevos</div>
                                @if ($detallesEnviados->isNotEmpty())
                                    <div class="mt-2 text-sm font-semibold text-slate-500">
                                        {{ $detallesEnviados->count() }} producto{{ $detallesEnviados->count() === 1 ? '' : 's' }} ya enviado{{ $detallesEnviados->count() === 1 ? '' : 's' }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforelse

                    @if ($detallesEnProceso->isNotEmpty())
                        <div class="flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-black text-amber-800">
                            <span class="text-base">&#9203;</span>
                            <span>{{ $detallesEnProceso->count() }} producto{{ $detallesEnProceso->count() === 1 ? '' : 's' }} en cocina/barra</span>
                        </div>
                    @endif
                </div>

                <div class="hidden shrink-0 border-t border-[#d8e5f2] bg-[#f8fbff] pt-2" data-review-notes-actions>
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" class="rounded-xl border border-[#d8e5f2] bg-white text-sm font-black text-[#174a92] active:scale-[0.98]" data-review-cancel-mode>
                            Cancelar
                        </button>
                        <button type="button" class="rounded-xl bg-[#075bd8] text-sm font-black text-white active:scale-[0.98]" data-review-save-notes>
                            Guardar nota
                        </button>
                    </div>
                </div>

                <div class="hidden shrink-0 border-t border-[#f4ccd4] bg-[#fff8f9] pt-2" data-review-delete-actions>
                    <button type="button" class="w-full rounded-xl border border-[#f2c9d0] bg-white text-sm font-black text-rose-700 active:scale-[0.98]" data-review-cancel-mode>
                        Cancelar modo eliminar
                    </button>
                </div>

                <div class="waiter-order-review-footer mt-3 shrink-0 space-y-2 border-t border-[#d8e5f2] pt-3" data-order-review-footer>
                    <button type="button" data-order-summary-close class="h-10 w-full rounded-xl border border-[#d8e5f2] bg-white text-sm font-black text-[#174a92] active:scale-[0.98]">
                        ← Regresar a productos
                    </button>

                    <div class="grid grid-cols-[1fr_auto] items-center gap-3 rounded-xl bg-white px-3 py-2">
                        <div>
                            <div class="text-sm font-black">{{ $detallesPendientesCantidad }} producto{{ $detallesPendientesCantidad === 1 ? '' : 's' }}</div>
                            <div class="mt-0.5 text-xs font-bold text-slate-500">Subtotal: ${{ number_format($subtotalPendiente, 2) }}</div>
                        </div>
                        <div class="text-2xl font-black">${{ number_format($totalPendiente, 2) }}</div>
                    </div>

                    <form method="POST" action="{{ route('mesero.enviar-orden', ['current_team' => $currentTeam, 'orden' => $orden]) }}" data-direct-send-order>
                        @csrf
                        <button
                            type="submit"
                            data-direct-send-button
                            @disabled($detallesPendientes->isEmpty() || $orderingLocked)
                            class="h-14 w-full rounded-2xl bg-[#087b55] py-3 text-base font-black uppercase text-white shadow-[0_12px_26px_rgba(8,123,85,0.24)] active:scale-[0.98] disabled:cursor-not-allowed disabled:bg-slate-400 disabled:opacity-60"
                        >
                            Enviar comida y bebidas
                        </button>
                    </form>

                    <form method="POST" action="{{ route('mesero.solicitar-cuenta', ['current_team' => $currentTeam, 'orden' => $orden]) }}" data-async-order-form data-confirm-modal data-confirm-title="Solicitar cuenta" data-confirm-message="Caja podra cobrar esta mesa. Solo continua si cocina/barra ya marco todo como listo." data-confirm-action="Solicitar cuenta">
                        @csrf
                        <button
                            type="submit"
                            @disabled(! $puedeSolicitarCuenta)
                            class="h-10 w-full rounded-xl border border-amber-200 bg-amber-50 text-sm font-black text-amber-800 active:scale-[0.98] disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-100 disabled:text-slate-400"
                        >
                            {{ $cuentaSolicitada ? 'Cuenta solicitada' : 'Solicitar cuenta' }}
                        </button>
                    </form>
                </div>
            </aside>

            <div id="note-editor-modal" class="fixed inset-0 z-[115] hidden bg-[#071a35]/50 p-0 backdrop-blur-sm sm:p-3" data-note-editor-modal>
                <div class="flex min-h-[100dvh] items-end justify-center sm:items-center">
                    <form id="note-editor-form" method="POST" class="flex max-h-[min(92dvh,720px)] w-full max-w-lg flex-col overflow-hidden rounded-t-[24px] bg-white text-[#14233e] shadow-[0_28px_80px_rgba(7,26,53,0.35)] sm:rounded-2xl" data-note-editor-panel data-async-order-form>
                        @csrf
                        @method('PATCH')
                        <header class="shrink-0 border-b border-[#e5edf5] px-4 py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="text-xs font-black uppercase tracking-wide text-slate-400">Nota</div>
                                    <h2 id="note-editor-title" class="mt-1 break-words text-lg font-black leading-tight sm:text-xl">Nota</h2>
                                </div>
                                <button id="note-editor-close" type="button" class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-[#d8e5f2] bg-white text-xl font-black text-[#14233e] active:scale-95" aria-label="Cerrar editor de nota">
                                    x
                                </button>
                            </div>
                        </header>

                        <div class="min-h-0 flex-1 overflow-y-auto px-4 py-4">
                            <label class="grid gap-2 text-xs font-black uppercase tracking-wide text-slate-500">
                                Nota
                                <textarea id="note-editor-textarea" name="observaciones" maxlength="255" rows="5" class="min-h-[112px] w-full resize-y rounded-2xl border border-[#cbd9ea] bg-[#f8fbff] px-4 py-3 text-base font-semibold leading-6 text-[#14233e] outline-none focus:border-[#174a92] focus:ring-4 focus:ring-[#174a92]/10" placeholder="Ej. Sin cebolla, salsa aparte..."></textarea>
                            </label>
                        </div>

                        <footer class="grid shrink-0 grid-cols-2 gap-2 border-t border-[#e5edf5] bg-white px-4 py-3 pb-[max(12px,env(safe-area-inset-bottom))]">
                            <button id="note-editor-cancel" type="button" class="h-12 rounded-xl border border-[#d8e5f2] bg-white text-base font-black text-[#174a92] active:scale-[0.98]">
                                Cancelar
                            </button>
                            <button type="submit" class="h-12 rounded-xl bg-[#071a35] text-base font-black text-white shadow-[0_12px_26px_rgba(7,26,53,0.22)] active:scale-[0.98]">
                                Guardar nota
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

            <div id="pretty-confirm-modal" class="fixed inset-0 z-[95] hidden bg-[#071a35]/55 p-3 backdrop-blur-sm">
                <div class="flex min-h-full items-center justify-center">
                    <section class="w-full max-w-md rounded-2xl bg-white p-4 text-[#14233e] shadow-[0_28px_80px_rgba(7,26,53,0.38)]">
                        <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-[#eef4fb] text-2xl font-black text-[#174a92]">!</div>
                        <h2 id="pretty-confirm-title" class="mt-4 text-center text-2xl font-black">Confirmar</h2>
                        <p id="pretty-confirm-message" class="mt-2 text-center text-sm font-bold leading-6 text-slate-500">Revisa la accion antes de continuar.</p>
                        <div class="mt-5 grid grid-cols-2 gap-2">
                            <button id="pretty-confirm-cancel" type="button" class="h-12 rounded-xl border border-[#d8e5f2] bg-white text-sm font-black text-[#14233e] active:scale-[0.98]">
                                Cancelar
                            </button>
                            <button id="pretty-confirm-action" type="button" class="h-12 rounded-xl bg-[#071a35] text-sm font-black text-white shadow-[0_14px_28px_rgba(7,26,53,0.22)] active:scale-[0.98]">
                                Confirmar
                            </button>
                        </div>
                    </section>
                </div>
            </div>

            <div id="modifier-modal" class="fixed inset-0 z-[90] hidden" data-window-modal="work">
                <div class="flex min-h-full items-center justify-center">
                    <form id="modifier-modal-form" class="flex flex-col" data-window-modal-panel>
                        <header class="modifier-ref-header">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="modifier-ref-eyebrow">Opciones</div>
                                    <h2 id="modifier-modal-title">Producto</h2>
                                    <div id="modifier-modal-price">$0.00</div>
                                    <div id="modifier-modal-help">Selecciona cantidad, elige tus opciones y agrega una nota si quieres.</div>
                                </div>
                                <x-modal-window-controls close-target="#modifier-modal-close" />
                                <button id="modifier-modal-close" type="button" class="hidden">x</button>
                            </div>
                        </header>

                        <section class="modifier-ref-quantity" data-window-modal-collapsible>
                            <div class="modifier-ref-step-heading">
                                <span class="modifier-ref-step-badge">1</span>
                                <span>CANTIDAD</span>
                            </div>
                            <div class="modifier-ref-quantity-card">
                                <input id="modifier-modal-quantity" type="number" inputmode="numeric" min="1" max="99" step="1" value="1" aria-label="Cantidad">
                                <div class="modifier-ref-qty-actions">
                                    <button type="button" data-modal-qty="-1" aria-label="Quitar una unidad">−</button>
                                    <button type="button" data-modal-qty="1" aria-label="Agregar una unidad">+</button>
                                </div>
                            </div>
                        </section>

                        <div id="modifier-modal-options" data-window-modal-body data-window-modal-scroll></div>

                        <footer class="modifier-ref-footer" data-window-modal-footer>
                            <section class="modifier-ref-note-card">
                                <div class="modifier-ref-note-heading">
                                    <span class="modifier-ref-step-badge">3</span>
                                    <span>NOTA DE ESTA UNIDAD</span>
                                </div>
                                <input id="modifier-modal-note" type="text" maxlength="255" placeholder="Nota solo para esta unidad" autocomplete="off">
                            </section>

                            <button id="modifier-apply-all" type="button" class="hidden">
                                Usar estas opciones y nota en todas las unidades
                            </button>

                            <div id="modifier-modal-error" class="hidden"></div>

                            <div id="modifier-modal-actions" class="modifier-ref-actions">
                                <button id="modifier-modal-cancel" type="button">Cancelar</button>
                                <button id="modifier-modal-prev" type="button" class="hidden">Anterior</button>
                                <button id="modifier-modal-submit" type="submit">Agregar</button>
                            </div>

                            <div class="modifier-ref-steps" aria-hidden="true">
                                <span class="modifier-ref-step-mini"><b>1</b><span>Cantidad</span></span>
                                <span class="modifier-ref-step-arrow">›</span>
                                <span class="modifier-ref-step-mini"><b>2</b><span>Opciones</span></span>
                                <span class="modifier-ref-step-arrow">›</span>
                                <span class="modifier-ref-step-mini"><b>3</b><span>Nota</span></span>
                                <span class="modifier-ref-step-arrow">›</span>
                                <span class="modifier-ref-step-mini"><b>4</b><span>Agregar</span></span>
                            </div>
                        </footer>
                    </form>
                </div>
            </div>

            <button
                id="order-summary-toggle"
                type="button"
                data-order-summary-trigger
                data-order-summary-bottom
                class="fixed inset-x-3 bottom-3 z-[70] grid min-h-[74px] grid-cols-[1fr_auto] items-center gap-3 rounded-[20px] border border-[#e0e7ee] bg-white px-4 py-2.5 text-left text-[#10264a] shadow-[0_12px_32px_rgba(15,35,65,0.14)] active:scale-[0.995] md:inset-x-5"
                aria-controls="order-summary-panel"
                aria-expanded="false"
            >
                <span class="flex min-w-0 items-center gap-4">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-[#eaf8f1] text-[#087b55]">
                        <svg viewBox="0 0 24 24" class="h-6 w-6 fill-none stroke-current" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8h12l1 13H5L6 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/><path d="M9 13c.7 1 1.7 1.5 3 1.5s2.3-.5 3-1.5"/></svg>
                    </span>
                    <span class="min-w-0">
                        @if ($detallesPendientesCantidad > 0)
                            <span class="block truncate text-lg font-black">{{ $detallesPendientesCantidad }} producto{{ $detallesPendientesCantidad === 1 ? '' : 's' }} · ${{ number_format($totalPendiente, 2) }}</span>
                            <span class="mt-1 block text-sm font-semibold text-[#7789a0]">Revisa el pedido antes de enviarlo</span>
                        @else
                            <span class="block text-lg font-black">Pedido vacío</span>
                            <span class="mt-1 block text-sm font-semibold text-[#7789a0]">Agrega productos para comenzar</span>
                        @endif
                    </span>
                </span>
                <span class="inline-flex h-12 min-w-[136px] items-center justify-center gap-2 rounded-2xl bg-[linear-gradient(135deg,#178d61,#087b55)] px-4 text-sm font-black text-white shadow-[0_8px_20px_rgba(8,123,85,0.22)] sm:min-w-[170px]">
                    Revisar pedido <span class="text-2xl font-light">›</span>
                </span>
            </button>
        </div>

        <script>
            (function () {
                const searchInput = document.getElementById('product-search');
                const searchClearButton = document.getElementById('product-search-clear');
                const headerSearchButton = document.getElementById('header-search-button');
                const searchModePanel = document.getElementById('catalog-search-mode');
                const normalCatalogShell = document.getElementById('catalog-normal-shell');
                const searchExitButton = document.getElementById('product-search-exit');
                const searchResults = document.getElementById('product-search-results');
                const searchIntro = document.getElementById('product-search-intro');
                const searchEmpty = document.getElementById('product-search-empty');
                const searchCount = document.getElementById('product-search-count');
                const sectionHeadings = Array.from(document.querySelectorAll('[data-section-heading]'));
                const categoryTitles = Array.from(document.querySelectorAll('[data-category-title]'));
                const filterToggle = document.getElementById('menu-filter-toggle');
                const filterLabel = document.getElementById('menu-filter-label');
                const filterPanel = document.getElementById('menu-filter-panel');
                const filterShell = document.querySelector('[data-menu-shell]');
                const filterOptions = Array.from(document.querySelectorAll('[data-menu-filter]'));
                const productCards = Array.from(document.querySelectorAll('[data-product-card]'));
                const productForms = Array.from(document.querySelectorAll('form[data-product-card]'));
                const categoryBlocks = Array.from(document.querySelectorAll('[data-category-block]'));
                const sectionBlocks = Array.from(document.querySelectorAll('[data-section-block]'));
                const emptyState = document.getElementById('product-empty-state');
                const productCatalog = document.getElementById('product-catalog');
                const productPagination = document.getElementById('product-pagination');
                const productPaginationInfo = document.getElementById('product-pagination-info');
                const productPaginationPage = document.getElementById('product-pagination-page');
                const productPaginationPrev = document.getElementById('product-pagination-prev');
                const productPaginationNext = document.getElementById('product-pagination-next');
                const categoryOverview = document.getElementById('category-overview');
                const categoryTiles = Array.from(document.querySelectorAll('[data-category-tile]'));
                const categoryBackBar = document.getElementById('category-back-bar');
                const categoryBackButton = document.getElementById('category-back-button');
                const activeCategoryName = document.getElementById('active-category-name');
                const connectionStatus = document.getElementById('connection-status');
                let summaryPanel = document.getElementById('order-summary-panel');
                const summaryToggle = document.getElementById('order-summary-toggle');
                const summaryTriggers = Array.from(document.querySelectorAll('[data-order-summary-trigger]'));
                const compactSummaryFooter = document.querySelector('[data-order-summary-bottom]');
                let summaryClose = document.getElementById('order-summary-close');
                const flashToast = document.getElementById('flash-toast');
                const quickNoteButtons = Array.from(document.querySelectorAll('[data-quick-note]'));
                const quickNoteClear = document.querySelector('[data-quick-note-clear]');
                const favoritePanel = document.getElementById('favorite-products-panel');
                const favoriteList = document.getElementById('favorite-products-list');
                const recentPanel = document.getElementById('recent-products-panel');
                const recentList = document.getElementById('recent-products-list');
                const confirmModal = document.getElementById('pretty-confirm-modal');
                const confirmTitle = document.getElementById('pretty-confirm-title');
                const confirmMessage = document.getElementById('pretty-confirm-message');
                const confirmCancel = document.getElementById('pretty-confirm-cancel');
                const confirmAction = document.getElementById('pretty-confirm-action');
                const confirmForms = Array.from(document.querySelectorAll('form[data-confirm-modal]'));
                const noteEditorModal = document.getElementById('note-editor-modal');
                const noteEditorForm = document.getElementById('note-editor-form');
                const noteEditorTitle = document.getElementById('note-editor-title');
                const noteEditorTextarea = document.getElementById('note-editor-textarea');
                const noteEditorClose = document.getElementById('note-editor-close');
                const noteEditorCancel = document.getElementById('note-editor-cancel');
                const reviewNotesModeButton = document.getElementById('order-review-notes-mode');
                const reviewDeleteModeButton = document.getElementById('order-review-delete-mode');
                const reviewModeBanner = document.getElementById('order-review-mode-banner');
                const reviewNotesActions = document.querySelector('[data-review-notes-actions]');
                const reviewDeleteActions = document.querySelector('[data-review-delete-actions]');
                const reviewSaveNotesButton = document.querySelector('[data-review-save-notes]');
                const reviewCancelModeButtons = Array.from(document.querySelectorAll('[data-review-cancel-mode]'));
                const directSendOrderForm = document.querySelector('form[data-direct-send-order]');
                const directSendOrderButton = directSendOrderForm?.querySelector('[data-direct-send-button]');
                const headerMesasButton = document.getElementById('header-mesas-button');
                const headerLogoutForm = document.getElementById('header-logout-form');
                const headerLogoutButton = document.getElementById('header-logout-button');
                const headerConfirmModal = document.getElementById('header-confirm-modal');
                const headerConfirmTitle = document.getElementById('header-confirm-title');
                const headerConfirmMessage = document.getElementById('header-confirm-message');
                const headerConfirmCancel = document.getElementById('header-confirm-cancel');
                const headerConfirmAccept = document.getElementById('header-confirm-accept');
                const serviceTimeToggle = document.getElementById('service-time-toggle');
                const serviceTimeMenu = document.getElementById('service-time-menu');
                let headerConfirmCallback = null;
                const modifierModal = document.getElementById('modifier-modal');
                const modifierModalForm = document.getElementById('modifier-modal-form');
                const modifierModalTitle = document.getElementById('modifier-modal-title');
                const modifierModalPrice = document.getElementById('modifier-modal-price');
                const modifierModalOptions = document.getElementById('modifier-modal-options');
                const modifierModalQuantity = document.getElementById('modifier-modal-quantity');
                const modifierModalNote = document.getElementById('modifier-modal-note');
                const modifierModalError = document.getElementById('modifier-modal-error');
                const modifierModalClose = document.getElementById('modifier-modal-close');
                const modifierModalCancel = document.getElementById('modifier-modal-cancel');
                const modifierModalPrev = document.getElementById('modifier-modal-prev');
                const modifierModalSubmit = document.getElementById('modifier-modal-submit');
                const modifierModalActions = document.getElementById('modifier-modal-actions');
                const modifierApplyAll = document.getElementById('modifier-apply-all');
                const modifierQtyButtons = Array.from(document.querySelectorAll('[data-modal-qty]'));
                const stateKey = 'restaurante_demo.mesa.{{ $orden->id }}.catalog';
                const orderingLocked = @json($orderingLocked);
                const favoritesKey = 'restaurante_demo.productos.favoritos';
                const recentKey = 'restaurante_demo.productos.recientes';
                let activeFilter = 'todo';
                let catalogPage = 1;
                const catalogPageSize = 20;
                let selectedQuickNote = '';
                let searchDebounceTimer = null;
                let searchModeActive = false;
                let previousCatalogScroll = 0;
                let orderReviewCatalogScroll = 0;
                let summaryLockActive = false;
                let modifierLockActive = false;
                let noteLockActive = false;
                let reviewMode = 'normal';
                let activeReviewItemId = null;
                let modifierOpenedOverSummary = false;
                let noteEditorSummaryScroll = 0;
                let activeModifierForm = null;
                let activeNoteTrigger = null;
                let activeModifierData = [];
                let activeModifierBasePrice = 0;
                let activeModifierUnitIndex = 0;
                let activeModifierUnitSelections = [];
                let activeModifierUnitNotes = [];
                let modifierAutoAdvanceTimer = null;
                let activeConfirmForm = null;
                let realtimeBound = false;
                let realtimeRefreshBusy = false;
                let realtimePollTimer = null;
                const realtimeFallbackMs = @json((int) config('restaurant_realtime.fallback_poll_ms', 12000));
                const realtimeSafetyMs = @json((int) config('restaurant_realtime.safety_poll_ms', 60000));

                function readSavedState() {
                    try {
                        return JSON.parse(sessionStorage.getItem(stateKey) || '{}');
                    } catch (error) {
                        return {};
                    }
                }

                function saveCatalogState() {
                    try {
                        sessionStorage.setItem(stateKey, JSON.stringify({
                            filter: activeFilter,
                            page: catalogPage,
                            scrollTop: productCatalog?.scrollTop || 0,
                        }));
                    } catch (error) {
                        return;
                    }
                }

                function isSummaryOpen() {
                    return Boolean(summaryPanel && ! summaryPanel.classList.contains('hidden'));
                }

                function lockBackgroundScroll(reason) {
                    if (reason === 'summary' && summaryLockActive) {
                        return;
                    }

                    if (reason === 'modifier' && modifierLockActive) {
                        return;
                    }

                    if (reason === 'note' && noteLockActive) {
                        return;
                    }

                    const body = document.body;
                    const currentCount = Number(body.dataset.waiterScrollLockCount || 0);

                    if (currentCount === 0) {
                        orderReviewCatalogScroll = productCatalog?.scrollTop || 0;
                        body.dataset.waiterScrollLockCatalogTop = String(orderReviewCatalogScroll);
                    }

                    body.dataset.waiterScrollLockCount = String(currentCount + 1);
                    body.classList.add('waiter-order-review-open');

                    if (reason === 'summary') {
                        summaryLockActive = true;
                    }

                    if (reason === 'modifier') {
                        modifierLockActive = true;
                        body.classList.add('waiter-modifier-open');
                    }

                    if (reason === 'note') {
                        noteLockActive = true;
                        body.classList.add('waiter-note-editor-open');
                    }
                }

                function unlockBackgroundScroll(reason) {
                    const body = document.body;

                    if (reason === 'summary') {
                        if (! summaryLockActive) {
                            return;
                        }
                        summaryLockActive = false;
                    }

                    if (reason === 'modifier') {
                        if (! modifierLockActive) {
                            return;
                        }
                        modifierLockActive = false;
                        body.classList.remove('waiter-modifier-open');
                    }

                    if (reason === 'note') {
                        if (! noteLockActive) {
                            return;
                        }
                        noteLockActive = false;
                        body.classList.remove('waiter-note-editor-open');
                    }

                    const nextCount = Math.max(0, Number(body.dataset.waiterScrollLockCount || 0) - 1);
                    body.dataset.waiterScrollLockCount = String(nextCount);

                    if (nextCount > 0) {
                        return;
                    }

                    const restoreTop = Number(body.dataset.waiterScrollLockCatalogTop || orderReviewCatalogScroll || 0);
                    delete body.dataset.waiterScrollLockCount;
                    delete body.dataset.waiterScrollLockCatalogTop;
                    body.classList.remove('waiter-order-review-open', 'waiter-modifier-open', 'waiter-note-editor-open');

                    requestAnimationFrame(function () {
                        if (productCatalog && Number.isFinite(restoreTop)) {
                            productCatalog.scrollTop = restoreTop;
                        }
                    });
                }

                function containOverlayScroll(event) {
                    if (! isSummaryOpen()) {
                        return;
                    }

                    if (event.target.closest('[data-order-review-scroll]')) {
                        return;
                    }

                    event.preventDefault();
                }

                function bindSummaryPanelScrollGuards() {
                    if (! summaryPanel || summaryPanel.dataset.scrollGuardBound === '1') {
                        return;
                    }

                    summaryPanel.dataset.scrollGuardBound = '1';
                    summaryPanel.addEventListener('wheel', containOverlayScroll, { passive: false });
                    summaryPanel.addEventListener('touchmove', containOverlayScroll, { passive: false });
                }

                function openConfirmModal(form) {
                    activeConfirmForm = form;

                    if (confirmTitle) {
                        confirmTitle.textContent = form.dataset.confirmTitle || 'Confirmar accion';
                    }

                    if (confirmMessage) {
                        confirmMessage.textContent = form.dataset.confirmMessage || 'Revisa la informacion antes de continuar.';
                    }

                    if (confirmAction) {
                        confirmAction.textContent = form.dataset.confirmAction || 'Confirmar';
                    }

                    confirmModal?.classList.remove('hidden');
                }

                function closeConfirmModal() {
                    activeConfirmForm = null;
                    confirmModal?.classList.add('hidden');
                }

                function openNoteEditor(trigger) {
                    if (! trigger || ! noteEditorModal || ! noteEditorForm || ! noteEditorTextarea) {
                        return;
                    }

                    activeNoteTrigger = trigger;
                    noteEditorSummaryScroll = summaryPanel?.querySelector('[data-order-review-scroll]')?.scrollTop || 0;
                    noteEditorForm.action = trigger.dataset.noteAction || '';

                    if (noteEditorTitle) {
                        noteEditorTitle.textContent = 'Nota · ' + (trigger.dataset.noteProduct || 'Producto');
                    }

                    noteEditorTextarea.value = trigger.dataset.noteValue || '';
                    noteEditorModal.classList.remove('hidden');
                    lockBackgroundScroll('note');

                    window.setTimeout(function () {
                        noteEditorTextarea.focus({ preventScroll: true });
                        noteEditorTextarea.setSelectionRange(noteEditorTextarea.value.length, noteEditorTextarea.value.length);
                    }, 80);
                }

                function closeNoteEditor() {
                    if (! noteEditorModal || noteEditorModal.classList.contains('hidden')) {
                        return;
                    }

                    noteEditorModal.classList.add('hidden');
                    activeNoteTrigger = null;
                    unlockBackgroundScroll('note');

                    requestAnimationFrame(function () {
                        const reviewScroll = summaryPanel?.querySelector('[data-order-review-scroll]');
                        if (reviewScroll) {
                            reviewScroll.scrollTop = noteEditorSummaryScroll;
                        }
                    });
                }

                function reviewItems() {
                    return Array.from(summaryPanel?.querySelectorAll('[data-review-item]') || []);
                }

                function reviewItemById(detailId) {
                    return reviewItems().find(function (item) {
                        return String(item.dataset.detailId || '') === String(detailId || '');
                    }) || null;
                }

                function resetReviewItems() {
                    reviewItems().forEach(function (item) {
                        item.dataset.reviewSelected = '0';
                        const noteForm = item.querySelector('[data-review-note-form]');
                        const textarea = noteForm?.querySelector('textarea[name="observaciones"]');
                        noteForm?.classList.add('hidden');

                        if (textarea) {
                            textarea.value = textarea.defaultValue;
                        }
                    });
                }

                function setReviewMode(mode, preferredItem) {
                    reviewMode = mode;
                    activeReviewItemId = null;

                    const notesMode = mode === 'notes';
                    const deleteMode = mode === 'delete';
                    const banner = summaryPanel?.querySelector('[data-review-mode-banner]');
                    const notesActions = summaryPanel?.querySelector('[data-review-notes-actions]');
                    const deleteActions = summaryPanel?.querySelector('[data-review-delete-actions]');

                    if (summaryPanel) {
                        summaryPanel.dataset.reviewMode = mode;
                    }

                    resetReviewItems();
                    notesActions?.classList.toggle('hidden', ! notesMode);
                    deleteActions?.classList.toggle('hidden', ! deleteMode);

                    if (banner) {
                        banner.className = 'mb-2 hidden shrink-0 rounded-lg border px-3 py-2 text-xs font-black';

                        if (notesMode) {
                            banner.textContent = 'Comentarios: toca un producto. Solo ese producto abrirá su nota.';
                            banner.classList.remove('hidden');
                            banner.classList.add('border-[#cbd9ea]', 'bg-[#eef6ff]', 'text-[#174a92]');
                        } else if (deleteMode) {
                            banner.textContent = 'Eliminar: toca únicamente el producto que deseas quitar.';
                            banner.classList.remove('hidden');
                            banner.classList.add('border-rose-200', 'bg-rose-50', 'text-rose-700');
                        }
                    }

                    if (preferredItem && (notesMode || deleteMode)) {
                        activateReviewItem(preferredItem, mode);
                    }
                }

                function activateReviewItem(item, mode) {
                    if (! item) {
                        return;
                    }

                    const targetMode = mode || reviewMode;

                    if (targetMode === 'notes') {
                        resetReviewItems();
                        reviewMode = 'notes';
                        if (summaryPanel) summaryPanel.dataset.reviewMode = 'notes';
                        activeReviewItemId = String(item.dataset.detailId || '');
                        item.dataset.reviewSelected = '1';

                        const form = item.querySelector('[data-review-note-form]');
                        const textarea = form?.querySelector('textarea[name="observaciones"]');
                        form?.classList.remove('hidden');

                        if (textarea) {
                            textarea.value = textarea.defaultValue;
                            requestAnimationFrame(function () {
                                textarea.focus({ preventScroll: true });
                                const end = textarea.value.length;
                                textarea.setSelectionRange(end, end);
                                item.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                            });
                        }

                        return;
                    }

                    if (targetMode === 'delete') {
                        reviewMode = 'delete';
                        if (summaryPanel) summaryPanel.dataset.reviewMode = 'delete';
                        resetReviewItems();
                        activeReviewItemId = String(item.dataset.detailId || '');
                        item.dataset.reviewSelected = '1';
                        confirmDeleteReviewItem(item);
                    }
                }

                async function submitReviewNotes() {
                    const item = reviewItemById(activeReviewItemId);
                    const form = item?.querySelector('[data-review-note-form]');
                    const textarea = form?.querySelector('textarea[name="observaciones"]');

                    if (! item || ! form || ! textarea) {
                        toast('Toca primero el producto al que quieres agregar un comentario.', 'error');
                        return;
                    }

                    const original = (textarea.defaultValue || '').trim();
                    const next = (textarea.value || '').trim();

                    if (original === next) {
                        setReviewMode('normal');
                        return;
                    }

                    const saved = await submitOrderForm(form, {
                        openSummary: true,
                        preserveSummaryScroll: true,
                        successMessage: next ? 'Nota guardada.' : 'Nota eliminada.',
                    });

                    if (saved) {
                        setReviewMode('normal');
                    }
                }

                function confirmDeleteReviewItem(item) {
                    const form = item?.querySelector('[data-review-delete-form]');
                    if (! form) {
                        return;
                    }

                    const name = item.dataset.detailTitle || 'Producto';

                    openHeaderConfirmation(
                        'Eliminar producto',
                        '¿Seguro que deseas eliminar ' + name + ' del pedido?',
                        'Eliminar',
                        async function () {
                            const deleted = await submitOrderForm(form, {
                                openSummary: true,
                                preserveSummaryScroll: true,
                                successMessage: name + ' eliminado.',
                            });

                            if (deleted) {
                                setReviewMode('normal');
                            }
                        }
                    );
                }

                function setConnectionState(state) {
                    if (! connectionStatus) {
                        return;
                    }

                    const label = connectionStatus.querySelector('[data-connection-label]');
                    connectionStatus.classList.remove('bg-[#edf7f1]', 'text-[#176b4b]', 'bg-amber-100', 'text-amber-700', 'bg-red-100', 'text-red-700');

                    if (state === 'syncing') {
                        if (label) label.textContent = 'Sincronizando';
                        connectionStatus.classList.add('bg-amber-100', 'text-amber-700');
                        return;
                    }

                    if (state === 'offline') {
                        if (label) label.textContent = 'Sin conexión';
                        connectionStatus.classList.add('bg-red-100', 'text-red-700');
                        return;
                    }

                    if (label) label.textContent = 'Conectado';
                    connectionStatus.classList.add('bg-[#edf7f1]', 'text-[#176b4b]');
                }

                function toast(message, type) {
                    const text = String(message || '').trim();

                    if (text === '') {
                        return;
                    }

                    document.querySelectorAll('[data-live-toast]').forEach(function (item) {
                        item.remove();
                    });

                    const box = document.createElement('div');
                    const isError = type === 'error';
                    box.dataset.liveToast = 'true';
                    box.className = 'fixed right-3 top-3 z-[120] max-w-sm translate-y-[-8px] rounded-xl border px-4 py-3 text-sm font-black opacity-0 shadow-[0_18px_40px_rgba(15,23,42,0.22)] transition duration-200 ' + (isError
                        ? 'border-red-200 bg-red-50 text-red-800'
                        : 'border-emerald-200 bg-emerald-50 text-emerald-800');
                    box.textContent = text;
                    document.body.appendChild(box);

                    requestAnimationFrame(function () {
                        box.classList.remove('translate-y-[-8px]', 'opacity-0');
                    });

                    setTimeout(function () {
                        box.classList.add('translate-y-[-8px]', 'opacity-0');
                    }, 1050);

                    setTimeout(function () {
                        box.remove();
                    }, 1350);
                }

                function flashProductSelection(form) {
                    form.classList.add('ring-4', 'ring-emerald-300');

                    const mark = document.createElement('div');
                    mark.className = 'pointer-events-none absolute inset-0 grid place-items-center bg-emerald-500/10 text-5xl font-black text-emerald-600';
                    mark.textContent = '\u2713';
                    form.appendChild(mark);

                    if (navigator.vibrate) {
                        navigator.vibrate(25);
                    }

                    setTimeout(function () {
                        form.classList.remove('ring-4', 'ring-emerald-300');
                        mark.remove();
                    }, 360);
                }

                function flashMessageFromDocument(doc, fallback, type) {
                    const message = (doc.getElementById('flash-toast')?.textContent || '').trim();

                    return message || fallback || (type === 'error' ? 'Ocurrio un problema al procesar la accion.' : 'Accion realizada.');
                }

                function updateReviewButtonsFromDocument(doc) {
                    [
                        ['[data-order-summary-primary]', '[data-order-summary-primary]'],
                        ['[data-order-summary-bottom]', '[data-order-summary-bottom]'],
                    ].forEach(function (pair) {
                        const next = doc.querySelector(pair[0]);
                        const current = document.querySelector(pair[1]);

                        if (next && current) {
                            current.innerHTML = next.innerHTML;
                        }
                    });
                }

                function realtimeConnected() {
                    return Boolean(window.restaurantRealtimeConnected?.());
                }

                async function refreshOrderStateFromServer() {
                    if (realtimeRefreshBusy || document.hidden) {
                        return;
                    }

                    realtimeRefreshBusy = true;
                    try {
                        const response = await fetch(window.location.href, {
                            cache: 'no-store',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'text/html',
                            },
                            credentials: 'same-origin',
                        });

                        if (!response.ok) {
                            return;
                        }

                        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                        const nextSummary = doc.getElementById('order-summary-panel');

                        if (nextSummary && summaryPanel) {
                            const shouldStayOpen = !summaryPanel.classList.contains('hidden');
                            summaryPanel.replaceWith(nextSummary);
                            summaryPanel = document.getElementById('order-summary-panel');
                            summaryClose = document.getElementById('order-summary-close');
                            bindSummaryPanelScrollGuards();
                            if (shouldStayOpen) {
                                openSummary();
                            }
                        }

                        updateReviewButtonsFromDocument(doc);
                    } catch (_) {
                        // La toma de orden sigue operando aunque la actualización de estado falle.
                    } finally {
                        realtimeRefreshBusy = false;
                    }
                }

                function bindOrderRealtime() {
                    if (realtimeBound || !window.Echo) {
                        return false;
                    }

                    try {
                        const listen = window.restaurantRealtimeListen || function (channel, event, scope, handler) {
                            window.Echo.channel(channel).listen(event, handler);
                        };

                        listen(
                            'restaurant.order.{{ (int) $orden->id }}',
                            '.restaurant.updated',
                            'waiter-order-{{ (int) $orden->id }}',
                            function () {
                                refreshOrderStateFromServer();
                            }
                        );

                        realtimeBound = true;
                        return true;
                    } catch (_) {
                        return false;
                    }
                }

                function scheduleOrderFallback() {
                    if (realtimePollTimer) {
                        clearTimeout(realtimePollTimer);
                    }

                    const delay = realtimeConnected() ? realtimeSafetyMs : realtimeFallbackMs;
                    realtimePollTimer = setTimeout(async function () {
                        if (!document.hidden) {
                            await refreshOrderStateFromServer();
                        }
                        scheduleOrderFallback();
                    }, delay);
                }

                window.addEventListener('restaurant:realtime-state', function (event) {
                    bindOrderRealtime();
                    if (event.detail?.connected) {
                        refreshOrderStateFromServer();
                    }
                    scheduleOrderFallback();
                });

                async function submitOrderForm(form, options) {
                    const settings = Object.assign({ openSummary: false, successMessage: 'Actualizado.' }, options || {});

                    if (! form || form.dataset.loading === '1') {
                        return;
                    }

                    form.dataset.loading = '1';
                    saveCatalogState();
                    setConnectionState('syncing');

                    const submitter = form.querySelector('button[type="submit"]');
                    const previousDisabled = submitter?.disabled;

                    if (submitter) {
                        submitter.disabled = true;
                    }

                    try {
                        const previousReviewScroll = settings.preserveSummaryScroll
                            ? (summaryPanel?.querySelector('[data-order-review-scroll]')?.scrollTop || 0)
                            : 0;
                        const response = await fetch(form.action, {
                            method: (form.method || 'POST').toUpperCase(),
                            body: new FormData(form),
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'text/html',
                            },
                            credentials: 'same-origin',
                        });
                        const html = await response.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const nextSummary = doc.getElementById('order-summary-panel');

                        if (nextSummary && summaryPanel) {
                            const shouldStayOpen = settings.openSummary || ! summaryPanel.classList.contains('hidden');
                            summaryPanel.replaceWith(nextSummary);
                            summaryPanel = document.getElementById('order-summary-panel');
                            summaryClose = document.getElementById('order-summary-close');
                            bindSummaryPanelScrollGuards();

                            if (shouldStayOpen) {
                                openSummary();
                            }

                            if (settings.preserveSummaryScroll) {
                                requestAnimationFrame(function () {
                                    const reviewScroll = summaryPanel?.querySelector('[data-order-review-scroll]');
                                    if (reviewScroll) {
                                        reviewScroll.scrollTop = previousReviewScroll;
                                    }
                                });
                            }
                        }

                        updateReviewButtonsFromDocument(doc);
                        applyFilters();
                        toast(flashMessageFromDocument(doc, settings.successMessage, response.ok ? 'success' : 'error'), response.ok ? 'success' : 'error');

                        return response.ok;
                    } catch (error) {
                        setConnectionState(navigator.onLine ? 'online' : 'offline');
                        toast('Ocurrio un problema al procesar la accion. Revisa los datos e intenta de nuevo.', 'error');

                        return false;
                    } finally {
                        if (navigator.onLine) {
                            setConnectionState('online');
                        }

                        form.dataset.loading = '0';

                        if (submitter) {
                            submitter.disabled = Boolean(previousDisabled);
                        }
                    }
                }

                function storageArray(key) {
                    try {
                        const value = JSON.parse(localStorage.getItem(key) || '[]');

                        return Array.isArray(value) ? value.map(String) : [];
                    } catch (error) {
                        return [];
                    }
                }

                function setStorageArray(key, values) {
                    localStorage.setItem(key, JSON.stringify(Array.from(new Set(values.map(String))).slice(0, 12)));
                }

                function productFormById(id) {
                    return productForms.find(function (form) {
                        return String(form.dataset.productId) === String(id);
                    });
                }

                function rememberRecent(id) {
                    if (! id) {
                        return;
                    }

                    const current = storageArray(recentKey).filter(function (item) {
                        return item !== String(id);
                    });
                    current.unshift(String(id));
                    setStorageArray(recentKey, current.slice(0, 8));
                    renderRecentProducts();
                }

                function submitProductById(id) {
                    const form = productFormById(id);

                    if (form) {
                        form.requestSubmit();
                    }
                }

                function renderFavoriteProducts() {
                    if (! favoritePanel || ! favoriteList) {
                        return;
                    }

                    const favorites = storageArray(favoritesKey);
                    favoriteList.innerHTML = '';

                    favorites.forEach(function (id) {
                        const form = productFormById(id);

                        if (! form) {
                            return;
                        }

                        const button = document.createElement('button');
                        button.type = 'button';
                        button.dataset.favoriteProduct = id;
                        button.className = 'shrink-0 rounded-xl bg-[#edf4fb] px-3 py-2 text-left text-xs font-black text-[#14233e] active:scale-95';
                        button.textContent = form.dataset.productTitle || 'Producto';
                        favoriteList.appendChild(button);
                    });

                    favoritePanel.classList.toggle('hidden', favoriteList.children.length === 0);

                    document.querySelectorAll('[data-favorite-toggle]').forEach(function (button) {
                        button.classList.toggle('bg-amber-100', favorites.includes(String(button.dataset.favoriteToggle)));
                        button.classList.toggle('text-amber-700', favorites.includes(String(button.dataset.favoriteToggle)));
                    });
                }

                function renderRecentProducts() {
                    if (! recentPanel || ! recentList) {
                        return;
                    }

                    let recent = storageArray(recentKey);

                    if (recent.length === 0) {
                        recent = Array.from(recentList.querySelectorAll('[data-add-recent-product]')).map(function (button) {
                            return String(button.dataset.addRecentProduct || '');
                        }).filter(Boolean);
                    }

                    recentList.innerHTML = '';

                    recent.forEach(function (id) {
                        const form = productFormById(id);

                        if (! form) {
                            return;
                        }

                        const button = document.createElement('button');
                        button.type = 'button';
                        button.dataset.recentProduct = id;
                        button.className = 'shrink-0 rounded-xl bg-[#edf4fb] px-3 py-2 text-left text-xs font-black text-[#14233e] active:scale-95';
                        button.textContent = form.dataset.productTitle || 'Producto';
                        recentList.appendChild(button);
                    });

                    recentPanel.classList.toggle('hidden', recentList.children.length === 0);
                }

                function applyQuickNoteToForm(form) {
                    form.querySelectorAll('[data-quick-note-input]').forEach(function (input) {
                        input.remove();
                    });

                    if (selectedQuickNote !== '') {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'observaciones';
                        input.value = selectedQuickNote;
                        input.dataset.dynamicInput = 'true';
                        input.dataset.quickNoteInput = 'true';
                        form.appendChild(input);
                    }
                }

                function isVisible(card, term) {
                    const matchesText = term === '' || card.dataset.productName.includes(term);
                    const favorites = activeFilter === 'favoritos' ? storageArray(favoritesKey) : [];
                    const matchesFilter = activeFilter === 'todo'
                        || activeFilter === card.dataset.section
                        || (activeFilter === 'postres' && card.dataset.productName.includes('postre'))
                        || (activeFilter === 'favoritos' && favorites.includes(String(card.dataset.productId)))
                        || (activeFilter.startsWith('categoria:') && card.dataset.categoryId === activeFilter.split(':')[1]);

                    return matchesText && matchesFilter;
                }

                function setOptionState(option, active) {
                    option.classList.toggle('bg-[#082a55]', active);
                    option.classList.toggle('bg-white', ! active);
                    option.classList.toggle('border', ! active);
                    option.classList.toggle('border-[#d8e5f2]', ! active);
                    option.classList.toggle('text-white', active);
                    option.classList.toggle('text-[#14233e]', ! active);
                }

                function toggleSearchClearButton() {
                    if (! searchClearButton) {
                        return;
                    }

                    searchClearButton.classList.toggle('hidden', ! (searchInput && searchInput.value.trim().length));
                }

                function normalizeSearchText(value) {
                    return String(value || '')
                        .normalize('NFD')
                        .replace(/[\u0300-\u036f]/g, '')
                        .toLowerCase()
                        .trim();
                }

                function escapeHtml(value) {
                    const div = document.createElement('div');
                    div.textContent = value || '';

                    return div.innerHTML;
                }

                function searchableTextForForm(form) {
                    return normalizeSearchText([
                        form.dataset.productTitle,
                        form.dataset.productCategory,
                        form.dataset.productName,
                    ].join(' '));
                }

                function renderSearchResults() {
                    if (! searchResults) {
                        return;
                    }

                    const term = normalizeSearchText(searchInput?.value || '');
                    const hasTerm = term.length > 0;
                    const matches = hasTerm
                        ? productForms.filter(function (form) {
                            return searchableTextForForm(form).includes(term);
                        }).slice(0, 60)
                        : [];

                    searchResults.innerHTML = '';
                    searchIntro?.classList.toggle('hidden', hasTerm);
                    searchEmpty?.classList.toggle('hidden', ! hasTerm || matches.length > 0);

                    if (searchCount) {
                        searchCount.textContent = hasTerm
                            ? matches.length + ' resultado' + (matches.length === 1 ? '' : 's')
                            : 'Escribe para buscar';
                    }

                    matches.forEach(function (form) {
                        const row = document.createElement('button');
                        row.type = 'button';
                        row.dataset.searchProductId = form.dataset.productId || '';
                        row.className = 'grid w-full grid-cols-[1fr_auto] items-center gap-3 rounded-[16px] border border-[#dfe7f0] bg-white px-4 py-3 text-left shadow-[0_8px_18px_rgba(15,35,65,0.07)] active:scale-[0.99]';
                        row.innerHTML =
                            '<span class="min-w-0">' +
                                '<span class="block break-words text-base font-black leading-tight text-[#10264a]">' + escapeHtml(form.dataset.productTitle || 'Producto') + '</span>' +
                                '<span class="mt-1 block truncate text-xs font-black uppercase text-slate-400">' + escapeHtml(form.dataset.productCategory || 'Sin categoria') + '</span>' +
                            '</span>' +
                            '<span class="flex shrink-0 items-center gap-3">' +
                                '<span class="text-base font-black text-[#10264a]">' + money(form.dataset.productPrice || 0) + '</span>' +
                                '<span class="grid h-11 w-11 place-items-center rounded-2xl bg-[#087b55] text-2xl font-medium leading-none text-white shadow-[0_8px_18px_rgba(8,123,85,0.22)]">+</span>' +
                            '</span>';
                        searchResults.appendChild(row);
                    });
                }

                function enterSearchMode() {
                    searchModeActive = true;
                    previousCatalogScroll = productCatalog?.scrollTop || 0;
                    normalCatalogShell?.classList.add('hidden');
                    searchModePanel?.classList.remove('hidden');
                    searchModePanel?.classList.add('flex');
                    headerSearchButton?.setAttribute('aria-expanded', 'true');

                    if (searchInput) {
                        searchInput.value = '';
                    }

                    toggleSearchClearButton();
                    renderSearchResults();
                    window.setTimeout(function () {
                        searchInput?.focus();
                    }, 50);
                }

                function exitSearchMode() {
                    searchModeActive = false;
                    searchModePanel?.classList.add('hidden');
                    searchModePanel?.classList.remove('flex');
                    normalCatalogShell?.classList.remove('hidden');
                    headerSearchButton?.setAttribute('aria-expanded', 'false');

                    if (searchInput) {
                        searchInput.value = '';
                    }

                    toggleSearchClearButton();
                    renderSearchResults();
                    applyFilters();
                    requestAnimationFrame(function () {
                        if (productCatalog) {
                            productCatalog.scrollTop = previousCatalogScroll;
                        }
                    });
                }

                function updateCategoryTileVisibility() {
                    categoryTiles.forEach(function (tile) {
                        const allowed = activeFilter === 'todo'
                            || ((activeFilter === 'comida' || activeFilter === 'bebida') && String(tile.dataset.categorySections || '').split(' ').includes(activeFilter));

                        tile.classList.toggle('hidden', ! allowed);
                    });
                }

                function activateFilter(filter, label) {
                    activeFilter = filter || 'todo';
                    catalogPage = 1;

                    if (filterLabel && label) {
                        filterLabel.textContent = label;
                    }

                    filterOptions.forEach(function (current) {
                        setOptionState(current, current.dataset.menuFilter === activeFilter);
                    });

                    saveCatalogState();
                    applyFilters();
                }

                function applyFilters() {
                    const rawTerm = searchModeActive ? '' : normalizeSearchText(searchInput?.value || '');
                    const term = rawTerm.length >= 2 ? rawTerm : '';
                    const showCategoryOverview = term === '' && ['todo', 'comida', 'bebida'].includes(activeFilter);
                    const matchingCards = [];

                    productCards.forEach(function (card) {
                        const visible = ! showCategoryOverview && isVisible(card, term);

                        if (visible) {
                            matchingCards.push(card);
                        }
                    });

                    const totalPages = Math.max(1, Math.ceil(matchingCards.length / catalogPageSize));
                    catalogPage = Math.min(Math.max(1, catalogPage), totalPages);
                    const start = (catalogPage - 1) * catalogPageSize;
                    const end = start + catalogPageSize;

                    productCards.forEach(function (card) {
                        const visible = matchingCards.includes(card) && matchingCards.indexOf(card) >= start && matchingCards.indexOf(card) < end;
                        card.classList.toggle('hidden', ! visible);
                    });

                    categoryBlocks.forEach(function (block) {
                        block.classList.toggle('hidden', block.querySelector('[data-product-card]:not(.hidden)') === null);
                    });

                    sectionBlocks.forEach(function (block) {
                        block.classList.toggle('hidden', block.querySelector('[data-product-card]:not(.hidden)') === null);
                    });

                    categoryOverview?.classList.toggle('hidden', ! showCategoryOverview);
                    if (showCategoryOverview) {
                        updateCategoryTileVisibility();
                    }
                    const focusedCategory = activeFilter.startsWith('categoria:');
                    sectionHeadings.forEach(function (heading) { heading.classList.toggle('hidden', focusedCategory); });
                    categoryTitles.forEach(function (title) { title.classList.toggle('hidden', focusedCategory); });
                    categoryBackBar?.classList.toggle('hidden', showCategoryOverview);
                    categoryBackBar?.classList.toggle('flex', ! showCategoryOverview);
                    if (activeCategoryName) {
                        activeCategoryName.textContent = filterLabel?.textContent || 'Productos';
                    }
                    emptyState?.classList.toggle('hidden', showCategoryOverview || matchingCards.length > 0);
                    productPagination?.classList.toggle('hidden', showCategoryOverview || matchingCards.length <= catalogPageSize);

                    if (productPaginationInfo) {
                        productPaginationInfo.textContent = matchingCards.length === 0
                            ? 'Sin productos'
                            : 'Mostrando ' + (start + 1) + '-' + Math.min(end, matchingCards.length) + ' de ' + matchingCards.length;
                    }

                    if (productPaginationPage) {
                        productPaginationPage.textContent = catalogPage + ' / ' + totalPages;
                    }

                    if (productPaginationPrev) {
                        productPaginationPrev.disabled = catalogPage <= 1;
                    }

                    if (productPaginationNext) {
                        productPaginationNext.disabled = catalogPage >= totalPages;
                    }
                }

                function money(value) {
                    return new Intl.NumberFormat('es-MX', {
                        style: 'currency',
                        currency: 'MXN',
                    }).format(Number(value || 0));
                }

                const modifierCatalogCache = new Map();
                const modifierCatalogRequests = new Map();

                function parseProductModifiers(form) {
                    try {
                        const modifiers = JSON.parse(form.dataset.productModifiers || '[]');

                        return Array.isArray(modifiers) ? modifiers : [];
                    } catch (error) {
                        return [];
                    }
                }

                async function resolveProductModifiers(form) {
                    const current = parseProductModifiers(form);

                    if (form.dataset.productModifiersLoaded === '1') {
                        return current;
                    }

                    if (form.dataset.productHasModifiers !== '1') {
                        form.dataset.productModifiersLoaded = '1';
                        return [];
                    }

                    const productId = String(form.dataset.productId || '');
                    const cached = modifierCatalogCache.get(productId);

                    if (cached) {
                        form.dataset.productModifiers = JSON.stringify(cached);
                        form.dataset.productModifiersLoaded = '1';
                        return cached;
                    }

                    const url = form.dataset.productModifiersUrl || '';

                    if (! url) {
                        throw new Error('No se encontro la ruta de opciones del producto.');
                    }

                    const existingRequest = modifierCatalogRequests.get(productId);

                    if (existingRequest) {
                        const modifiers = await existingRequest;
                        form.dataset.productModifiers = JSON.stringify(modifiers);
                        form.dataset.productModifiersLoaded = '1';
                        return modifiers;
                    }

                    form.dataset.productModifiersLoading = '1';
                    const requestPromise = fetch(url, {
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    }).then(async function (response) {
                        if (! response.ok) {
                            throw new Error('No se pudieron cargar las opciones del producto.');
                        }

                        const payload = await response.json();
                        return Array.isArray(payload?.modificadores) ? payload.modificadores : [];
                    });

                    modifierCatalogRequests.set(productId, requestPromise);

                    try {
                        const modifiers = await requestPromise;
                        modifierCatalogCache.set(productId, modifiers);
                        form.dataset.productModifiers = JSON.stringify(modifiers);
                        form.dataset.productModifiersLoaded = '1';

                        return modifiers;
                    } finally {
                        modifierCatalogRequests.delete(productId);
                        delete form.dataset.productModifiersLoading;
                    }
                }

                function modalQuantity() {
                    const quantity = Math.max(1, Math.min(99, Math.floor(Number(modifierModalQuantity?.value || 1)) || 1));

                    if (modifierModalQuantity && modifierModalQuantity.value !== String(quantity)) {
                        modifierModalQuantity.value = String(quantity);
                    }

                    return quantity;
                }

                function optionDelta(optionId) {
                    for (const modifier of activeModifierData) {
                        for (const option of modifier.opciones || []) {
                            if (String(option.id) === String(optionId)) {
                                return Number(option.precio_delta || 0);
                            }
                        }
                    }

                    return 0;
                }

                function resetModifierUnitSelections(quantity) {
                    activeModifierUnitIndex = 0;
                    activeModifierUnitSelections = Array.from({ length: quantity }, function () {
                        return {};
                    });
                    activeModifierUnitNotes = Array.from({ length: quantity }, function (_, index) {
                        return index === 0 ? selectedQuickNote : '';
                    });
                }

                function saveCurrentUnitSelection() {
                    if (! activeModifierUnitSelections[activeModifierUnitIndex]) {
                        activeModifierUnitSelections[activeModifierUnitIndex] = {};
                    }

                    activeModifierUnitNotes[activeModifierUnitIndex] = (modifierModalNote?.value || '').trim();

                    activeModifierData.forEach(function (modifier) {
                        const selected = Array.from(modifierModalOptions?.querySelectorAll('input[name="modal_current_modifier_' + modifier.id + '"]:checked') || [])
                            .map(function (input) {
                                return input.value;
                            });

                        activeModifierUnitSelections[activeModifierUnitIndex][modifier.id] = selected;
                    });
                }

                function selectedModifierDelta() {
                    saveCurrentUnitSelection();

                    return activeModifierUnitSelections.reduce(function (total, unitSelections) {
                        Object.values(unitSelections || {}).forEach(function (optionIds) {
                            (Array.isArray(optionIds) ? optionIds : []).forEach(function (optionId) {
                                total += optionDelta(optionId);
                            });
                        });

                        return total;
                    }, 0);
                }

                function updateModifierModalPrice() {
                    const quantity = modalQuantity();
                    const total = (activeModifierBasePrice * quantity) + selectedModifierDelta();

                    if (modifierModalPrice) {
                        modifierModalPrice.textContent = quantity + ' unidad' + (quantity === 1 ? '' : 'es') + ' · Base ' + money(activeModifierBasePrice) + ' c/u · Total ' + money(total);
                    }

                    updateModifierSubmitLabel();
                }

                function updateModifierSubmitLabel() {
                    if (! modifierModalSubmit) {
                        return;
                    }

                    const quantity = modalQuantity();
                    const isLastUnit = activeModifierUnitIndex >= quantity - 1;
                    const canContinue = currentModifierUnitIsValid(false);
                    const total = (activeModifierBasePrice * quantity) + selectedModifierDelta();
                    modifierModalSubmit.textContent = isLastUnit ? 'Agregar ' + money(total) : 'Siguiente';
                    modifierModalSubmit.disabled = ! canContinue;
                    modifierModalSubmit.classList.toggle('opacity-50', ! canContinue);
                    modifierModalSubmit.classList.toggle('cursor-not-allowed', ! canContinue);
                    modifierModalSubmit.classList.remove('hidden');
                    const showPrev = activeModifierUnitIndex > 0;
                    modifierModalPrev?.classList.toggle('hidden', ! showPrev);
                    modifierModalActions?.classList.toggle('has-prev', showPrev);
                    modifierApplyAll?.classList.toggle('hidden', quantity <= 1);
                }

                function showModifierError(message) {
                    if (! modifierModalError) {
                        return;
                    }

                    modifierModalError.textContent = message;
                    modifierModalError.classList.remove('hidden');
                }

                function clearModifierError() {
                    if (! modifierModalError) {
                        return;
                    }

                    modifierModalError.textContent = '';
                    modifierModalError.classList.add('hidden');
                }

                const escapeModifierText = (value) => String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');

                function paintModifierOptionCards() {
                    modifierModalOptions?.querySelectorAll('[data-modifier-option-card]').forEach(function (card) {
                        const input = card.querySelector('input');
                        const mark = card.querySelector('[data-option-mark]');
                        const checked = Boolean(input?.checked);

                        card.dataset.selected = checked ? '1' : '0';
                        if (mark) {
                            mark.dataset.selected = checked ? '1' : '0';
                        }

                        // V3: el estado visual se controla con data-selected para no depender
                        // de clases Tailwind dinamicas y mantener el azul de la referencia.
                    });
                }

                function copyCurrentModifierUnitToAll() {
                    const quantity = modalQuantity();

                    if (quantity <= 1) {
                        return;
                    }

                    saveCurrentUnitSelection();

                    const selection = JSON.parse(JSON.stringify(activeModifierUnitSelections[activeModifierUnitIndex] || {}));
                    const note = activeModifierUnitNotes[activeModifierUnitIndex] || '';

                    for (let index = 0; index < quantity; index += 1) {
                        activeModifierUnitSelections[index] = JSON.parse(JSON.stringify(selection));
                        activeModifierUnitNotes[index] = note;
                    }

                    clearModifierError();
                    renderModifierOptions(activeModifierData);
                    updateModifierModalPrice();
                }

                function parseCurrentSelections(form) {
                    try {
                        const selections = JSON.parse(form.dataset.currentSelections || '{}');

                        return selections && typeof selections === 'object' && ! Array.isArray(selections) ? selections : {};
                    } catch (error) {
                        return {};
                    }
                }

                function renderModifierOptions(modifiers) {
                    if (! modifierModalOptions) {
                        return;
                    }

                    modifierModalOptions.innerHTML = '';
                    const quantity = modalQuantity();
                    activeModifierUnitIndex = Math.min(activeModifierUnitIndex, quantity - 1);
                    const unitIndex = activeModifierUnitIndex;
                    const unitSelections = activeModifierUnitSelections[unitIndex] || {};
                    if (modifierModalNote) {
                        modifierModalNote.value = activeModifierUnitNotes[unitIndex] || '';
                        modifierModalNote.placeholder = 'Nota solo para unidad ' + (unitIndex + 1);
                    }
                    const unitSection = document.createElement('section');
                    unitSection.className = 'modifier-ref-unit-card';

                    const unitTitle = document.createElement('div');
                    unitTitle.className = 'modifier-ref-unit-title';
                    unitTitle.innerHTML = '<div class="modifier-ref-unit-heading"><span class="modifier-ref-step-badge">2</span><span>Unidad ' + (unitIndex + 1) + ' de ' + quantity + '</span></div><div class="modifier-ref-unit-state">' + (unitIndex < quantity - 1 ? 'Después: unidad ' + (unitIndex + 2) : 'Última unidad') + '</div>';
                    unitSection.appendChild(unitTitle);

                    modifiers.forEach(function (modifier) {
                        const section = document.createElement('section');
                        section.className = 'modifier-ref-group';

                        const title = document.createElement('div');
                        title.className = 'modifier-ref-group-title';
                        title.innerHTML = '<span>' + escapeModifierText(modifier.nombre) + '</span>' + (modifier.obligatorio ? '<span class="modifier-ref-required">Obligatorio</span>' : '<span class="modifier-ref-optional">Opcional</span>');
                        section.appendChild(title);

                        const options = document.createElement('div');
                        options.className = 'modifier-ref-options-grid';
                        const inputType = modifier.tipo === 'MULTIPLE' ? 'checkbox' : 'radio';
                        const inputName = 'modal_current_modifier_' + modifier.id;
                        const selectedValues = (unitSelections[modifier.id] || []).map(String);

                        (modifier.opciones || []).forEach(function (option) {
                            const label = document.createElement('label');
                            label.dataset.modifierOptionCard = 'true';
                            label.className = 'modifier-ref-option';

                            const left = document.createElement('span');
                            left.className = 'modifier-ref-option-left';

                            const input = document.createElement('input');
                            input.type = inputType;
                            input.name = inputName;
                            input.value = option.id;
                            input.dataset.unitIndex = unitIndex;
                            input.dataset.modifierId = modifier.id;
                            input.dataset.priceDelta = option.precio_delta || 0;
                            input.checked = selectedValues.includes(String(option.id));
                            input.className = 'sr-only';
                            input.addEventListener('change', function () {
                                if (input.checked && inputType === 'checkbox' && modifier.max) {
                                    const checked = Array.from(options.querySelectorAll('input:checked'));

                                    if (checked.length > Number(modifier.max)) {
                                        input.checked = false;
                                        showModifierError(modifier.nombre + ' permite maximo ' + modifier.max + ' opciones.');
                                        paintModifierOptionCards();
                                        updateModifierModalPrice();

                                        return;
                                    }
                                }

                                saveCurrentUnitSelection();
                                clearModifierError();
                                paintModifierOptionCards();
                                updateModifierModalPrice();
                                autoAdvanceModifierUnit();
                            });

                            const name = document.createElement('span');
                            name.className = 'modifier-ref-option-name';
                            name.textContent = option.nombre;

                            const mark = document.createElement('span');
                            mark.dataset.optionMark = 'true';
                            mark.className = 'modifier-ref-option-mark';
                            mark.textContent = inputType === 'checkbox' ? '✓' : '●';

                            left.appendChild(input);
                            left.appendChild(mark);
                            left.appendChild(name);

                            const delta = document.createElement('span');
                            delta.className = 'modifier-ref-option-delta';
                            delta.textContent = Number(option.precio_delta || 0) > 0 ? '+' + money(option.precio_delta) : '';

                            label.appendChild(left);
                            label.appendChild(delta);
                            options.appendChild(label);
                        });

                        section.appendChild(options);
                        unitSection.appendChild(section);
                    });

                    modifierModalOptions.appendChild(unitSection);
                    paintModifierOptionCards();
                    updateModifierSubmitLabel();
                }

                function openModifierModal(form, modifiers) {
                    activeModifierForm = form;
                    activeModifierData = modifiers;
                    activeModifierBasePrice = Number(form.dataset.productPrice || 0);

                    if (modifierModalTitle) {
                        modifierModalTitle.textContent = form.dataset.productTitle || 'Producto';
                    }

                    if (modifierModalQuantity) {
                        modifierModalQuantity.value = form.querySelector('input[name="cantidad"]')?.value || 1;
                    }

                    resetModifierUnitSelections(modalQuantity());

                    if (form.matches('[data-detail-edit-form]')) {
                        const currentSelections = parseCurrentSelections(form);
                        const currentNote = form.dataset.currentNote || '';
                        activeModifierUnitSelections = Array.from({ length: modalQuantity() }, function () {
                            return JSON.parse(JSON.stringify(currentSelections));
                        });
                        activeModifierUnitNotes = Array.from({ length: modalQuantity() }, function () {
                            return currentNote;
                        });
                    }

                    clearModifierError();
                    renderModifierOptions(modifiers);
                    updateModifierModalPrice();
                    modifierOpenedOverSummary = isSummaryOpen() && form.matches('[data-detail-edit-form]');
                    lockBackgroundScroll('modifier');
                    modifierModal?.classList.remove('hidden');

                    if (! modifierOpenedOverSummary) {
                        closeSummary();
                    }
                }

                function closeModifierModal() {
                    window.clearTimeout(modifierAutoAdvanceTimer);
                    modifierModal?.classList.add('hidden');
                    unlockBackgroundScroll('modifier');
                    modifierOpenedOverSummary = false;
                    activeModifierForm = null;
                    activeModifierData = [];
                    activeModifierBasePrice = 0;
                    activeModifierUnitIndex = 0;
                    activeModifierUnitSelections = [];
                    activeModifierUnitNotes = [];
                }

                function appendDynamicInput(form, name, value) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = name;
                    input.value = value;
                    input.dataset.dynamicInput = 'true';
                    form.appendChild(input);
                }

                function currentModifierUnitIsValid(showErrors) {
                    saveCurrentUnitSelection();

                    for (const modifier of activeModifierData) {
                        const selected = activeModifierUnitSelections[activeModifierUnitIndex]?.[modifier.id] || [];
                        const min = Math.max(1, Number(modifier.min || 0));

                        if (modifier.obligatorio && selected.length < min) {
                            if (showErrors) {
                                showModifierError('Escoge la opcion de la unidad ' + (activeModifierUnitIndex + 1) + ': ' + modifier.nombre + '.');
                            }

                            return false;
                        }

                        if (modifier.max && selected.length > Number(modifier.max)) {
                            if (showErrors) {
                                showModifierError('Unidad ' + (activeModifierUnitIndex + 1) + ': ' + modifier.nombre + ' permite maximo ' + modifier.max + ' opciones.');
                            }

                            return false;
                        }
                    }

                    return true;
                }

                function autoAdvanceModifierUnit() {
                    window.clearTimeout(modifierAutoAdvanceTimer);

                    modifierAutoAdvanceTimer = window.setTimeout(function () {
                        if (! activeModifierForm || activeModifierUnitIndex >= modalQuantity() - 1) {
                            updateModifierSubmitLabel();

                            return;
                        }

                        if (! currentModifierUnitIsValid(false)) {
                            updateModifierSubmitLabel();

                            return;
                        }

                        activeModifierUnitIndex += 1;
                        clearModifierError();
                        renderModifierOptions(activeModifierData);
                        updateModifierModalPrice();
                        modifierModalOptions?.scrollTo({ top: 0, behavior: 'smooth' });
                    }, 220);
                }

                function advanceModifierUnit() {
                    window.clearTimeout(modifierAutoAdvanceTimer);

                    if (! currentModifierUnitIsValid(true)) {
                        return;
                    }

                    if (activeModifierUnitIndex >= modalQuantity() - 1) {
                        updateModifierSubmitLabel();

                        return;
                    }

                    activeModifierUnitIndex += 1;
                    clearModifierError();
                    renderModifierOptions(activeModifierData);
                    updateModifierModalPrice();
                    modifierModalOptions?.scrollTo({ top: 0, behavior: 'smooth' });
                }

                function allModifierUnitsAreValid(quantity) {
                    saveCurrentUnitSelection();

                    for (let unitIndex = 0; unitIndex < quantity; unitIndex += 1) {
                        const unitSelections = activeModifierUnitSelections[unitIndex] || {};

                        for (const modifier of activeModifierData) {
                            const selected = unitSelections[modifier.id] || [];
                            const min = Math.max(1, Number(modifier.min || 0));

                            if (modifier.obligatorio && selected.length < min) {
                                activeModifierUnitIndex = unitIndex;
                                renderModifierOptions(activeModifierData);
                                showModifierError('Escoge la opcion de la unidad ' + (unitIndex + 1) + ': ' + modifier.nombre + '.');

                                return false;
                            }

                            if (modifier.max && selected.length > Number(modifier.max)) {
                                activeModifierUnitIndex = unitIndex;
                                renderModifierOptions(activeModifierData);
                                showModifierError('Unidad ' + (unitIndex + 1) + ': ' + modifier.nombre + ' permite maximo ' + modifier.max + ' opciones.');

                                return false;
                            }
                        }
                    }

                    return true;
                }

                function previousModifierUnit() {
                    if (activeModifierUnitIndex <= 0) {
                        return;
                    }

                    saveCurrentUnitSelection();
                    activeModifierUnitIndex -= 1;
                    clearModifierError();
                    renderModifierOptions(activeModifierData);
                    updateModifierModalPrice();
                    modifierModalOptions?.scrollTo({ top: 0, behavior: 'smooth' });
                }

                function submitModifierSelection() {
                    if (! activeModifierForm) {
                        return;
                    }

                    const quantity = modalQuantity();

                    if (! currentModifierUnitIsValid(true)) {
                        return;
                    }

                    if (activeModifierUnitIndex < quantity - 1) {
                        advanceModifierUnit();

                        return;
                    }

                    if (! allModifierUnitsAreValid(quantity)) {
                        return;
                    }

                    activeModifierForm.querySelectorAll('[data-dynamic-input]').forEach(function (input) {
                        input.remove();
                    });

                    const quantityInput = activeModifierForm.querySelector('input[name="cantidad"]');

                    if (quantityInput) {
                        quantityInput.value = String(quantity);
                    }

                    for (let unitIndex = 0; unitIndex < quantity; unitIndex += 1) {
                        const unitSelections = activeModifierUnitSelections[unitIndex] || {};
                        const note = (activeModifierUnitNotes[unitIndex] || '').trim();

                        appendDynamicInput(activeModifierForm, 'modificadores_unidades[' + unitIndex + '][__present]', '1');

                        if (note !== '') {
                            appendDynamicInput(activeModifierForm, 'observaciones_unidades[' + unitIndex + ']', note);
                        }

                        activeModifierData.forEach(function (modifier) {
                            (unitSelections[modifier.id] || []).forEach(function (optionId) {
                                appendDynamicInput(activeModifierForm, 'modificadores_unidades[' + unitIndex + '][' + modifier.id + '][]', optionId);
                            });
                        });
                    }

                    saveCatalogState();
                    rememberRecent(activeModifierForm.dataset.productId);
                    const form = activeModifierForm;
                    const editing = form.matches('[data-detail-edit-form]');
                    closeModifierModal();
                    submitOrderForm(form, {
                        openSummary: editing,
                        successMessage: (form.dataset.productTitle || 'Producto') + (editing ? ' reconfigurado.' : ' agregado.'),
                    });
                }

                function openHeaderConfirmation(title, message, acceptLabel, callback) {
                    headerConfirmCallback = callback;
                    if (headerConfirmTitle) headerConfirmTitle.textContent = title;
                    if (headerConfirmMessage) headerConfirmMessage.textContent = message;
                    if (headerConfirmAccept) headerConfirmAccept.textContent = acceptLabel || 'Continuar';
                    headerConfirmModal?.classList.remove('hidden');
                }

                function closeHeaderConfirmation() {
                    headerConfirmCallback = null;
                    headerConfirmModal?.classList.add('hidden');
                }

                headerMesasButton?.addEventListener('click', function (event) {
                    const pendientes = Number(headerMesasButton.dataset.pendingCount || 0);
                    if (pendientes <= 0) {
                        return;
                    }

                    event.preventDefault();
                    openHeaderConfirmation(
                        'Regresar a Mesas',
                        'Tienes ' + pendientes + ' producto' + (pendientes === 1 ? '' : 's') + ' sin enviar. Permaneceran guardados en esta mesa. ¿Deseas regresar a Mesas?',
                        'Ir a Mesas',
                        function () { window.location.href = headerMesasButton.href; }
                    );
                });

                headerLogoutButton?.addEventListener('click', function () {
                    openHeaderConfirmation(
                        'Cerrar sesion',
                        '¿Deseas cerrar tu sesion? Las mesas y cuentas abiertas permaneceran intactas.',
                        'Cerrar sesion',
                        function () {
                            if (headerLogoutForm) {
                                HTMLFormElement.prototype.submit.call(headerLogoutForm);
                            }
                        }
                    );
                });

                headerConfirmCancel?.addEventListener('click', closeHeaderConfirmation);
                headerConfirmAccept?.addEventListener('click', function () {
                    const callback = headerConfirmCallback;
                    closeHeaderConfirmation();
                    if (typeof callback === 'function') callback();
                });
                headerConfirmModal?.addEventListener('click', function (event) {
                    if (event.target === headerConfirmModal) closeHeaderConfirmation();
                });

                serviceTimeToggle?.addEventListener('click', function (event) {
                    event.stopPropagation();
                    const opening = serviceTimeMenu?.classList.contains('hidden');
                    serviceTimeMenu?.classList.toggle('hidden');
                    serviceTimeToggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
                });

                document.addEventListener('click', function (event) {
                    if (serviceTimeMenu && ! serviceTimeMenu.classList.contains('hidden') && ! serviceTimeMenu.contains(event.target) && ! serviceTimeToggle?.contains(event.target)) {
                        serviceTimeMenu.classList.add('hidden');
                        serviceTimeToggle?.setAttribute('aria-expanded', 'false');
                    }
                });

                filterToggle?.addEventListener('click', function () {
                    filterPanel?.classList.toggle('hidden');
                });

                document.addEventListener('click', function (event) {
                    if (filterShell && ! filterShell.contains(event.target)) {
                        filterPanel?.classList.add('hidden');
                    }
                });

                filterOptions.forEach(function (option) {
                    option.addEventListener('click', function () {
                        filterPanel?.classList.add('hidden');
                        activateFilter(option.dataset.menuFilter, option.dataset.menuLabel);
                    });
                });

                categoryTiles.forEach(function (tile) {
                    tile.addEventListener('click', function () {
                        activateFilter(tile.dataset.categoryTile, tile.dataset.categoryLabel);
                        productCatalog?.scrollTo({ top: 0, behavior: 'smooth' });
                    });
                });

                categoryBackButton?.addEventListener('click', function () {
                    if (searchInput) {
                        searchInput.value = '';
                    }

                    activateFilter('todo', 'Todo');
                    toggleSearchClearButton();
                    productCatalog?.scrollTo({ top: 0, behavior: 'smooth' });
                });

                headerSearchButton?.addEventListener('click', enterSearchMode);
                searchExitButton?.addEventListener('click', exitSearchMode);

                searchInput?.addEventListener('input', function () {
                    toggleSearchClearButton();

                    if (searchModeActive) {
                        renderSearchResults();

                        return;
                    }

                    window.clearTimeout(searchDebounceTimer);
                    searchDebounceTimer = window.setTimeout(function () {
                        catalogPage = 1;
                        saveCatalogState();
                        applyFilters();
                    }, 350);
                });

                searchClearButton?.addEventListener('click', function () {
                    if (! searchInput) {
                        return;
                    }

                    searchInput.value = '';
                    toggleSearchClearButton();

                    if (searchModeActive) {
                        renderSearchResults();
                        searchInput.focus();

                        return;
                    }

                    catalogPage = 1;
                    saveCatalogState();
                    applyFilters();
                    searchInput.focus();
                });

                searchResults?.addEventListener('click', function (event) {
                    const row = event.target.closest('[data-search-product-id]');

                    if (! row) {
                        return;
                    }

                    const form = productForms.find(function (candidate) {
                        return String(candidate.dataset.productId) === String(row.dataset.searchProductId);
                    });

                    form?.requestSubmit();
                });

                productPaginationPrev?.addEventListener('click', function () {
                    catalogPage = Math.max(1, catalogPage - 1);
                    saveCatalogState();
                    applyFilters();
                    productCatalog?.scrollTo({ top: 0, behavior: 'smooth' });
                });

                productPaginationNext?.addEventListener('click', function () {
                    catalogPage += 1;
                    saveCatalogState();
                    applyFilters();
                    productCatalog?.scrollTo({ top: 0, behavior: 'smooth' });
                });

                productCatalog?.addEventListener('scroll', saveCatalogState, { passive: true });

                directSendOrderForm?.addEventListener('submit', function (event) {
                    if (directSendOrderForm.dataset.submitting === '1') {
                        event.preventDefault();
                        return;
                    }

                    directSendOrderForm.dataset.submitting = '1';
                    saveCatalogState();
                    setConnectionState('syncing');

                    if (directSendOrderButton) {
                        directSendOrderButton.disabled = true;
                        directSendOrderButton.textContent = 'Enviando...';
                        directSendOrderButton.setAttribute('aria-busy', 'true');
                    }
                });

                document.addEventListener('submit', async function (event) {
                    const form = event.target;

                    if (! (form instanceof HTMLFormElement)) {
                        return;
                    }

                    if (form.matches('form[data-product-card]')) {
                        event.preventDefault();

                        if (orderingLocked) {
                            toast('No se pueden hacer movimientos en esta mesa.', 'error');

                            return;
                        }

                        let modifiers = [];

                        try {
                            modifiers = await resolveProductModifiers(form);
                        } catch (error) {
                            toast(error?.message || 'No se pudieron cargar las opciones del producto.', 'error');
                            return;
                        }

                        saveCatalogState();
                        flashProductSelection(form);

                        if (modifiers.length > 0) {
                            openModifierModal(form, modifiers);

                            return;
                        }

                        applyQuickNoteToForm(form);
                        rememberRecent(form.dataset.productId);
                        submitOrderForm(form, {
                            openSummary: false,
                            successMessage: (form.dataset.productTitle || 'Producto') + ' agregado.',
                        });

                        return;
                    }

                    if (form.matches('form[data-detail-edit-form]')) {
                        const modifiers = parseProductModifiers(form);

                        if (modifiers.length > 0) {
                            event.preventDefault();

                            if (orderingLocked) {
                                toast('No se pueden hacer movimientos en esta mesa.', 'error');

                                return;
                            }

                            openModifierModal(form, modifiers);

                            return;
                        }
                    }

                    if (form.matches('#note-editor-form')) {
                        event.preventDefault();

                        if (orderingLocked) {
                            toast('No se pueden hacer movimientos en esta mesa.', 'error');

                            return;
                        }

                        submitOrderForm(form, {
                            openSummary: true,
                            preserveSummaryScroll: true,
                            successMessage: 'Nota guardada.',
                        }).then(function (saved) {
                            if (saved) {
                                closeNoteEditor();
                            }
                        });

                        return;
                    }

                    if (form.matches('form[data-async-order-form]')) {
                        event.preventDefault();

                        if (form.dataset.confirmModal && form.dataset.confirmed !== '1') {
                            openConfirmModal(form);

                            return;
                        }

                        form.dataset.confirmed = '0';
                        submitOrderForm(form, { openSummary: ! summaryPanel?.classList.contains('hidden') });
                    }
                }, true);

                productForms.forEach(function (form) {
                    form.addEventListener('click', function (event) {
                        if (
                            event.target.closest('[data-favorite-toggle]')
                            || event.target.closest('button, a, input, textarea, select, label')
                        ) {
                            return;
                        }

                        form.requestSubmit();
                    });
                });

                modifierModalForm?.addEventListener('submit', function (event) {
                    event.preventDefault();
                    submitModifierSelection();
                });

                document.addEventListener('click', function (event) {
                    const reviewModeButton = event.target.closest('[data-review-mode-button]');
                    if (reviewModeButton) {
                        event.preventDefault();
                        event.stopPropagation();
                        const nextMode = reviewModeButton.dataset.reviewModeButton === 'delete' ? 'delete' : 'notes';
                        setReviewMode(reviewMode === nextMode ? 'normal' : nextMode);

                        return;
                    }

                    if (event.target.closest('[data-review-cancel-mode]')) {
                        event.preventDefault();
                        setReviewMode('normal');

                        return;
                    }

                    if (event.target.closest('[data-review-save-notes]')) {
                        event.preventDefault();
                        submitReviewNotes();

                        return;
                    }

                    const itemAction = event.target.closest('[data-review-item-action]');
                    if (itemAction) {
                        event.preventDefault();
                        event.stopPropagation();
                        const item = itemAction.closest('[data-review-item]');
                        const action = itemAction.dataset.reviewItemAction;

                        if (action === 'notes') {
                            setReviewMode('notes', item);
                        } else if (action === 'delete') {
                            if (reviewMode !== 'delete') {
                                setReviewMode('delete');
                            }
                            activateReviewItem(item, 'delete');
                        }

                        return;
                    }

                    const reviewItem = event.target.closest('[data-review-item]');
                    if (
                        reviewItem
                        && reviewMode !== 'normal'
                        && ! event.target.closest('textarea, input, select, button, a, form, label')
                    ) {
                        event.preventDefault();
                        activateReviewItem(reviewItem, reviewMode);

                        return;
                    }

                    const noteTrigger = event.target.closest('[data-note-editor-trigger]');

                    if (noteTrigger) {
                        event.preventDefault();
                        event.stopPropagation();
                        openNoteEditor(noteTrigger);
                    }
                });

                noteEditorClose?.addEventListener('click', closeNoteEditor);
                noteEditorCancel?.addEventListener('click', closeNoteEditor);
                noteEditorModal?.addEventListener('click', function (event) {
                    if (event.target === noteEditorModal) {
                        closeNoteEditor();
                    }
                });

                modifierModalClose?.addEventListener('click', closeModifierModal);
                modifierModalCancel?.addEventListener('click', closeModifierModal);
                modifierModalPrev?.addEventListener('click', previousModifierUnit);
                modifierApplyAll?.addEventListener('click', copyCurrentModifierUnitToAll);
                modifierModal?.addEventListener('click', function (event) {
                    if (event.target === modifierModal) {
                        closeModifierModal();
                    }
                });
                modifierModalQuantity?.addEventListener('input', function () {
                    resetModifierUnitSelections(modalQuantity());
                    renderModifierOptions(activeModifierData);
                    updateModifierModalPrice();
                });
                modifierQtyButtons.forEach(function (button) {
                    button.addEventListener('click', function () {
                        const delta = Number(button.dataset.modalQty || 0);
                        const current = modalQuantity();
                        const next = Math.max(1, Math.min(99, current + delta));

                        if (modifierModalQuantity) {
                            modifierModalQuantity.value = String(next);
                        }

                        resetModifierUnitSelections(next);
                        renderModifierOptions(activeModifierData);
                        updateModifierModalPrice();
                    });
                });

                quickNoteButtons.forEach(function (button) {
                    button.addEventListener('click', function () {
                        selectedQuickNote = button.dataset.quickNote || '';
                        quickNoteButtons.forEach(function (current) {
                            const active = current === button;
                            current.classList.toggle('bg-[#071a35]', active);
                            current.classList.toggle('text-white', active);
                            current.classList.toggle('text-[#174a92]', ! active);
                        });
                        toast('Nota rapida activa: ' + selectedQuickNote + '.', 'success');
                    });
                });

                quickNoteClear?.addEventListener('click', function () {
                    selectedQuickNote = '';
                    quickNoteButtons.forEach(function (current) {
                        current.classList.remove('bg-[#071a35]', 'text-white');
                        current.classList.add('text-[#174a92]');
                    });
                    toast('Nota rapida apagada.', 'success');
                });

                document.addEventListener('click', function (event) {
                    const favoriteButton = event.target.closest('[data-favorite-toggle]');

                    if (favoriteButton) {
                        const id = String(favoriteButton.dataset.favoriteToggle || '');
                        const favorites = storageArray(favoritesKey);
                        const nextFavorites = favorites.includes(id)
                            ? favorites.filter(function (item) { return item !== id; })
                            : [id].concat(favorites);

                        setStorageArray(favoritesKey, nextFavorites);
                        renderFavoriteProducts();
                        if (activeFilter === 'favoritos') {
                            applyFilters();
                        }
                        toast(favorites.includes(id) ? 'Producto quitado de favoritos.' : 'Producto agregado a favoritos.', 'success');

                        return;
                    }

                    const favoriteProduct = event.target.closest('[data-favorite-product]');

                    if (favoriteProduct) {
                        submitProductById(favoriteProduct.dataset.favoriteProduct);

                        return;
                    }

                    const recentProduct = event.target.closest('[data-add-recent-product]');

                    if (recentProduct) {
                        submitProductById(recentProduct.dataset.addRecentProduct);

                        return;
                    }

                    const localRecentProduct = event.target.closest('[data-recent-product]');

                    if (localRecentProduct) {
                        submitProductById(localRecentProduct.dataset.recentProduct);
                    }
                });

                renderFavoriteProducts();
                renderRecentProducts();
                setConnectionState(navigator.onLine ? 'online' : 'offline');
                window.addEventListener('online', function () {
                    setConnectionState('online');
                    toast('Conexion restaurada.', 'success');
                });
                window.addEventListener('offline', function () {
                    setConnectionState('offline');
                    toast('Sin conexion. Revisa el Wi-Fi antes de enviar pedido.', 'error');
                });

                const savedState = readSavedState();

                toggleSearchClearButton();
                renderSearchResults();

                const savedFilterOption = filterOptions.find(function (option) {
                    return option.dataset.menuFilter === savedState.filter;
                });

                if (savedFilterOption) {
                    activateFilter(savedFilterOption.dataset.menuFilter, savedFilterOption.dataset.menuLabel);
                } else {
                    applyFilters();
                }

                if (Number.isFinite(Number(savedState.page))) {
                    catalogPage = Math.max(1, Number(savedState.page));
                    applyFilters();
                }

                if (productCatalog && Number.isFinite(Number(savedState.scrollTop))) {
                    requestAnimationFrame(function () {
                        productCatalog.scrollTop = Number(savedState.scrollTop);
                    });
                }

                if (flashToast) {
                    setTimeout(function () {
                        flashToast.classList.add('opacity-0');
                    }, 2300);
                    setTimeout(function () {
                        flashToast.remove();
                    }, 2800);
                }

                function openSummary() {
                    if (! isSummaryOpen()) {
                        lockBackgroundScroll('summary');
                    }

                    summaryPanel?.classList.remove('hidden');
                    setReviewMode('normal');
                    compactSummaryFooter?.classList.add('hidden');
                    summaryToggle?.setAttribute('aria-expanded', 'true');
                }

                function closeSummary() {
                    if (! isSummaryOpen()) {
                        return;
                    }

                    summaryPanel?.classList.add('hidden');
                    compactSummaryFooter?.classList.remove('hidden');
                    summaryToggle?.setAttribute('aria-expanded', 'false');
                    unlockBackgroundScroll('summary');
                }

                summaryTriggers.forEach(function (trigger) {
                    trigger.addEventListener('click', function (event) {
                        event.stopPropagation();
                        openSummary();
                    });
                });

                bindSummaryPanelScrollGuards();

                document.addEventListener('click', function (event) {
                    if (event.target.closest('#order-summary-close, [data-order-summary-close]')) {
                        event.stopPropagation();
                        closeSummary();
                    }
                });

                confirmCancel?.addEventListener('click', closeConfirmModal);

                confirmAction?.addEventListener('click', function () {
                    if (! activeConfirmForm) {
                        return;
                    }

                    const form = activeConfirmForm;
                    form.dataset.confirmed = '1';
                    closeConfirmModal();
                    submitOrderForm(form, { openSummary: ! summaryPanel?.classList.contains('hidden') });
                });

                confirmModal?.addEventListener('click', function (event) {
                    if (event.target === confirmModal) {
                        closeConfirmModal();
                    }
                });

                document.addEventListener('click', function (event) {
                    if (
                        summaryPanel
                        && ! summaryPanel.classList.contains('hidden')
                        && ! summaryPanel.contains(event.target)
                        && ! event.target.closest('[data-order-summary-trigger]')
                        && ! event.target.closest('#note-editor-modal, #modifier-modal, #pretty-confirm-modal, #header-confirm-modal')
                    ) {
                        closeSummary();
                    }
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        if (noteEditorModal && ! noteEditorModal.classList.contains('hidden')) {
                            closeNoteEditor();

                            return;
                        }

                        closeModifierModal();
                        closeConfirmModal();
                        closeSummary();
                        if (searchModeActive) {
                            exitSearchMode();
                        }
                    }
                });

                bindOrderRealtime();
                setTimeout(bindOrderRealtime, 1200);
                scheduleOrderFallback();
            })();
        </script>
    @endif
@endsection
