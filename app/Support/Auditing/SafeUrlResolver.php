<?php

namespace App\Support\Auditing;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Request;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Contracts\Resolver;

class SafeUrlResolver implements Resolver
{
    public static function resolve(Auditable $auditable): string
    {
        if (App::runningInConsole()) {
            return 'console';
        }

        return self::current();
    }

    public static function current(): string
    {
        return Request::url();
    }
}
