@php
    $user = filament()->auth()->user();
    $userName = $user ? filament()->getUserName($user) : '';
    $avatarUrl = $user && filled($user->avatar_url ?? null) ? filament()->getUserAvatarUrl($user) : null;
    $initials = collect(preg_split('/\s+/', trim($userName)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: mb_strtoupper(mb_substr($userName, 0, 1));
@endphp

<x-filament-widgets::widget class="fi-account-widget">
    <div class="relative h-full overflow-hidden rounded-xl bg-gradient-to-r from-white via-white to-primary-50/70 shadow-sm ring-1 ring-gray-950/5 dark:from-gray-900 dark:via-gray-900 dark:to-primary-950/40 dark:ring-white/10">
        <div class="pointer-events-none absolute -right-10 -top-16 h-44 w-44 rounded-full bg-primary-500/10 blur-2xl dark:bg-primary-400/10"></div>
        <div class="pointer-events-none absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-primary-500 via-indigo-500 to-violet-500"></div>

        <div class="relative flex h-full items-center gap-3.5 px-4 py-4 sm:gap-4 sm:px-6">
            <div class="relative shrink-0">
                <div class="rounded-full bg-gradient-to-br from-primary-500 via-indigo-500 to-violet-600 p-[2px] shadow-md shadow-primary-500/20">
                    @if ($avatarUrl)
                        <img
                            src="{{ $avatarUrl }}"
                            alt="{{ __('filament-saas::default.dashboard.account.avatar_alt', ['name' => $userName]) }}"
                            loading="lazy"
                            class="h-14 w-14 rounded-full border-2 border-white object-cover dark:border-gray-900"
                        />
                    @else
                        <div class="flex h-14 w-14 items-center justify-center rounded-full border-2 border-white bg-gradient-to-br from-primary-500 via-indigo-500 to-violet-600 text-lg font-bold text-white dark:border-gray-900">
                            {{ $initials }}
                        </div>
                    @endif
                </div>

                <span class="absolute -bottom-0.5 -right-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-white dark:bg-gray-900">
                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-white dark:ring-gray-900"></span>
                </span>
            </div>

            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-semibold uppercase tracking-[0.16em] text-primary-600 dark:text-primary-400">
                        {{ __('filament-saas::default.dashboard.account.welcome') }}
                    </span>
                    <span class="hidden h-1 w-1 rounded-full bg-gray-300 sm:block dark:bg-gray-600"></span>
                    <span class="hidden items-center gap-1.5 text-[10px] font-medium text-gray-500 sm:flex dark:text-gray-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        {{ __('filament-saas::default.dashboard.account.active_session') }}
                    </span>
                </div>

                <h2 class="mt-0.5 truncate text-lg font-bold leading-tight tracking-tight text-gray-950 dark:text-white">
                    {{ $userName }}
                </h2>

                @if ($user && filled($user->email ?? null))
                    <p class="mt-0.5 hidden truncate text-xs text-gray-500 sm:block dark:text-gray-400">
                        {{ $user->email }}
                    </p>
                @endif
            </div>

            <form
                action="{{ filament()->getLogoutUrl() }}"
                method="post"
                class="shrink-0"
            >
                @csrf

                <x-filament::button
                    color="gray"
                    icon="heroicon-m-arrow-left-on-rectangle"
                    outlined
                    size="sm"
                    tag="button"
                    type="submit"
                >
                    {{ __('filament-saas::default.dashboard.account.logout') }}
                </x-filament::button>
            </form>
        </div>
    </div>
</x-filament-widgets::widget>
