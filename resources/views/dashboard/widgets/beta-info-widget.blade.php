@php
    $title = (string) ($this->title ?? $this->getWidgetConfig('title', __('filament-saas::default.dashboard.beta_info.default_title', ['app' => config('app.name', 'App')])));
    $version = $this->version ?? $this->getWidgetConfig('version');
    $description = (string) ($this->description ?? $this->getWidgetConfig('description', __('filament-saas::default.dashboard.beta_info.default_description')));
    $icon = (string) ($this->icon ?? ($this->getWidgetConfig('icon') ?: 'heroicon-o-rocket-launch'));
    $showActiveBadge = (bool) ($this->showActiveBadge ?? $this->getWidgetConfig('show_active_badge', true));
    $activeBadgeLabel = (string) ($this->activeBadgeLabel ?? ($this->getWidgetConfig('active_badge_label') ?: __('filament-saas::default.dashboard.beta_info.active')));
    $showButton = (bool) ($this->showButton ?? $this->getWidgetConfig('show_button', true));
    $linkText = (string) ($this->linkText ?? ($this->getWidgetConfig('link_text') ?: __('filament-saas::default.dashboard.beta_info.default_link_text')));
    $linkUrl = $this->linkUrl ?? $this->getWidgetConfig('link_url');
@endphp

<x-filament-widgets::widget class="fi-beta-info-widget">
    <div
        class="relative overflow-hidden rounded-xl border border-primary-500/20 bg-gradient-to-br from-primary-50/70 via-white/90 to-primary-100/50 p-3.5 shadow-xs backdrop-blur-xs transition-all sm:p-4 dark:border-primary-400/20 dark:from-primary-950/40 dark:via-gray-900/90 dark:to-primary-900/30"
    >
        {{-- Accent stripe on left --}}
        <div
            class="absolute top-0 bottom-0 left-0 w-1.5 bg-gradient-to-b from-primary-400 via-primary-500 to-primary-700"
        ></div>

        <div class="flex items-center justify-between gap-3 pl-2 sm:gap-4">
            <div class="flex min-w-0 items-center gap-3">
                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-tr from-primary-600 to-primary-500 text-white shadow-sm shadow-primary-500/25 sm:h-10 sm:w-10"
                >
                    <x-filament::icon :icon="$icon" class="h-5 w-5" />
                </div>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3
                            class="truncate text-sm font-bold tracking-tight text-gray-900 sm:text-base dark:text-white"
                        >
                            {{ $title }}
                        </h3>

                        @if (filled($version))
                            <span
                                class="inline-flex items-center rounded-full border border-primary-200/60 bg-primary-50 px-2 py-0.5 text-[10px] font-semibold text-primary-700 dark:border-primary-800/40 dark:bg-primary-950/60 dark:text-primary-300"
                            >
                                {{ $version }}
                            </span>
                        @endif

                        @if ($showActiveBadge)
                            <span
                                class="inline-flex items-center rounded-full border border-emerald-200/60 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:border-emerald-800/40 dark:bg-emerald-950/60 dark:text-emerald-300"
                            >
                                {{ $activeBadgeLabel }}
                            </span>
                        @endif
                    </div>

                    @if (filled($description))
                        <p class="mt-0.5 line-clamp-1 text-xs text-gray-600 sm:text-sm dark:text-gray-300">
                            {{ $description }}
                        </p>
                    @endif
                </div>
            </div>

            @if ($showButton && filled($linkUrl))
                <div class="flex shrink-0 items-center gap-2">
                    <a
                        href="{{ $linkUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200/80 bg-white/90 px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-2xs transition-colors hover:bg-white dark:border-white/10 dark:bg-gray-800/90 dark:text-gray-200 dark:hover:bg-gray-800"
                    >
                        <x-filament::icon
                            icon="heroicon-o-book-open"
                            class="h-3.5 w-3.5 text-primary-600 dark:text-primary-400"
                        />
                        <span class="hidden sm:inline">{{ $linkText }}</span>
                    </a>
                </div>
            @endif
        </div>
    </div>
</x-filament-widgets::widget>
