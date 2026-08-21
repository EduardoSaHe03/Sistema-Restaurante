@props([
    'closeTarget' => null,
    'allowMinimize' => true,
    'allowMaximize' => true,
])

<div {{ $attributes->merge(['class' => 'window-controls modal-window-controls']) }} data-modal-window-controls>
    @if ($allowMinimize)
        <button type="button" class="window-control-button" data-modal-window-minimize aria-label="Contraer modal" title="Contraer modal">
            <span data-icon-normal>−</span>
            <span data-icon-active>▴</span>
        </button>
    @endif

    @if ($allowMaximize)
        <button type="button" class="window-control-button window-control-button-expand" data-modal-window-maximize aria-label="Agrandar modal" title="Agrandar modal">
            <span data-icon-normal>▢</span>
            <span data-icon-active>❐</span>
        </button>
    @endif

    <button
        type="button"
        class="window-control-button window-control-button-exit"
        data-modal-window-close
        @if ($closeTarget) data-window-modal-close-target="{{ $closeTarget }}" @endif
        aria-label="Cerrar modal"
        title="Cerrar modal"
    >
        ✕
    </button>
</div>
