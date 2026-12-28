@php
    $monthLabels = $heatmap['monthLabels'] ?? [];
    $weekdayLabels = $heatmap['weekdayLabels'] ?? [];
    $columns = $heatmap['columns'] ?? [];
    $cells = $heatmap['cells'] ?? [];
    $weeksCount = (int) ($heatmap['weeks'] ?? 53);

    $scheme = (string) $this->getWidgetConfig('color_scheme', 'github');
    $paletteClasses = match ($scheme) {
        'ocean' => [
            1 => 'bg-[#bae6fd] dark:bg-[#075985]',
            2 => 'bg-[#38bdf8] dark:bg-[#0284c7]',
            3 => 'bg-[#0284c7] dark:bg-[#0369a1]',
            4 => 'bg-[#0369a1] dark:bg-[#38bdf8]',
        ],
        'amethyst' => [
            1 => 'bg-[#ddd6fe] dark:bg-[#5b21b6]',
            2 => 'bg-[#a78bfa] dark:bg-[#7c3aed]',
            3 => 'bg-[#7c3aed] dark:bg-[#8b5cf6]',
            4 => 'bg-[#5b21b6] dark:bg-[#c084fc]',
        ],
        'amber' => [
            1 => 'bg-[#fde68a] dark:bg-[#78350f]',
            2 => 'bg-[#fbbf24] dark:bg-[#d97706]',
            3 => 'bg-[#d97706] dark:bg-[#f59e0b]',
            4 => 'bg-[#b45309] dark:bg-[#fbbf24]',
        ],
        default => [
            1 => 'bg-[#9be9a8] dark:bg-[#0e4429]',
            2 => 'bg-[#40c463] dark:bg-[#006d32]',
            3 => 'bg-[#30a14e] dark:bg-[#26a641]',
            4 => 'bg-[#216e39] dark:bg-[#39d353]',
        ],
    };

    $locale = app()->getLocale();
@endphp

