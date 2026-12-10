<?php

use Opcodes\LogViewer\Http\Middleware\AuthorizeLogViewer;

return [
    'back_to_system_url' => '/admin',
    'back_to_system_label' => 'Voltar ao painel',
    'include_files' => [
        '*.log',
        '**/*.log',
    ],
    'api_middleware' => [
        'web',
        AuthorizeLogViewer::class,
    ],
];
