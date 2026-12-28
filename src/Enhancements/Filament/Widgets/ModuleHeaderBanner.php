<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Filament\Widgets;

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Widgets\Widget;

abstract class ModuleHeaderBanner extends Widget implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    protected static bool $isDiscovered = false;

    protected string $view = 'filament-saas::widgets.module-header-banner';

    public ?string $title = null;

    public ?string $description = null;

    public ?string $subDescription = null;

    public ?string $icon = null;

    public ?string $gradient = null;

    public ?string $lightGradient = null;

    protected int | string | array $columnSpan = 'full';

    public function mount(
        ?string $title = null,
        ?string $description = null,
        ?string $subDescription = null,
        ?string $icon = null,
        ?string $gradient = null,
        ?string $lightGradient = null,
    ): void {
        $this->title = $title ?? $this->title;
        $this->description = $description ?? $this->description;
        $this->subDescription = $subDescription ?? $this->subDescription;
        $this->icon = $icon ?? $this->icon;
        $this->gradient = $gradient ?? $this->gradient;
        $this->lightGradient = $lightGradient ?? $this->lightGradient;
    }
}