<x-filament-widgets::widget class="fi-user-access-heatmap-widget">
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex min-w-0 items-center gap-2.5">
                <div
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400"
                >
                    <x-filament::icon icon="heroicon-o-fire" class="h-4 w-4" />
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="truncate text-sm font-bold tracking-tight text-gray-900 sm:text-base dark:text-white"
                        >
                            {{ trans_choice('filament-saas::default.dashboard.heatmap.total_in_year', $totalAccesses, ['count' => $totalAccesses, 'year' => $selectedYear]) }}
                        </span>
                        @if ($userRecord && (bool) $this->getWidgetConfig('show_user', true))
                            <span
                                class="truncate text-xs font-normal text-gray-500 dark:text-gray-400"
                            >
                                &bull; {{ $userRecord->name ?? $userRecord->email }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </x-slot>

        <x-slot name="description">
            @if ($selectedCell)
                @php
                    $cellValue = (int) (($cells[$selectedCell]['value'] ?? 0));
                    $selectedFormatted = \Carbon\CarbonImmutable::parse($selectedCell)
                        ->locale($locale)
                        ->translatedFormat($locale === 'pt_BR' ? 'd \d\e F \d\e Y' : 'F j, Y');
                @endphp
                <span
                    class="text-primary-600 dark:text-primary-400 inline-flex items-center gap-1.5 font-medium"
                >
                    <span class="bg-primary-500 inline-block h-1.5 w-1.5 rounded-full"></span>
                    {{ $selectedFormatted }}:
                    <strong>{{ trans_choice('filament-saas::default.dashboard.heatmap.access_count', $cellValue, ['count' => $cellValue]) }}</strong>
                    <button
                        type="button"
                        wire:click="selectCell('{{ $selectedCell }}')"
                        class="hover:text-primary-700 dark:hover:text-primary-300 ml-1.5 cursor-pointer text-xs font-normal underline"
                        title="{{ __('filament-saas::default.dashboard.heatmap.clear_selection') }}"
                    >
                        ({{ __('filament-saas::default.dashboard.heatmap.clear') }})
                    </button>
                </span>
            @else
                {{ __('filament-saas::default.dashboard.heatmap.description') }}
            @endif
        </x-slot>

        <x-slot name="afterHeader">
            <div
                class="ml-auto flex shrink-0 items-center gap-1.5 rounded-lg border border-gray-200/60 bg-gray-100 p-1 dark:border-white/10 dark:bg-gray-800/80"
            >
                @foreach ($years as $year)
                    @php
                        $isActive = $year === $selectedYear;
                        $yearCount = $yearTotals[$year] ?? 0;
                    @endphp
                    <button
                        type="button"
                        wire:click="setYear({{ $year }})"
                        @class([
                            'inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded-md transition-all cursor-pointer',
                            'bg-white dark:bg-gray-700 text-primary-600 dark:text-primary-400 shadow-xs font-semibold' => $isActive,
                            'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-200' => ! $isActive,
                        ])
                    >
                        <span>{{ $year }}</span>
                        <span
                            @class([
                                'text-[10px] px-1.5 py-0.2 rounded-full font-semibold',
                                'bg-primary-50 dark:bg-primary-950/60 text-primary-700 dark:text-primary-300' => $isActive,
                                'bg-gray-200/80 dark:bg-gray-800 text-gray-500 dark:text-gray-400' => ! $isActive,
                            ])
                        >
                            {{ $yearCount }}
                        </span>
                    </button>
                @endforeach
            </div>
        </x-slot>

        <div
            class="w-full pt-0"
            wire:loading.class="opacity-50 pointer-events-none transition-opacity"
        >
            <div class="w-full pt-0.5 pb-1">
                <div
                    class="fi-heatmap-grid"
                    style="
                        display: grid;
                        grid-template-columns: 32px repeat({{ $weeksCount }}, minmax(0, 1fr));
                        grid-template-rows: auto repeat(7, auto);
                        gap: clamp(1px, 0.25vw, 3px);
                        width: 100%;
                        user-select: none;
                    "
                >
                    {{-- Month labels on row 1 --}}
                    @foreach ($monthLabels as $week => $monthLabel)
                        <span
                            class="overflow-hidden text-[10px] leading-none font-semibold tracking-wider whitespace-nowrap text-gray-400 uppercase dark:text-gray-500"
                            style="grid-row: 1; grid-column: {{ $week + 2 }} / span 4;"
                            aria-hidden="true"
                        >
                            {{ ucfirst($monthLabel) }}
                        </span>
                    @endforeach

                    {{-- Weekday labels on column 1 --}}
                    @foreach ($weekdayLabels as $dayIndex => $weekdayLabel)
                        @if (! empty($weekdayLabel))
                            <span
                                class="flex items-center pr-1 text-[11px] leading-none font-medium text-gray-400 dark:text-gray-500"
                                style="grid-row: {{ $dayIndex + 2 }}; grid-column: 1;"
                                aria-hidden="true"
                            >
                                {{ ucfirst($weekdayLabel) }}
                            </span>
                        @endif
                    @endforeach

                    {{-- Calendar Cells --}}
                    @foreach ($columns as $weekIndex => $days)
                        @foreach ($days as $dayIndex => $cell)
                            @if ($cell)
                                @php
                                    $level = (int) $cell['level'];
                                    $key = (string) $cell['key'];
                                    $isSelected = $selectedCell === $key;
                                    $tooltipText = (string) $cell['tooltip'];
                                @endphp
                                <button
                                    type="button"
                                    wire:click="selectCell('{{ $key }}')"
                                    x-tooltip="{ content: @js($tooltipText), theme: $store.theme }"
                                    @class([
                                        'fi-heatmap-cell inline-block rounded-[3px] transition-all duration-150 cursor-pointer focus:outline-none',
                                        'fi-level-0 bg-[#ebedf0] dark:bg-[#161b22] border border-black/5 dark:border-white/5 hover:border-black/20 dark:hover:border-white/20' => $level === 0,
                                        $paletteClasses[1] ?? '' => $level === 1,
                                        $paletteClasses[2] ?? '' => $level === 2,
                                        $paletteClasses[3] ?? '' => $level === 3,
                                        $paletteClasses[4] ?? '' => $level === 4,
                                        'ring-2 ring-primary-500 ring-offset-1 dark:ring-offset-gray-900 z-10' => $isSelected,
                                        'hover:z-20' => ! $isSelected,
                                    ])
                                    style="
                                        grid-row: {{ $dayIndex + 2 }};
                                        grid-column: {{ $weekIndex + 2 }};
                                        width: 100%;
                                        aspect-ratio: 1 / 1;
                                    "
                                    aria-label="{{ $tooltipText }}"
                                ></button>
                            @endif
                        @endforeach
                    @endforeach
                </div>
            </div>

            @if ((bool) $this->getWidgetConfig('show_legend', true))
                <div
                    class="flex items-center justify-end gap-2 pt-1.5 pb-0 text-xs text-gray-400 dark:text-gray-500"
                >
                    <span>{{ $legendLessLabel }}</span>
                    <div class="flex items-center gap-1">
                        <span
                            class="inline-block h-3 w-3 rounded-[2.5px] border border-black/5 bg-[#ebedf0] dark:border-white/5 dark:bg-[#161b22]"
                            title="0"
                        ></span>
                        <span
                            class="inline-block h-3 w-3 rounded-[2.5px] {{ $paletteClasses[1] }}"
                            title="1-2"
                        ></span>
                        <span
                            class="inline-block h-3 w-3 rounded-[2.5px] {{ $paletteClasses[2] }}"
                            title="3-5"
                        ></span>
                        <span
                            class="inline-block h-3 w-3 rounded-[2.5px] {{ $paletteClasses[3] }}"
                            title="6-10"
                        ></span>
                        <span
                            class="inline-block h-3 w-3 rounded-[2.5px] {{ $paletteClasses[4] }}"
                            title="11+"
                        ></span>
                    </div>
                    <span>{{ $legendMoreLabel }}</span>
                </div>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
