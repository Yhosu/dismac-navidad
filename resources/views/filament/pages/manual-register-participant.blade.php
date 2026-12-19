<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                        Payload JSON (Register Participant)
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Puedes pegar el JSON directo, el formato <code>{"data": {...}}</code> o incluso la línea completa copiada de <code>laravel.log</code>.
                    </p>
                </div>
                <x-filament::button type="button" color="gray" size="sm" wire:click="loadSample">
                    Cargar ejemplo
                </x-filament::button>
            </div>

            <form wire:submit.prevent="submit" class="space-y-4">
                <textarea wire:model="jsonInput"
                          rows="16"
                          placeholder='{"name": "...", "ci_number": "...", ...}'
                          class="w-full rounded-lg border-gray-300 font-mono text-xs shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100"></textarea>

                <div class="flex justify-end">
                    <x-filament::button type="submit" icon="heroicon-o-paper-airplane">
                        Ejecutar Registro
                    </x-filament::button>
                </div>
            </form>
        </div>

        @if($responseJson !== null)
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <h3 class="mb-2 text-base font-semibold {{ $isSuccess ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                    {{ $isSuccess ? 'Respuesta Exitosa' : 'Error en el Registro' }}
                </h3>
                <pre class="overflow-x-auto whitespace-pre-wrap rounded-lg border border-gray-200 bg-gray-50 p-4 font-mono text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200">{{ $responseJson }}</pre>
            </div>
        @endif
    </div>
</x-filament-panels::page>
