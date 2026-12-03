@php
    $illustrated = in_array($status, [400, 401, 402, 403, 419, 429, 500, 503], true);
@endphp

<x-camp-public-page :title="$heading" :status="$status" :show-banner="! $illustrated" :class="$illustrated ? 'camp-not-found' : ''">
    <div @class(['camp-not-found-grid' => $illustrated])>
        <div @class(['camp-not-found-copy' => $illustrated, 'camp-error-message' => ! $illustrated])>
            @if ($illustrated)
                <p class="camp-kicker">Erro {{ $status }}</p>
                <h1>{{ $heading }}</h1>
            @endif
            <p @class(['camp-not-found-description' => $illustrated])>{{ $description }}</p>
            <a class="camp-button" href="{{ $destination ?? route('welcome') }}">{{ $linkText ?? 'Voltar ao início' }} <span aria-hidden="true">→</span></a>
        </div>
        @if ($illustrated)
            <img class="camp-not-found-map" src="{{ asset("img/errors/{$status}.webp?v=2") }}" width="{{ $status === 403 ? 1640 : 1312 }}" height="{{ $status === 403 ? 1282 : 1028 }}" alt="">
        @endif
    </div>
</x-camp-public-page>
