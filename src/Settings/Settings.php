<?php

namespace A2Insights\FilamentSaas\Settings;

use Spatie\LaravelSettings\Settings as BaseSettings;

class Settings extends BaseSettings
{
    public ?string $name;

    public ?string $description;

    public array $keywords;

    public ?string $head;

    public ?string $logo;

    public ?string $og;

    public ?string $logo_size;

    public ?string $favicon;

    public bool $terms;

    public ?string $robots;

    public bool $sitemap;

    public array $restrict_ips;

    public array $restrict_users;

    public ?string $timezone;

    public ?string $locale;

    public array $locales;

    public static function group(): string
    {
        return 'settings';
    }

    public static function defaultRobots(): string
    {
        $path = __DIR__ . '/../../resources/assets/robots.default.txt';

        if (is_file($path) && ($content = file_get_contents($path)) !== false) {
            return trim($content);
        }

        return "User-agent: *\nDisallow: /admin\nDisallow: /sysadmin\nDisallow: /login\nDisallow: /register\n\nSitemap: /sitemap.xml";
    }
}
