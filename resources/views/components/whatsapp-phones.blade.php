@props(['phones', 'placeholder' => 'Não informados'])

@forelse ($phones as $phone)
    @php($url = \App\Support\Contact\WhatsApp::url($phone))
    @if ($url)
        <a class="fi-link" href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="Conversar no WhatsApp com {{ $phone }}">{{ $phone }}</a>
    @else
        {{ $phone }}
    @endif
    @unless ($loop->last) · @endunless
@empty
    {{ $placeholder }}
@endforelse
