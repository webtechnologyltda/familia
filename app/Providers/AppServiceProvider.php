<?php

namespace App\Providers;

use App\Models\Audit;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([Login::class => 'login', Logout::class => 'logout'] as $class => $event) {
            Event::listen($class, static function ($action) use ($event): void {
                if ($action->guard === 'web' && $action->user instanceof User) {
                    Audit::recordEvent($action->user, $event, actor: $action->user);
                }
            });
        }
    }
}
