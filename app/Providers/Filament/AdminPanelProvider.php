<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Auth\Register;
use App\Filament\Dashboard;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Foundation\Vite;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

use Filament\Forms\Components\FileUpload;
use Jeffgreco13\FilamentBreezy\BreezyCore;
use Leandrocfe\FilamentApexCharts\FilamentApexChartsPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->plugin(FilamentApexChartsPlugin::make())
            ->plugin(
                BreezyCore::make()
                    ->myProfile(
                        userMenuLabel: 'Meu perfil',
                        slug: 'meu-perfil',
                        hasAvatars: true,
                    )
                    ->avatarUploadComponent(fn (FileUpload $fileUpload) => $fileUpload
                        ->label('Foto de perfil')
                        ->directory(fn () => 'avatars/'.filament()->auth()->id())
                        ->visibility('public')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->rule('extensions:jpg,jpeg,png,webp')
                        ->maxSize(4096)
                        ->helperText('JPG, PNG ou WebP de até 4 MB.')
                        ->getUploadedFileUsing(function (FileUpload $component, string $file, $storedFileNames): ?array {
                            $metadata = $component->getUploadedFile($file, $storedFileNames);
                            if ($metadata !== null) {
                                $metadata['url'] = filament()->auth()->user()->getFilamentAvatarUrl();
                            }

                            return $metadata;
                        })
                        ->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => $file === filament()->auth()->user()?->avatar_url))
                    ->enableTwoFactorAuthentication(force: false)
                    ->enableBrowserSessions()
                    ->enablePasskeys(relyingPartyIcon: '/img/camp-shield.png')
            )
            ->login(Login::class)
            ->registration(Register::class)
            ->passwordReset()
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => app(Vite::class)('resources/css/familia-panel.css'))
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE, fn () => view('filament.components.visit-site'))
            ->renderHook(PanelsRenderHook::TOPBAR_LOGO_AFTER, fn () => request()->routeIs('filament.admin.pages.dashboard') ? view('filament.components.dashboard-location') : view('filament.components.topbar-greeting'))
            ->colors([
                'primary' => '#173d32',
                'info' => Color::Cyan,
                'success' => Color::Green,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'violet' => Color::Violet,
                'gray' => Color::Gray,
                'orange' => Color::Orange,
                'teal' => Color::Teal,
                'pink' => Color::Pink,
                'blue' => Color::Blue,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Gestão Acampamento')
                    ->icon('heroicon-o-map'),
                NavigationGroup::make()
                    ->label('Financeiro')
                    ->icon('heroicon-o-wallet'),
                NavigationGroup::make()
                    ->label('Administrativo')
                    ->icon('heroicon-o-shield-check')
                    ->collapsed(false),
                NavigationGroup::make()
                    ->label('Relatórios')
                    ->icon('heroicon-o-chart-bar')
                    ->collapsed(false),
                NavigationGroup::make()
                    ->label('Configurações')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->collapsed(false),

            ])
//            ->topNavigation()
            ->maxContentWidth(Width::ScreenTwoExtraLarge)
            ->favicon(asset('img/camp-shield.png'))
            ->darkMode(false)
            ->defaultThemeMode(ThemeMode::Light)
            ->brandName('Acampamento de Família')
            ->brandLogo(fn () => view('filament.components.camp-wordmark'))
            ->brandLogoHeight('40px')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->databaseTransactions()
            ->authMiddleware([
                Authenticate::class,
            ])
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s');
    }
}
