@php($modalId = 'ledger-proof-' . $entry->getKey())

<div
    x-load
    x-load-src="{{ \Illuminate\Support\Facades\Vite::asset('resources/js/ledger-proof-preview.js') }}"
    x-data="ledgerProofPreview"
>
    <ul class="ledger-receipt-attachment-list">
        @foreach ($attachments as $attachment)
            <li class="ledger-receipt-attachment">
                <button
                    type="button"
                    class="ledger-receipt-link ledger-receipt-proof-trigger"
                    aria-label="Visualizar comprovante {{ $loop->iteration }}"
                    aria-haspopup="dialog"
                    aria-controls="{{ $modalId }}"
                    data-preview-url="{{ $attachment['preview'] }}"
                    data-download-url="{{ $attachment['download'] }}"
                    x-on:click="openProof($el.dataset.previewUrl, $el.dataset.downloadUrl, {{ $loop->iteration }}, $el.getAttribute('aria-controls')); $dispatch('open-modal', { id: $el.getAttribute('aria-controls') })"
                >
                    <x-heroicon-o-eye aria-hidden="true" />
                    <span>Comprovante {{ $loop->iteration }}</span>
                </button>

                <x-filament::icon-button
                    tag="a"
                    :href="$attachment['download']"
                    icon="heroicon-o-arrow-down-tray"
                    color="violet"
                    :label="'Baixar comprovante ' . $loop->iteration"
                    :tooltip="'Baixar comprovante ' . $loop->iteration"
                />
            </li>
        @endforeach
    </ul>

    <x-filament::modal
        :id="$modalId"
        :aria-labelledby="$modalId . '-title'"
        width="5xl"
        :close-button="false"
        teleport="body"
        class="ledger-proof-modal"
        x-on:modal-closed="closeProof()"
    >
        <x-slot name="header">
            <div class="ledger-proof-header">
                <h2 class="fi-modal-heading" id="{{ $modalId }}-title" x-text="proofIndex ? 'Comprovante ' + proofIndex : 'Comprovante'"></h2>
                <div class="ledger-proof-header-actions">
                    <x-filament::button tag="a" x-bind:href="downloadUrl" icon="heroicon-o-arrow-down-tray" color="violet" size="sm">
                        Baixar
                    </x-filament::button>
                    <x-filament::icon-button
                        icon="heroicon-o-x-mark"
                        color="gray"
                        label="Fechar comprovante"
                        tooltip="Fechar"
                        data-modal-id="{{ $modalId }}"
                        x-on:click="$dispatch('close-modal', { id: $el.dataset.modalId })"
                    />
                </div>
            </div>
        </x-slot>

        <div class="ledger-proof-viewport" role="region" aria-label="Conteúdo do comprovante" tabindex="0">
            <p x-show="loading" class="ledger-proof-message" role="status">Carregando comprovante…</p>
            <p x-show="error" x-text="error" class="ledger-proof-message" role="alert"></p>

            <img x-show="imageUrl" x-bind:src="imageUrl || null" x-bind:alt="'Comprovante ' + proofIndex" x-on:error="imageFailed()"
                class="ledger-proof-image">

            <div class="ledger-proof-pdf-pages" wire:ignore></div>
        </div>
    </x-filament::modal>
</div>
