@if ($widget instanceof \Filament\Actions\Contracts\HasActions && method_exists($widget, 'configureWidgetAction') && $widget->canConfigureWidget())
    <div class="fi-widget-hover-config pointer-events-auto flex items-center">
        {{ $widget->configureWidgetAction }}
        <x-filament-actions::modals />
    </div>
@endif
