<x-filament::icon-button
    icon="heroicon-o-question-mark-circle"
    label="Ajuda desta tela"
    tooltip="Ajuda desta tela"
    color="gray"
    class="panel-manual-trigger"
    aria-haspopup="dialog"
    aria-controls="panel-manual"
    x-on:click="$el.focus({ preventScroll: true }); $dispatch('open-panel-manual')"
/>
