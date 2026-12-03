@include('errors.page', [
    'status' => 403,
    'heading' => $title ?? 'Acesso restrito',
    'description' => $message ?? 'Você não tem permissão para acessar esta página.',
    'destination' => isset($message) ? 'mailto:paroquiasaodomingos.carmo@gmail.com' : route('welcome'),
    'linkText' => isset($message) ? 'Falar com a paróquia' : 'Voltar ao início',
])
