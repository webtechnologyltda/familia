<?php

namespace App\Providers;

use App\Models\FilamentException;
use App\Models\User;
use App\Policies\FilamentExceptionPolicy;
use BezhanSalleh\FilamentExceptions\FilamentExceptions;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;

class AuthServiceProvider extends ServiceProvider
{
    private const MONITORING_VIEWS = ['viewMonitoring', 'viewPulse', 'viewHorizon', 'viewLogViewer'];

    private const LOG_FILE_ACTIONS = ['deleteLogFile', 'deleteLogFolder', 'downloadLogFile', 'downloadLogFolder'];

    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        FilamentExceptions::model(FilamentException::class);
        Gate::policy(FilamentException::class, FilamentExceptionPolicy::class);

        Gate::before(function (User $user, string $ability, array $arguments): ?bool {
            if (in_array($ability, self::MONITORING_VIEWS, true)) {
                return $this->canViewMonitoring($user);
            }

            if (in_array($ability, self::LOG_FILE_ACTIONS, true)) {
                return false;
            }

            $subject = $arguments[0] ?? null;
            if ($subject === FilamentException::class || $subject instanceof FilamentException) {
                return null;
            }

            return ! in_array($ability, ['create', 'update', 'delete', 'deleteAny', 'restore', 'forceDelete'], true)
                && $user->hasRole('Super Administrador') ? true : null;
        });

        foreach (self::MONITORING_VIEWS as $ability) {
            Gate::define($ability, $this->canViewMonitoring(...));
        }

        Horizon::auth(static fn (): bool => Gate::allows('viewHorizon'));

        foreach (self::LOG_FILE_ACTIONS as $ability) {
            Gate::define($ability, static fn (): bool => false);
        }

        Gate::define('audit', function (User $user) {
            return false;
        });

        Gate::define('restoreAudit', function (User $user) {
            return true;
        });
    }

    private function canViewMonitoring(User $user): bool
    {
        return in_array((string) $user->getKey(), config('monitoring.access_user_ids', []), true)
            && $user->canAccessPanel(filament()->getPanel('admin'));
    }
}
