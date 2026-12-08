<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex, nofollow"><meta name="referrer" content="no-referrer"><title>Convite para o acampamento</title></head>
<body><main>
<h1>Família {{ $family->nome }}</h1>
@if ($confirmed ?? false)
    <p>Inscrição confirmada para todos os integrantes. Consulte as <a href="{{ route('welcome') }}#registration">instruções de pagamento</a>.</p>
@else
    <p>Confirme a saída da lista de espera para os {{ count($family->form_data['familiares'] ?? []) }} integrantes da sua inscrição.</p>
    @foreach ($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
    <form method="post">@csrf<button>Confirmar inscrição da família</button></form>
@endif
</main></body></html>
