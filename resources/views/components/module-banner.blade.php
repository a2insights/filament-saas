@props ([
    'title',
    'description',
    'subDescription' => null,
    'icon' => 'heroicon-o-information-circle',
    'gradient' => 'from-primary-600 to-primary-800',
    'lightGradient' => 'from-primary-500/10 to-transparent',
])

@php
    $bannerId = md5($title . $description);
@endphp

<div
    x-data="{ 
        isCollapsed: $persist(false).as('banner_collapsed_{{ $bannerId }}'),
        isMinimized: $persist(false).as('banner_minimized_{{ $bannerId }}')
    }"
    {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-2xl border mb-3 border-gray-200 dark:border-gray-700 bg-white/80 dark:bg-gray-900 backdrop-blur-xl shadow-md dark:shadow-gray-900/60 transition-all duration-300 hover:shadow-lg hover:-translate-y-0.5 group']) }}
    :class="isMinimized ? 'p-1.5 md:p-2' : 'p-3 md:p-4 md:px-5'"
>
    <!-- Faixa Lateral Vertical Dinâmica -->
    <div
        class="absolute top-0 left-0 w-2 h-full bg-gradient-to-b {{ $gradient }} transition-all duration-500 group-hover:w-3"
    ></div>

    <!-- Pattern de Fundo Geométrico -->
    <div
        class="pointer-events-none absolute inset-0 z-0 opacity-[0.03] dark:opacity-[0.05]"
        style="
            background-image: url('data:image/svg+xml,%3Csvg width=\&quot;20\&quot; height=\&quot;20\&quot; viewBox=\&quot;0 0 20 20\&quot; xmlns=\&quot;http://www.w3.org/2000/svg\&quot;%3E%3Cg fill=\&quot;%23000\&quot; fill-opacity=\&quot;1\&quot; fill-rule=\&quot;evenodd\&quot;%3E%3Ccircle cx=\&quot;3\&quot; cy=\&quot;3\&quot; r=\&quot;3\&quot;/%3E%3C/g%3E%3C/svg%3E');
        "
    ></div>

    <!-- Botão Minimizar/Expandir Geral -->
    <button
        @click="isMinimized = !isMinimized"
        class="hover:bg-primary-50 dark:hover:bg-primary-900/30 hover:text-primary-600 absolute top-3 right-3 z-20 rounded-lg bg-gray-100/50 p-1.5 text-gray-400 opacity-0 shadow-sm transition-all duration-300 group-hover:opacity-100 dark:bg-gray-800/50"
        :title="isMinimized ? 'Expandir Banner' : 'Minimizar Banner'"
    >
        <x-heroicon-o-chevron-up
            class="h-4 w-4 transition-transform duration-500"
            x-bind:class="isMinimized ? 'rotate-180' : ''"
        />
    </button>

    <div
        class="relative z-10 flex items-center"
        :class="isMinimized ? 'gap-3' : 'gap-4'"
    >
        <!-- Icon Container -->
        <div
            class="bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 shadow-primary-500/10 ring-primary-200 dark:ring-primary-700 shrink-0 transform rounded-2xl shadow-md ring-1 transition-all duration-500 group-hover:scale-105"
            :class="isMinimized ? 'p-2' : 'p-3 mr-1'"
        >
            <x-dynamic-component
                :component="$icon"
                x-bind:class="isMinimized ? 'w-4 h-4' : 'w-6 h-6'"
            />
        </div>

        <div class="min-w-0 flex-grow">
            <div class="flex flex-col gap-0">
                <div class="flex flex-col md:flex-row md:items-baseline">
                    <h3
                        class="shrink-0 font-black tracking-tight text-gray-900 uppercase transition-all duration-500 dark:text-white"
                        :class="isMinimized ? 'text-base' : 'text-lg'"
                    >
                        {{ $title }}
                    </h3>

                    <div
                        class="ml-2 grid shrink-0 transition-[grid-template-rows,opacity] duration-700 ease-[cubic-bezier(0.4,0,0.2,1)]"
                        :class="!isMinimized
                            ? 'grid-rows-[1fr] opacity-100'
                            : 'grid-rows-[0fr] opacity-0'"
                    >
                        <div class="flex h-full items-center gap-2 overflow-hidden">
                            <p class="truncate text-sm font-semibold text-gray-600 italic md:whitespace-normal dark:text-gray-400">
                                {{ $description }}
                            </p>

                            @if ($subDescription)
                                <button
                                    @click="isCollapsed = !isCollapsed"
                                    :class="isCollapsed
                                        ? 'text-gray-500 hover:text-primary-600'
                                        : 'text-primary-600'"
                                    class="hover:bg-primary-50 dark:hover:bg-primary-900/30 ml-2 inline-flex items-center rounded-md bg-gray-100/50 p-1 shadow-sm transition-colors dark:bg-gray-800/50"
                                >
                                    <x-heroicon-s-question-mark-circle class="h-4 w-4" />
                                </button>
                            @endif

                            @isset ($actions)
                                <div class="ml-auto inline-flex items-center pl-4">
                                    {{ $actions }}
                                </div>
                            @endisset
                        </div>
                    </div>
                </div>

                @if ($subDescription)
                    <div
                        class="grid transition-[grid-template-rows,opacity] duration-700 ease-[cubic-bezier(0.4,0,0.2,1)]"
                        :class="!isCollapsed && !isMinimized
                            ? 'grid-rows-[1fr] opacity-100 mt-1'
                            : 'grid-rows-[0fr] opacity-0 mt-0'"
                    >
                        <div class="overflow-hidden">
                            <p class="max-w-4xl text-xs leading-relaxed text-gray-500 italic dark:text-gray-500">
                                {!! $subDescription !!}
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div
            x-show="!isMinimized"
            x-cloak
        >
            @if (isset($footer))
                <div
                    class="hidden shrink-0 border-l border-gray-200 pl-5 sm:block dark:border-gray-700"
                >
                    {{ $footer }}
                </div>
            @endif
        </div>
    </div>
</div>
