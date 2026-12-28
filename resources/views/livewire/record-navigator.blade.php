<div class="space-y-4">
    <div>
        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Buscar registro..."
            class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-white/10 dark:bg-gray-900 dark:text-white"
        />
    </div>

    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-white/10">
        <table class="w-full divide-y divide-gray-200 text-left text-sm dark:divide-white/10">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr>
                    @foreach ($columns as $column => $label)
                        <th class="px-3 py-2 font-semibold text-gray-700 dark:text-gray-200">
                            {{ $label }}
                        </th>
                    @endforeach
                    <th class="px-3 py-2 text-right font-semibold text-gray-700 dark:text-gray-200">
                        Ação
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                @forelse ($records as $item)
                    @php
                        $isCurrent = (string) $item->getKey() === (string) $recordId;
                        $url = $this->getRecordUrl($item);
                    @endphp
                    <tr @class([
                        'transition-colors hover:bg-gray-50 dark:hover:bg-white/5',
                        'bg-primary-50/70 dark:bg-primary-500/10' => $isCurrent,
                    ])>
                        @foreach ($columns as $column => $label)
                            <td class="px-3 py-2 text-gray-800 dark:text-gray-200">
                                {{ data_get($item, $column) ?? '—' }}
                            </td>
                        @endforeach
                        <td class="px-3 py-2 text-right">
                            @if ($isCurrent)
                                <span class="rounded-full bg-primary-100 px-2 py-0.5 text-xs font-semibold text-primary-700 dark:bg-primary-500/20 dark:text-primary-300">
                                    Atual
                                </span>
                            @elseif ($url)
                                <a
                                    href="{{ $url }}"
                                    class="text-xs font-semibold text-primary-600 hover:underline dark:text-primary-400"
                                >
                                    Abrir
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) + 1 }}" class="px-3 py-6 text-center text-gray-500 dark:text-gray-400">
                            Nenhum registro encontrado.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $records->links() }}
    </div>
</div>
