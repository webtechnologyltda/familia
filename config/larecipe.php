<?php

use App\Http\Middleware\PreventManualCaching;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Session\Middleware\AuthenticateSession;
use Jeffgreco13\FilamentBreezy\Middleware\MustTwoFactor;

return [
    'sets' => [
        'docs' => [
            'route' => [
                'prefix' => 'admin/ajuda',
                'middleware' => [
                    'web',
                    PreventManualCaching::class,
                    'panel:admin',
                    AuthenticateSession::class,
                    Authenticate::class,
                    MustTwoFactor::class,
                ],
            ],
            'source' => [
                'driver' => 'repository',
                'path' => base_path('docs'),
            ],
            'access' => ['mode' => 'gate'],
        ],
    ],
    'mcp' => [
        'local' => true,
        'web' => ['enabled' => false],
    ],
    'agents' => [
        'llms_txt' => false,
        'llms_full' => false,
        'skill_md' => false,
        'sitemap' => false,
    ],
];
