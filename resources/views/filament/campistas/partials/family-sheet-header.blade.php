@php
    use App\Enums\StatusInscricao;

    $members = collect($family->form_data['familiares'] ?? [])->filter(fn ($member) => is_array($member));
    $isRegistered = in_array($family->status, [StatusInscricao::Pendente, StatusInscricao::Pago], true);
    $canReplacePhoto = auth()->user()?->can('update', $family) ?? false;
    $photo = $family->avatar_url;
    if ($photo && ! str_starts_with($photo, 'https://') && ! str_starts_with($photo, 'http://')) {
        $photo = Storage::disk('public')->url($photo);
    }
@endphp

<header class="family-sheet-hero">
    <div class="family-sheet-photo" wire:key="family-photo-{{ $family->getKey() }}-{{ md5($photo ?? '') }}" x-data>
        @if ($photo)
            <button type="button" class="family-sheet-photo-trigger" aria-label="Ampliar foto da família" aria-haspopup="dialog" x-on:click="$refs.enlargedPhoto.showModal()">
                <img src="{{ $photo }}" alt="" x-on:error="$el.parentElement.hidden = true">
            </button>
            <dialog class="family-sheet-photo-dialog" x-ref="enlargedPhoto" aria-label="Foto da família {{ $family->nome }}" x-on:click.self="$el.close()">
                @if ($canReplacePhoto)
                    <button type="button" class="family-sheet-photo-dialog-edit" x-on:click="$refs.enlargedPhoto.close()"
                        wire:click="mountAction('replaceFamilyPhoto')">
                        <x-heroicon-o-pencil-square aria-hidden="true" />
                        Substituir foto
                    </button>
                @endif
                <button type="button" class="family-sheet-photo-close" aria-label="Fechar foto" autofocus x-on:click="$refs.enlargedPhoto.close()">
                    <x-heroicon-o-x-mark />
                </button>
                <img src="{{ $photo }}" alt="Foto da família {{ $family->nome }}" loading="lazy">
            </dialog>
        @endif
        @if ($canReplacePhoto)
            @php($photoActionLabel = $photo ? 'Substituir foto da família' : 'Adicionar foto da família')
            <button type="button" class="family-sheet-photo-edit" wire:click="mountAction('replaceFamilyPhoto')"
                aria-label="{{ $photoActionLabel }}" title="{{ $photoActionLabel }}" aria-haspopup="dialog">
                @if ($photo)
                    <x-heroicon-o-pencil-square aria-hidden="true" />
                @else
                    <x-heroicon-o-camera aria-hidden="true" />
                @endif
            </button>
        @endif
    </div>
    <div>
        <p>Inscrição #{{ $family->getKey() }} @if ($family->created_at) · {{ $family->created_at->format('d/m/Y') }} @endif</p>
        <h2>Família {{ $family->nome }}</h2>
        <span>{{ $members->count() }} {{ $members->count() === 1 ? 'integrante' : 'integrantes' }}</span>
    </div>
    @if ($family->status)
        <x-filament::badge
            class="family-sheet-status"
            :color="$isRegistered ? 'success' : $family->status->getColor()"
            :icon="$isRegistered ? 'heroicon-o-clipboard-document-check' : $family->status->getIcon()"
            icon-size="md"
        >
            {{ $isRegistered ? 'Inscrita' : $family->status->getLabel() }}
        </x-filament::badge>
    @endif
</header>
