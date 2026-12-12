<?php

namespace App\Providers;

use App\Models\Audit;
use App\Models\User;
use App\Support\Filament\CompactPanelActions;
use App\Support\Manual\ManualAgentLinks;
use Filament\Facades\Filament;
use Filament\Tables\Table;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use LaRecipe\Domains\Access\Services\PageAccess;
use LaRecipe\Domains\Agents\Mcp\McpScope;
use LaRecipe\Domains\Content\DTOs\DocSet;
use LaRecipe\Domains\Content\DTOs\PageSummary;
use LaRecipe\Domains\Delivery\Services\PagePresenter;
use LaRecipe\LaRecipe;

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
        CompactPanelActions::register();

        app(LaRecipe::class)->head(static fn (DocSet $set): string => in_array($set->key, ['docs', 'consultas'], true)
            ? app(Vite::class)('resources/css/manual-theme.css')->toHtml()
            : '');

        $this->app->afterResolving(PagePresenter::class, static fn (PagePresenter $presenter) => $presenter->extend(
            ManualAgentLinks::forPage(...),
        ));

        Gate::define(PageAccess::VIEW, static function (?User $user, ?PageSummary $page, string $set): bool {
            return $set === 'docs' && (
                app(McpScope::class)->isLocal()
                || ($user !== null && once(fn (): bool => $user->canAccessPanel(Filament::getPanel('admin'))))
            );
        });

        Table::configureUsing(fn (Table $table) => $table->stackedOnMobile(
            fn (): bool => filament()->getCurrentPanel()?->getId() === 'admin',
        ));

        foreach ([Login::class => 'login', Logout::class => 'logout'] as $class => $event) {
            Event::listen($class, static function ($action) use ($event): void {
                if ($action->guard === 'web' && $action->user instanceof User) {
                    Audit::recordEvent($action->user, $event, actor: $action->user);
                }
            });
        }
    }
}
