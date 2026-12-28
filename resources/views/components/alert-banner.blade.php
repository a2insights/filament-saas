@props ([
    'id',
    'type' => 'danger', // danger, warning, success, info
    'title',
    'description' => null,
    'badge' => null,
    'icon' => 'heroicon-s-exclamation-triangle',
    'actions' => null, // Blade slot for buttons
    'collapsible' => true,
    'forceShow' => false,
])

@php
    $user = auth()->user();
    $showGlobally = $user->preferences?->show_alerts_globally ?? true;
    $isCollapsed = in_array($id, $user->preferences?->collapsed_alerts ?? []);

    $colors = match ($type) {
        'danger' => [
            'bg' => 'from-red-700 via-red-600 to-red-700',
            'border' => 'border-red-300',
            'badge_bg' => 'bg-white/20',
            'text_secondary' => 'text-red-100',
            'icon_wrapper' => 'bg-white/20',
        ],
        'warning' => [
            'bg' => 'from-amber-600 via-amber-500 to-amber-600',
            'border' => 'border-amber-300',
            'badge_bg' => 'bg-black/10',
            'text_secondary' => 'text-amber-50',
            'icon_wrapper' => 'bg-black/10',
        ],
        'success' => [
            'bg' => 'from-emerald-700 via-emerald-600 to-emerald-700',
            'border' => 'border-emerald-300',
            'badge_bg' => 'bg-white/20',
            'text_secondary' => 'text-emerald-50',
            'icon_wrapper' => 'bg-white/20',
        ],
        'info' => [
            'bg' => 'from-blue-700 via-blue-600 to-blue-700',
            'border' => 'border-blue-300',
            'badge_bg' => 'bg-white/20',
            'text_secondary' => 'text-blue-50',
            'icon_wrapper' => 'bg-white/20',
        ],
        default => [
            'bg' => 'from-gray-700 via-gray-600 to-gray-700',
            'border' => 'border-gray-300',
            'badge_bg' => 'bg-white/20',
            'text_secondary' => 'text-gray-100',
            'icon_wrapper' => 'bg-white/20',
        ]
    };
@endphp

<div
    class="mt-3"
    x-data="{ 
        id: '{{ $id }}',
        isOpen: {{ $isCollapsed ? 'false' : 'true' }}, 
        isVisibleGlobally: {{ $showGlobally ? 'true' : 'false' }},
        toggleCollapse() {
            if (!{{ $collapsible ? 'true' : 'false' }}) return;
            this.isOpen = !this.isOpen;
            this.sync({ toggle_collapse_alert: this.id, is_collapsed: !this.isOpen });
        },
        sync(data, reload = false) {
            fetch('{{ route('user-preferences.update') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(data)
            }).then(() => { if(reload) window.location.reload(); });
        }
     }"
    x-show="isVisibleGlobally || {{ $forceShow ? 'true' : 'false' }}"
    x-collapse
    x-on:toggle-global-alerts.window="isVisibleGlobally = $event.detail.state"
    x-transition:leave="transition ease-in duration-300"
    x-transition:leave-start="opacity-100 scale-100"
    x-transition:leave-end="opacity-0 scale-95"
    id="alert-{{ $id }}"
>
    <div class="relative overflow-hidden rounded-xl shadow-2xl border {{ $colors['border'] }}">
        <!-- Background -->
        <div class="absolute inset-0 bg-gradient-to-r {{ $colors['bg'] }} opacity-95"></div>

        <div class="relative p-6 text-left text-white">
            <!-- Header -->
            <div
                class="flex items-start justify-between gap-6 {{ $collapsible ? 'cursor-pointer select-none' : '' }}"
                @if ($collapsible) @click="toggleCollapse()" @endif
            >
                <div class="flex items-start gap-4">
                    <div
                        class="flex items-center justify-center w-12 h-12 rounded-full {{ $colors['icon_wrapper'] }} backdrop-blur shrink-0"
                    >
                        @svg ($icon, 'w-7 h-7 text-white')
                    </div>

                    <div>
                        <div class="flex items-center gap-3">
                            @if ($badge)
                                <span
                                    class="inline-flex items-center px-3 py-1 text-xs font-semibold tracking-wider uppercase {{ $colors['badge_bg'] }} rounded-full backdrop-blur"
                                >
                                    {{ $badge }}
                                </span>
                            @endif

                            <template x-if="!isOpen">
                                <span class="max-w-[300px] truncate text-sm font-medium opacity-80">
                                    {{ Str::limit(strip_tags($description), 60) }}
                                </span>
                            </template>
                        </div>

                        <h2 class="mt-2 text-xl leading-tight font-bold">{!! $title !!}</h2>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center gap-2">
                    @if ($collapsible)
                        <div class="rounded-lg p-2 transition-colors hover:bg-white/10">
                            <x-heroicon-m-chevron-down
                                class="h-5 w-5 transition-transform duration-300"
                                x-bind:class="{ 'rotate-180': isOpen }"
                            />
                        </div>
                    @endif
                </div>
            </div>

            <!-- Collapsible Content -->
            <div
                x-show="isOpen"
                x-collapse.duration.500ms
            >
                <div class="mt-4 border-t border-white/10 pt-4">
                    <div
                        class="text-base {{ $colors['text_secondary'] }} leading-relaxed max-w-4xl prose dark:prose-invert prose-white prose-sm"
                    >
                        {!! $description !!}
                    </div>

                    @if ($slot->isNotEmpty() || $actions)
                        <div class="mt-5 flex items-center gap-4">{{ $slot }} {{ $actions }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
