@include('errors.page', [
    'status' => ($exception ?? null)?->getStatusCode() ?? 500,
    'heading' => 'Serviço indisponível',
    'description' => 'Tente acessar novamente em alguns instantes.',
])
