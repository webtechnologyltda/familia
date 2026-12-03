@include('errors.page', [
    'status' => ($exception ?? null)?->getStatusCode() ?? 400,
    'heading' => 'Não foi possível abrir esta página',
    'description' => 'Confira o endereço e tente novamente.',
])
