<?php

namespace App\Providers\Filament;

use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->profile()
            ->brandName('SmartKos Admin')
            ->darkMode(false)
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => new HtmlString('<link rel="stylesheet" href="'.e(asset('css/smartkos-admin.css')).'?v=3">'))
            ->renderHook(PanelsRenderHook::PAGE_START, fn () => view('filament.cloud-welcome'), scopes: Dashboard::class)
            ->brandLogo(asset('images/logo.png'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('images/favicon.png'))
            ->colors([
                'primary' => Color::hex('#1553B8'),
                'info' => Color::hex('#0A9FDC'),
                'success' => Color::hex('#1FA971'),
                'warning' => Color::hex('#F59E0B'),
                'gray' => Color::Slate,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->userMenuItems([
                'logout' => Action::make('logout')
                    ->label('Keluar')
                    ->icon(Heroicon::OutlinedArrowLeftEndOnRectangle)
                    ->url(fn (): string => route('logout'))
                    ->postToUrl(),
                Action::make('rentals')
                    ->label('Kelola sewa & pembayaran')
                    ->icon(Heroicon::OutlinedHome)
                    ->url(fn (): string => route('rentals.manage')),
                Action::make('website')
                    ->label('Kembali ke website')
                    ->icon(Heroicon::OutlinedHome)
                    ->url(fn (): string => route('dashboard')),
            ])
            ->navigationGroups(['Kos', 'Pengguna', 'Keuangan', 'Produktivitas', 'Gaya Hidup', 'Resep', 'Chat'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
