@php
    $summaryKey = \A2Insights\FilamentSaas\User\UserPreferences::normalizeSummaryKey();
    $isSummaryVisible = \A2Insights\FilamentSaas\User\UserPreferences::isSummaryVisibleForCurrentUser($summaryKey);
@endphp
<x-filament-widgets::widget>
    <div
        wire:key="module-header-collapse-wrapper"
        x-data="{
            isVisible: @js($isSummaryVisible)
        }"
        x-on:toggle-summary-visibility.window="isVisible = $event.detail.state"
        class="grid transition-[grid-template-rows,opacity,visibility] duration-500 ease-[cubic-bezier(0.4,0,0.2,1)]"
        :class="isVisible
            ? 'grid-rows-[1fr] opacity-100 visible'
            : 'grid-rows-[0fr] opacity-0 invisible pointer-events-none'"
    >
        <div class="min-h-0 overflow-hidden">
            <x-filament-saas::module-banner
                :title="$title"
                :description="$description"
                :sub-description="$subDescription"
                :icon="$icon ?? 'heroicon-o-information-circle'"
                :gradient="$gradient ?? 'from-primary-500 to-primary-700'"
                :light-gradient="$lightGradient ?? 'from-primary-400/10 to-transparent'"
            >
                @if (count($this->getCachedActions()))
                    <x-slot name="actions">
                        <div class="flex items-center gap-2">
                            @foreach ($this->getCachedActions() as $action)
                                {{ $action }}
                            @endforeach
                        </div>
                    </x-slot>
                @endif
            </x-filament-saas::module-banner>

            <x-filament-actions::modals />
        </div>
    </div>
</x-filament-widgets::widget>
