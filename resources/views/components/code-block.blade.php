@props ([
    'title' => null,
    'language' => 'json',
    'code' => '',
])

<div class="my-4 w-full overflow-hidden rounded-lg border border-gray-700 bg-gray-900 shadow-lg">
    <!-- Toolbar -->
    <div class="flex items-center justify-between border-b border-gray-700 bg-gray-800 px-4 py-2">
        <div class="flex items-center gap-2">
            <div class="flex gap-1.5">
                <div class="h-3 w-3 rounded-full bg-red-500"></div>
                <div class="h-3 w-3 rounded-full bg-yellow-500"></div>
                <div class="h-3 w-3 rounded-full bg-green-500"></div>
            </div>
            @if ($title)
                <span class="ml-3 font-mono text-xs text-gray-400">{{ $title }}</span>
            @endif
        </div>
        <div class="flex items-center gap-2">
            @if ($language)
                <span class="text-xs font-medium text-gray-500 uppercase">{{ $language }}</span>
            @endif

            <button
                x-data="{ copied: false }"
                x-on:click="
                    window.navigator.clipboard.writeText($refs.codeContent.innerText);
                    copied = true;
                    setTimeout(() => (copied = false), 2000);
                "
                class="rounded p-1.5 text-gray-400 transition-colors hover:bg-gray-700 hover:text-white"
                title="Copiar código"
            >
                <template x-if="!copied">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                </template>
                <template x-if="copied">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                </template>
            </button>
        </div>
    </div>

    <!-- Code Content -->
    <div class="group relative">
        <pre
            class="overflow-x-auto p-4 font-mono text-sm leading-relaxed text-gray-300"
            style="tab-size: 2"
            x-ref="codeContent"
        ><code>{!! $code !!}</code></pre>
    </div>
</div>
