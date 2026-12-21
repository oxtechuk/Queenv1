<?php

namespace App\Providers\Filament;

use App\Filament\Navigation\AdminNavigationGroup;
use App\Http\Middleware\SetAdminLocale;
use App\Services\AdminAppearance;
use App\Services\StoreSettings;
use Filament\Actions\Action;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('lunchlab')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login()
            ->brandName(fn (): string => StoreSettings::get()['nameEn'] ?? 'Queen Souhaila')
            ->brandLogo(fn (): View => view('filament.admin.brand-logo'))
            ->brandLogoHeight('2.75rem')
            ->colors(fn (): array => AdminAppearance::filamentColors())
            ->font('Alexandria', provider: LocalFontProvider::class)
            ->serifFont('Cormorant Garamond', provider: LocalFontProvider::class)
            ->spa()
            ->spaUrlExceptions(fn (): array => [url('/lunchlab/locale/*'), url('/lunchlab/orders/*/invoice')])
            ->databaseNotifications()
            ->databaseNotificationsPolling('15s')
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('15rem')
            ->collapsibleNavigationGroups()
            ->maxContentWidth('full')
            ->navigationGroups(
                collect(AdminNavigationGroup::cases())
                    ->mapWithKeys(fn (AdminNavigationGroup $group): array => [
                        $group->name => NavigationGroup::make()
                            ->label(fn (): string => $group->getLabel())
                            ->icon($group->getIcon())
                            ->collapsible($group->isCollapsible())
                            ->collapsed($group->isCollapsed()),
                    ])
                    ->all()
            )
            ->userMenuItems([
                Action::make('switchLocale')
                    ->label(fn (): string => __('admin.locale.switch_to'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->url(fn (): string => route('admin.locale.switch', [
                        'locale' => app()->getLocale() === 'ar' ? 'en' : 'ar',
                    ])),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString(
                    Vite::fonts(['alexandria', 'manrope', 'cormorant-garamond'])->toHtml()
                    .'<style id="qs-palette">'.AdminAppearance::cssVariables().'</style>'
                ),
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                fn (): HtmlString => auth()->check() && auth()->user()->can('orders.view')
                    ? new HtmlString('<button type="button" class="qs-sound-toggle" data-qs-sound-toggle title="تنبيه صوتي عند وصول طلب جديد">🔔 رنة الطلبات</button>')
                    : new HtmlString('')
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): View => view('filament.admin.order-sound'),
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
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
            ->middleware([
                SetAdminLocale::class,
            ], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
