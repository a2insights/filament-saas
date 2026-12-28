@props ([
    'label' => null,
    'value' => null,
    'copyValue' => null,
    'style' => 'list', // 'list' | 'card'
    'truncate' => true,
    'textClass' => null,
    'emptyValue' => '—',
])

@php
    $copyContent = $copyValue ?? $value;
    $isCard = $style === 'card';
    $displayValue = filled($value) ? $value : ($emptyValue ?? '—');
    $hasTextColor = filled($textClass) || ($attributes->has('class') && preg_match('/(?:^|\s)(?:dark:)?text-/', (string) $attributes->get('class')));
    $textColorClass = $hasTextColor ? ($textClass ?? '') : 'text-gray-900 dark:text-white';
@endphp

<div
    {{ $attributes->class([
        'group relative',
        'bg-gray-50 dark:bg-gray-800/50 p-4 rounded-lg border border-gray-100 dark:border-gray-700' => $isCard,
        'flex items-start gap-3' => !$isCard,
    ]) }}
    x-data="{
        copied: false,
        copyToClipboard(text) {
            if (typeof $clipboard !== 'undefined') {
                $clipboard(text);
            } else {
                window.navigator.clipboard.writeText(text);
            }
            this.copied = true;
            setTimeout(() => (this.copied = false), 2000);
        },
    }"
>
    @if ((!$isCard) && isset($icon))
        <div
            class="group-hover:text-primary-600 mt-1 rounded-md bg-white p-1.5 text-gray-500 shadow-sm transition-colors dark:bg-gray-700 dark:text-gray-400"
        >
            {{ $icon }}
        </div>
    @endif

    <div class="w-full overflow-hidden">
        @if (filled($label))
            <p
                class="{{ !$attributes->has('class') || !str_contains($attributes->get('class'), 'text-') ? 'text-gray-500 dark:text-gray-400' : 'opacity-70' }} text-xs font-medium uppercase tracking-wider mb-1"
            >
                {{ $label }}
            </p>
        @endif

        <div
            class="{{ $isCard ? 'text-lg font-mono font-semibold' : 'text-sm font-medium' }} {{ $textColorClass }} flex items-center gap-2 w-full"
        >
            <span
                class="{{ $truncate ? 'truncate' : 'break-words whitespace-normal' }} {{ $textColorClass }}"
                data-layout-entry-value
            >
                {{ $slot->isEmpty() ? $displayValue : $slot }}
            </span>

            @if ($copyContent && $copyContent !== '—')
                <button
                    @click.prevent="copyToClipboard(@js($copyContent))"
                    class="hover:text-primary-600 invisible shrink-0 p-1 text-gray-400 transition-colors duration-200 group-hover:visible print:hidden"
                    title="{{ filled($label) ? 'Copiar ' . $label : 'Copiar' }}"
                >
                    <div x-show="!copied">
                        <x-heroicon-o-clipboard class="h-4 w-4" />
                    </div>
                    <div
                        x-show="copied"
                        style="display: none"
                    >
                        <x-heroicon-o-check class="h-4 w-4 text-green-500" />
                    </div>
                </button>
            @endif
        </div>
    </div>
</div>
