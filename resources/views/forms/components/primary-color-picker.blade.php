@php
    $statePath = $getStatePath();
    $isDisabled = $isDisabled();
    $colors = $getColors();
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="{ state: $wire.$entangle('{{ $statePath }}') }"
        class="flex flex-wrap items-center gap-3 py-2"
        role="radiogroup"
        aria-label="{{ $getLabel() }}"
    >
        @foreach ($colors as $name => $color)
            @php
                $swatch = \A2Insights\FilamentSaas\Enhancements\Filament\Forms\Components\PrimaryColorPicker::swatchColor($color);
                $title = ucfirst((string) $name);
            @endphp
            <button
                type="button"
                role="radio"
                :aria-checked="(state === @js((string) $name)).toString()"
                title="{{ $title }}"
                aria-label="{{ $title }}"
                @if ($isDisabled)
                    disabled
                @else
                    x-on:click="state = @js((string) $name)"
                @endif
                :class="{
                    'ring-2 ring-gray-900 ring-offset-2 dark:ring-white dark:ring-offset-gray-900 scale-110': state === @js((string) $name),
                    'ring-1 ring-black/10 dark:ring-white/15 hover:scale-110': state !== @js((string) $name),
                }"
                class="h-6 w-6 cursor-pointer rounded-full transition-transform duration-150 focus:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                style="background-color: {{ $swatch }};"
            ></button>
        @endforeach
    </div>
</x-dynamic-component>
