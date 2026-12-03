<?php

use App\Models\Audit;
use App\Support\Auditing\SafeUrlResolver;
use OwenIt\Auditing\Resolvers\IpAddressResolver;
use OwenIt\Auditing\Resolvers\UserAgentResolver;

return [
    'implementation' => Audit::class,
    'allowed_array_values' => true,
    'resolvers' => [
        'ip_address' => IpAddressResolver::class,
        'user_agent' => UserAgentResolver::class,
        'url' => SafeUrlResolver::class,
    ],
];
