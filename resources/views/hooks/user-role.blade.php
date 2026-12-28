@php
    $user = auth()->user();
    $role = $user && method_exists($user, 'roles') ? $user->roles->first()?->name : null;

    if ($role) {
        $translated = __($role);
        $role = $translated !== $role ? $translated : str($role)->replace('_', ' ')->title();
    }
@endphp

@if ($role)
    <div class="hidden items-center gap-x-3 px-3 py-2 text-sm font-medium transition lg:flex">
        <span
            @class([
                'rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset transition-all duration-300 shadow-sm',
                'bg-primary-50 text-primary-700 ring-primary-600/20 dark:bg-primary-500/10 dark:text-primary-400 dark:ring-primary-500/20',
                'hover:scale-105 hover:shadow-md cursor-default',
            ])
        >
            {{ $role }}
        </span>
    </div>
@endif
