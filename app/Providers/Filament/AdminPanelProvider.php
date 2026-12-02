<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\StoreOverview;
use App\Http\Middleware\SetAdminLocale;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('admin')->path('admin')->login()->brandName('Lokal')
            ->viteTheme('resources/css/filament/admin/theme.css')->colors(['primary' => Color::Amber])->databaseNotifications()->databaseNotificationsPolling('30s')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\\Filament\\Clusters')
            ->pages([Dashboard::class])
            ->widgets([StoreOverview::class])
            ->middleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, AuthenticateSession::class, ShareErrorsFromSession::class, VerifyCsrfToken::class, SubstituteBindings::class, DisableBladeIconComponents::class, SetAdminLocale::class, DispatchServingFilamentEvent::class])
            ->authMiddleware([Authenticate::class])
            ->navigationGroups([
                NavigationGroup::make()->label(fn(): string => __('Access Management'))->icon('heroicon-o-shield-check'),
                NavigationGroup::make()->label(fn(): string => __('Customers'))->icon('heroicon-o-user'),
                NavigationGroup::make()->label(fn(): string => __('Carts'))->icon('heroicon-o-shopping-cart'),
                NavigationGroup::make()->label(fn(): string => __('Orders'))->icon('heroicon-o-shopping-bag'),
                NavigationGroup::make()->label(fn(): string => __('Products'))->icon('heroicon-o-cube-transparent'),
                NavigationGroup::make()->label(fn(): string => __('Catalog'))->icon('heroicon-o-book-open'),
                NavigationGroup::make()->label(fn(): string => __('Settings'))->icon('heroicon-o-cog-6-tooth'),
            ])
            ->spa()
            ->sidebarWidth(69)
            ->sidebarCollapsibleOnDesktop()
            ->font('Cairo')
            ->maxContentWidth(Width::Full);
    }
}
