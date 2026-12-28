@php
    $name = (string) ($this->name ?? $this->getWidgetConfig('name', config('app.name', 'Application')));
    $version = $this->version ?? $this->getWidgetConfig('version');
    $description = $this->description ?? $this->getWidgetConfig('description');
    $icon = (string) ($this->icon ?? ($this->getWidgetConfig('icon') ?: 'heroicon-o-sparkles'));
    $docsLabel = (string) ($this->docsLabel ?? ($this->getWidgetConfig('docs_label') ?: __('filament-saas::default.dashboard.app_info.docs')));
    $docsUrl = $this->docsUrl ?? $this->getWidgetConfig('docs_url');
    $supportLabel = (string) ($this->supportLabel ?? ($this->getWidgetConfig('support_label') ?: __('filament-saas::default.dashboard.app_info.support')));
    $supportUrl = $this->supportUrl ?? $this->getWidgetConfig('support_url');
@endphp

<x-filament-widgets::widget class="fi-app-info-widget">
    <div
        class="@container relative h-full overflow-hidden rounded-xl bg-gradient-to-br from-primary-500 via-primary-600 to-primary-700 shadow-lg shadow-primary-600/20 ring-1 ring-primary-500/30 dark:from-primary-700 dark:via-primary-800 dark:to-primary-950 dark:shadow-black/30 dark:ring-white/10"
    >
        <div
            class="pointer-events-none absolute -top-20 -right-10 h-52 w-52 rounded-full border-[26px] border-white/10"
        ></div>
        <div
            class="pointer-events-none absolute -bottom-16 left-1/4 h-44 w-44 rounded-full bg-white/15 blur-3xl"
        ></div>
        <div
            class="pointer-events-none absolute top-1/2 -left-10 h-32 w-32 -translate-y-1/2 rounded-full bg-primary-300/20 blur-2xl"
        ></div>

        <div
            class="relative flex h-full flex-row items-center gap-3 px-4 py-4 @max-[620px]:flex-col @max-[620px]:items-start @max-[620px]:justify-center @max-[620px]:gap-2.5 @max-[620px]:py-3.5 sm:gap-5 sm:px-6"
        >
            <div class="flex min-w-0 flex-1 items-center gap-3 sm:gap-3.5">
                <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25 backdrop-blur-sm ring-inset sm:h-12 sm:w-12"
                >
                    <x-filament::icon
                        :icon="$icon"
                        class="h-5 w-5 text-white sm:h-6 sm:w-6"
                    />
                </div>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <h2
                            class="truncate text-base leading-tight font-bold tracking-tight text-white"
                        >
                            {{ $name }}
                        </h2>

                        @if (filled($version))
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-2 py-0.5 text-[10px] leading-none font-semibold text-white ring-1 ring-white/25 ring-inset"
                            >
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-300"></span>
                                {{ $version }}
                            </span>
                        @endif
                    </div>

                    @if (filled($description))
                        <p class="mt-1 truncate text-[11px] font-medium text-white/80 sm:text-xs">
                            {{ $description }}
                        </p>
                    @endif
                </div>
            </div>

            @if (filled($docsUrl) || filled($supportUrl))
                <div class="flex shrink-0 items-center gap-2">
                    @if (filled($docsUrl))
                        <a
                            href="{{ $docsUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="{{ $docsLabel }}"
                            class="text-primary-700 hover:bg-primary-50 focus-visible:ring-offset-primary-600 inline-flex h-8 items-center gap-1.5 rounded-lg bg-white px-2.5 text-[11px] font-semibold shadow-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 sm:text-xs"
                        >
                            <x-filament::icon
                                icon="heroicon-m-book-open"
                                class="h-4 w-4 shrink-0"
                            />
                            <span>{{ $docsLabel }}</span>
                        </a>
                    @endif

                    @if (filled($supportUrl))
                        <a
                            href="{{ $supportUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="{{ $supportLabel }}"
                            class="focus-visible:ring-offset-primary-600 inline-flex h-8 items-center gap-1.5 rounded-lg bg-white/10 px-2.5 text-[11px] font-semibold text-white ring-1 ring-white/25 backdrop-blur-sm transition ring-inset hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 sm:text-xs"
                        >
                            <x-filament::icon
                                icon="heroicon-m-lifebuoy"
                                class="h-4 w-4 shrink-0"
                            />
                            <span>{{ $supportLabel }}</span>
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-filament-widgets::widget>
