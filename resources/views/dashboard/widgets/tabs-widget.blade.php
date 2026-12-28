@php
    $tabs = $this->getNormalizedTabs();
    $active = $this->activeTab ?? array_key_first($tabs);
@endphp

<x-filament-widgets::widget class="fi-widgets-tabs-container">
    <div
        x-data="{
            activeTab: @entangle('activeTab'),
            init() {
                const storageKey = 'filament_saas_tabs_active_' + @js($this->getId());
                const savedTab = sessionStorage.getItem(storageKey);
                if (savedTab && savedTab !== this.activeTab) {
                    this.switchTab(savedTab);
                }
            },
            switchTab(id) {
                this.activeTab = id;
                try {
                    sessionStorage.setItem('filament_saas_tabs_active_' + @js($this->getId()), id);
                } catch (e) {}
                $nextTick(() => {
                    window.dispatchEvent(new Event('resize'));
                    setTimeout(() => {
                        window.dispatchEvent(new Event('resize'));
                        document.querySelectorAll('.leaflet-container').forEach(el => {
                            if (el._leaflet_map) {
                                el._leaflet_map.invalidateSize();
                            }
                        });
                    }, 150);
                });
            }
        }"
        class="space-y-6"
    >
        {{-- Tabs Navigation Bar --}}
        <div
            class="flex flex-col gap-3 border-b border-gray-200 pb-3 sm:flex-row sm:items-center sm:justify-between dark:border-white/10"
        >
            <div class="min-w-0 flex-1 overflow-x-auto">
                <x-filament::tabs>
                    @foreach ($tabs as $tabId => $tab)
                        <x-filament::tabs.item
                            :icon="$tab['icon']"
                            :badge="$tab['badge']"
                            :badge-color="$tab['badgeColor']"
                            :alpine-active="'activeTab === \'' . $tabId . '\''"
                            x-on:click="switchTab('{{ $tabId }}')"
                        >
                            {{ $tab['label'] }}
                        </x-filament::tabs.item>
                    @endforeach
                </x-filament::tabs>
            </div>

            @if ($this->canConfigureTabs())
                <div class="flex shrink-0 items-center gap-2">{{ $this->configureTabsAction }}</div>
            @endif
        </div>

        {{-- Tabs Content Panels --}}
        @foreach ($tabs as $tabId => $tab)
            <div
                x-show="activeTab === '{{ $tabId }}'"
                x-cloak
                wire:key="tab-panel-{{ $tabId }}"
                class="transition-opacity duration-200"
            >
                @if ($tab['view'])
                    @include($tab['view'])
                @endif

                @if (! empty($tab['widgets']))
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-12">
                        @foreach ($tab['widgets'] as $widget)
                            @php
                                $span = $widget['columnSpan'] ?? 12;
                                $spanClass = match ($span) {
                                    1 => 'md:col-span-1',
                                    2 => 'md:col-span-2',
                                    3 => 'md:col-span-3',
                                    4 => 'md:col-span-4',
                                    5 => 'md:col-span-5',
                                    6 => 'md:col-span-6',
                                    7 => 'md:col-span-7',
                                    8 => 'md:col-span-8',
                                    9 => 'md:col-span-9',
                                    10 => 'md:col-span-10',
                                    11 => 'md:col-span-11',
                                    default => 'md:col-span-12',
                                };
                            @endphp

                            <div class="col-span-12 {{ $spanClass }} relative group/widget-card">
                                @if ($this->canConfigureTabs())
                                    <div
                                        class="pointer-events-auto absolute top-2 right-2 z-20 opacity-0 transition-opacity duration-150 group-hover/widget-card:opacity-100 focus-within:opacity-100"
                                    >
                                        {{ ($this->configureChildWidgetAction)(['widget' => $widget['class'], 'instanceId' => $widget['key']]) }}
                                    </div>
                                @endif

                                @livewire(
                                    $widget['class'],
                                    ['pageFilters' => $this->pageFilters, 'widgetInstanceId' => $widget['key']],
                                    key($widget['key'] . '-' . $tabId)
                                )
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach

        <x-filament-actions::modals />
    </div>
</x-filament-widgets::widget>
