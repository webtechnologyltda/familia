<?php

use App\Http\Middleware\AuthorizeMonitoring;

return [
    'middleware' => ['web', AuthorizeMonitoring::class],

    'defaults' => [
        'supervisor-1' => [
            'connection' => 'redis',
            'queue' => array_values(array_unique([env('REDIS_QUEUE', 'default'), 'default'])),
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'minProcesses' => 1,
            'maxProcesses' => 2,
            'memory' => 256,
            'tries' => 3,
            // Report exports can run for 900 seconds. Redis reserves jobs for 960 by default.
            'timeout' => 930,
        ],
    ],

    'environments' => [
        'production' => [
            'supervisor-1' => [
                'maxProcesses' => 4,
                'balanceMaxShift' => 1,
                'balanceCooldown' => 3,
            ],
        ],

        '*' => [],
    ],
];
