<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\User\Http\Middleware;

use Closure;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Vite;

/**
 * Conditionally applies a Filament theme based on the user's `preferences.app_theme`.
 *
 * Registered in ->authMiddleware() of panels.
 *
 * Built-in supported themes:
 *  - 'neobrutalism' -> caresome/filament-neobrutalism-theme
 *  - 'brisk'        -> resources/css/filament/brisk/theme.css
 *  - 'aberdeen'     -> resources/css/filament/aberdeen/theme.css
 *  - 'inverness'    -> resources/css/filament/inverness/theme.css
 *  - 'edinburgh'    -> resources/css/filament/edinburgh/theme.css
 *  - 'kinetics'     -> resources/css/filament/kinetics/theme.css
 *  - 'qt5'          -> resources/css/filament/qt5/theme.css
 *
 * Additional themes can be configured under `config('filament-saas.themes')`.
 */
class ApplyUserTheme
{
    /**
     * @var array<string, string>
     */
    protected const array VITE_THEMES = [
        'brisk' => 'resources/css/filament/brisk/theme.css',
        'aberdeen' => 'resources/css/filament/aberdeen/theme.css',
        'inverness' => 'resources/css/filament/inverness/theme.css',
        'edinburgh' => 'resources/css/filament/edinburgh/theme.css',
        'kinetics' => 'resources/css/filament/kinetics/theme.css',
        'qt5' => 'resources/css/filament/qt5/theme.css',
    ];

    /**
     * @param  Closure(Request): mixed  $next
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $user = Auth::user();
        $preferences = $user !== null && isset($user->preferences) ? $user->preferences : null;
        $theme = is_object($preferences) && isset($preferences->app_theme) && is_string($preferences->app_theme)
            ? $preferences->app_theme
            : null;

        if ($theme === 'neobrutalism') {
            FilamentAsset::register([
                Css::make(
                    'neobrutalism-theme',
                    base_path('vendor/caresome/filament-neobrutalism-theme/resources/css/theme.css'),
                ),
            ], 'caresome/filament-neobrutalism-theme');
        } elseif ($theme !== null && $theme !== '' && $theme !== 'default') {
            $rawCustomThemes = config('filament-saas.themes');
            $customThemes = is_array($rawCustomThemes) ? $rawCustomThemes : [];
            $themes = array_merge(self::VITE_THEMES, $customThemes);

            if (isset($themes[$theme]) && is_string($themes[$theme])) {
                FilamentAsset::register([
                    Css::make(
                        "{$theme}-theme",
                        Vite::asset($themes[$theme]),
                    ),
                ]);
            }
        }

        if (file_exists(resource_path('css/filament/sysadmin/theme.css'))) {
            FilamentAsset::register([
                Css::make(
                    'sysadmin-theme',
                    Vite::asset('resources/css/filament/sysadmin/theme.css'),
                ),
            ]);
        }

        return $next($request);
    }
}
