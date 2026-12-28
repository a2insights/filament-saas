<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements;

use A2Insights\FilamentSaas\Enhancements\Support\PageBehaviorManager;
use A2Insights\FilamentSaas\User\UserPreferences;
use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Enums\Platform;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Auth;

/**
 * Optional per-panel Filament plugin to fluently enable shared SaaS UX enhancements.
 */
class EnhancementsPlugin implements Plugin
{
    protected bool $globalSearchShortcuts = true;

    protected bool $userNavigationLayout = false;

    protected ?Closure $defaultTopNavigationUsing = null;

    protected bool $pageBehaviorRedirects = false;

    protected bool $collapsibleHeaderWidgets = false;

    protected bool $userRoleBadge = false;

    protected bool $sessionTimer = false;

    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'filament-saas-enhancements';
    }

    public function globalSearchShortcuts(bool $condition = true): static
    {
        $this->globalSearchShortcuts = $condition;

        return $this;
    }

    public function userNavigationLayout(bool $condition = true, ?Closure $defaultTopNavigationUsing = null): static
    {
        $this->userNavigationLayout = $condition;
        $this->defaultTopNavigationUsing = $defaultTopNavigationUsing;

        return $this;
    }

    public function pageBehaviorRedirects(bool $condition = true): static
    {
        $this->pageBehaviorRedirects = $condition;

        return $this;
    }

    public function collapsibleHeaderWidgets(bool $condition = true): static
    {
        $this->collapsibleHeaderWidgets = $condition;

        return $this;
    }

    public function userRoleBadge(bool $condition = true): static
    {
        $this->userRoleBadge = $condition;

        return $this;
    }

    public function sessionTimer(bool $condition = true): static
    {
        $this->sessionTimer = $condition;

        return $this;
    }

    public function register(Panel $panel): void
    {
        if ($this->globalSearchShortcuts) {
            $panel
                ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
                ->globalSearchFieldSuffix(static fn (): ?string => match (Platform::detect()) {
                    Platform::Windows, Platform::Linux => 'CTRL+K',
                    Platform::Mac => '⌘K',
                    default => null,
                });
        }

        if ($this->userNavigationLayout) {
            $fallback = $this->defaultTopNavigationUsing;

            $panel->topNavigation(static function () use ($fallback): bool {
                $user = Auth::user();
                $preferences = $user !== null && isset($user->preferences) ? $user->preferences : null;
                $layout = $preferences instanceof UserPreferences
                    ? $preferences->navigation_layout
                    : (is_object($preferences) && isset($preferences->navigation_layout) ? $preferences->navigation_layout : null);

                if (is_string($layout) && $layout !== '') {
                    return $layout === 'top';
                }

                if ($fallback instanceof Closure) {
                    return (bool) $fallback($user);
                }

                return false;
            });
        }

        if ($this->pageBehaviorRedirects) {
            $panel
                ->resourceCreatePageRedirect(static fn (): string => PageBehaviorManager::getAfterCreateRedirect())
                ->resourceEditPageRedirect(static fn (): string => PageBehaviorManager::getAfterEditRedirect());
        }

        if ($this->collapsibleHeaderWidgets) {
            $panel
                ->renderHook(
                    PanelsRenderHook::PAGE_HEADER_WIDGETS_BEFORE,
                    static fn (): string => view('filament-saas::hooks.header-widgets-wrapper-before')->render(),
                )
                ->renderHook(
                    PanelsRenderHook::PAGE_HEADER_WIDGETS_AFTER,
                    static fn (): string => view('filament-saas::hooks.header-widgets-wrapper-after')->render(),
                );
        }

        if ($this->userRoleBadge) {
            $panel->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                static fn (): string => view('filament-saas::hooks.user-role')->render(),
            );
        }

        if ($this->sessionTimer) {
            $panel->renderHook(
                PanelsRenderHook::TENANT_MENU_AFTER,
                static fn (): string => view('filament-saas::components.session-timer')->render(),
            );
        }
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
