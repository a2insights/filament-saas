<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\View\Components;

use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\View\Components\ButtonComponent as BaseButtonComponent;
use Filament\Support\View\Components\ColorMaps\ButtonComponentColorMap;
use Filament\Support\View\Components\ColorMaps\ComponentColorMap;

class ButtonComponent extends BaseButtonComponent
{
    public function getColorMap(array $color): array
    {
        $gray = FilamentColor::getColor('gray') ?? Color::Gray;
        $lightSurface = (string) ($gray[50] ?? Color::Gray[50]);
        $darkSurface = (string) ($gray[700] ?? Color::Gray[700]);

        if ($this->isOutlined) {
            return ComponentColorMap::make($color)
                ->slot('text', surface: $lightSurface, minRatio: Color::WCAG_AA_TEXT, fallback: 900)
                ->slot('dark:text', surface: $darkSurface, minRatio: Color::WCAG_AA_TEXT, maxShade: 500, shouldStartFromDarkest: true, fallback: 200)
                ->get();
        }

        return ButtonComponentColorMap::make($color)
            ->minContrastRatio(Color::WCAG_AA_NON_TEXT)
            ->lightBackground(bg: 600, hover: 500)
            ->lightBackground(bg: 400, hover: 300, alternateHover: 500)
            ->darkBackground(bg: 600, hover: 500, alternateHover: 700)
            ->get();
    }
}
