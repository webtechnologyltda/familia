@include('errors.page', [
    'status' => 429,
    'heading' => 'Muitas tentativas',
    'description' => 'Aguarde alguns instantes antes de tentar novamente.',
])
