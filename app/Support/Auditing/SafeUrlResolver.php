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

    public static function display(string $url): string
    {
        if ($url === 'console') {
            return 'Rotina do sistema';
        }

        $path = parse_url($url, PHP_URL_PATH) ?: '/';

        return preg_replace('~/(convite|convites|acesso|reset-password)/.*~', '/$1/…', $path);
    }

    public static function current(): string
    {
        return self::display(Request::url());
    }
}
