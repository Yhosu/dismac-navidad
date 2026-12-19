<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <form wire:submit.prevent="search" class="grid grid-cols-1 gap-4 md:grid-cols-12 md:items-end">
                <div class="md:col-span-3">
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">
                        Archivo de Log @if($fileSizeFormatted) <span class="text-xs text-gray-500">({{ $fileSizeFormatted }})</span> @endif
                    </label>
                    <select wire:model.live="selectedFile"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        @foreach($this->getAvailableLogFiles() as $file)
                            <option value="{{ $file }}">{{ $file }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-5">
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">
                        Palabra(s) / Código de control / CI / Factura
                    </label>
                    <input type="text"
                           wire:model="query"
                           placeholder="Ej: 3761906 o CARLOS GUERRERO"
                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">
                        Últimas líneas
                    </label>
                    <select wire:model="limit"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="200">200</option>
                        <option value="500">500</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <x-filament::button type="submit" icon="heroicon-o-magnifying-glass" class="w-full">
                        Buscar
                    </x-filament::button>
                </div>
            </form>

            <div class="mt-3 flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                    <input type="checkbox" wire:model="matchAllWords" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                    <span>Buscar todas las palabras separadas por espacio (AND)</span>
                </label>
            </div>
        </div>

        @if($totalMatched > 0)
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                        Resultados: {{ count($results) }} mostrados de {{ $totalMatched }} coincidencias (más recientes primero)
                    </h3>
                </div>

                <div class="space-y-3">
                    @foreach($results as $item)
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-950">
                            <div class="mb-1 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                                <span class="font-mono font-semibold">Línea #{{ $item['line'] }}</span>
                                <button type="button"
                                        x-data="{ copied: false }"
                                        x-on:click="navigator.clipboard.writeText(@js($item['text'])); copied = true; setTimeout(() => copied = false, 1500)"
                                        class="rounded bg-gray-200 px-2 py-0.5 text-xs font-medium text-gray-700 hover:bg-gray-300 dark:bg-gray-800 dark:text-gray-200">
                                    <span x-show="!copied">Copiar línea</span>
                                    <span x-show="copied" x-cloak class="text-green-600">¡Copiado!</span>
                                </button>
                            </div>
                            <pre class="overflow-x-auto whitespace-pre-wrap break-all font-mono text-xs text-gray-800 dark:text-gray-200">{{ $item['text'] }}</pre>
                        </div>
                    @endforeach
                </div>
            </div>
        @elseif(trim($query) !== '')
            <div class="rounded-xl bg-white p-6 text-center text-sm text-gray-500 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-400 dark:ring-white/10">
                No se encontraron coincidencias para <strong>"{{ $query }}"</strong> en <strong>{{ $selectedFile }}</strong>.
            </div>
        @endif
    </div>
</x-filament-panels::page>
