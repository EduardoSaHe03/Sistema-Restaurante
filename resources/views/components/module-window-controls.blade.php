@props([
    'exitUrl' => null,
    'showExit' => true,
    'moduleId' => 'admin-stage',
])

<div
    {{ $attributes->merge(['class' => 'window-controls module-window-controls']) }}
    data-module-window-controls
    data-module-window-target=".admin-stage"
    data-module-window-fullscreen-target=".admin-layout"
>
    <button type="button" class="window-control-button" data-module-window-minimize aria-label="Contraer modulo" title="Contraer">
        <span data-icon-normal>−</span>
        <span data-icon-active>▴</span>
    </button>

    <button type="button" class="window-control-button window-control-button-expand" data-module-window-expand aria-label="Agrandar modulo" title="Agrandar">
        <span data-icon-normal>▢</span>
        <span data-icon-active>❐</span>
    </button>

    @if ($showExit && $exitUrl)
        <a href="{{ $exitUrl }}" class="window-control-button window-control-button-exit" data-module-window-exit aria-label="Volver al Dashboard" title="Volver al Dashboard">
            ✕
        </a>
    @endif
</div>
