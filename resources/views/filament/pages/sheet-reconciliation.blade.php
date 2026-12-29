<x-filament-panels::page>
    <style>
        .sr-wrap { display: flex; flex-direction: column; gap: 0.75rem; max-width: 100%; overflow-x: hidden; }
        .sr-card {
            box-sizing: border-box;
            width: 100%;
            max-width: 100%;
            overflow: hidden;
            background: #18181b;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 0.65rem;
            padding: 0.75rem 0.85rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.25);
        }
        @media (min-width: 640px) {
            .sr-wrap { gap: 1rem; }
            .sr-card { padding: 1rem 1.25rem; }
        }
        .sr-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 0.65rem;
        }
        .sr-title { font-size: 0.86rem; font-weight: 600; color: #f4f4f5; margin: 0; }
        .sr-sub { font-size: 0.7rem; color: #a1a1aa; margin: 0.15rem 0 0 0; line-height: 1.3; }
        .sr-date-pill {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 0.4rem;
            padding: 0.25rem 0.55rem;
            font-size: 0.72rem;
            color: #e4e4e7;
        }
        .sr-upload-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            box-sizing: border-box;
            width: 100%;
            padding: 0.55rem 0.85rem;
            border-radius: 0.5rem;
            background: rgba(226, 35, 25, 0.15);
            border: 1px dashed rgba(226, 35, 25, 0.6);
            color: #fca5a5;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
        }
        .sr-status-box {
            margin-top: 0.6rem;
            background: rgba(59, 130, 246, 0.14);
            border: 1px solid rgba(59, 130, 246, 0.35);
            color: #bfdbfe;
            border-radius: 0.45rem;
            padding: 0.45rem 0.7rem;
            font-size: 0.72rem;
        }
        .sr-summary-bar {
            margin-top: 0.7rem;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 0.45rem;
            padding: 0.5rem 0.7rem;
            font-size: 0.72rem;
            color: #e4e4e7;
        }
        .sr-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; }
        .sr-row-list { display: flex; flex-direction: column; gap: 0.45rem; }
        .sr-row-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.09);
            border-radius: 0.5rem;
            padding: 0.5rem 0.65rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }
        .sr-row-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.4rem;
        }
        .sr-row-fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.35rem;
        }
        .sr-row-fields .sr-field-prize { grid-column: span 2 / span 2; }
        @media (min-width: 640px) {
            .sr-row-fields { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .sr-row-fields .sr-field-prize { grid-column: span 1 / span 1; }
        }
        .sr-field-label { display: block; font-size: 0.64rem; color: #a1a1aa; margin-bottom: 0.15rem; }
        .sr-input {
            box-sizing: border-box;
            width: 100%;
            background: #09090b;
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 0.35rem;
            color: #f4f4f5;
            padding: 0.3rem 0.45rem;
            font-size: 0.74rem;
        }
        .sr-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
        .sr-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.12rem 0.45rem;
            border-radius: 9999px;
            font-size: 0.66rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .sr-badge-green { background: rgba(34, 197, 94, 0.18); color: #86efac; border: 1px solid rgba(34, 197, 94, 0.35); }
        .sr-badge-blue { background: rgba(59, 130, 246, 0.18); color: #93c5fd; border: 1px solid rgba(59, 130, 246, 0.35); }
        .sr-badge-amber { background: rgba(245, 158, 11, 0.18); color: #fcd34d; border: 1px solid rgba(245, 158, 11, 0.35); }
        .sr-badge-red { background: rgba(239, 68, 68, 0.18); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.35); }
        .sr-msg { font-size: 0.7rem; color: #cbd5e1; line-height: 1.25; word-break: break-word; }
        .sr-remove { background: transparent; border: none; color: #f87171; cursor: pointer; font-size: 0.9rem; padding: 0.15rem 0.35rem; }
        .sr-empty { text-align: center; padding: 1.25rem; color: #71717a; font-size: 0.82rem; }
        .sr-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
            margin-top: 0.5rem;
            margin-bottom: 0.65rem;
        }
        .sr-tab {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.32rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 600;
            white-space: nowrap;
            cursor: pointer;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.05);
            color: #d4d4d8;
            transition: all 0.15s ease;
        }
        .sr-tab-active {
            background: #e22319;
            border-color: #e22319;
            color: #ffffff;
        }
        .sr-tab-count {
            background: rgba(0, 0, 0, 0.28);
            padding: 0.1rem 0.45rem;
            border-radius: 9999px;
            font-size: 0.7rem;
        }
        .sr-item-list { display: flex; flex-direction: column; gap: 0.65rem; margin-top: 0.75rem; }
        .sr-item-card {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 0.9rem;
            border-radius: 0.55rem;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.09);
        }
        .sr-item-meta { display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.8rem; color: #e4e4e7; }
    </style>

    <div class="sr-wrap" x-data="sheetScanner()">
        {{-- BLOQUE 1: Subir foto --}}
        <div class="sr-card">
            <div class="sr-header">
                <div>
                    <h3 class="sr-title">1. Subir foto de hoja de activación</h3>
                    <p class="sr-sub">Lee automáticamente la fecha (diciembre 2026) y verifica cada factura contra el sistema.</p>
                </div>

                @if($activationDate)
                    <div class="sr-date-pill" style="display: flex; align-items: center; gap: 0.45rem;">
                        <span>Fecha hoja:</span>
                        <input type="date"
                               wire:model.live="activationDate"
                               style="background: transparent; border: none; color: #f4f4f5; font-family: ui-monospace, monospace; font-weight: 700; font-size: 0.82rem; padding: 0;" />
                    </div>
                @endif
            </div>

            @if($this->hasGeminiKey())
                <label class="sr-upload-btn">
                    <span>📷 Tomar o subir foto de la hoja</span>
                    <input type="file"
                           accept="image/*"
                           capture="environment"
                           wire:model="photo"
                           style="display: none;" />
                </label>

                <div wire:loading wire:target="photo" class="sr-status-box">
                    Analizando imagen...
                </div>
            @else
                <label class="sr-upload-btn">
                    <span>📷 Tomar o subir foto de la hoja</span>
                    <input type="file"
                           accept="image/*"
                           capture="environment"
                           x-on:change="handleFile($event)"
                           style="display: none;" />
                </label>

                <div x-show="statusText" class="sr-status-box">
                    <span x-text="statusText"></span>
                </div>
            @endif
        </div>

        {{-- BLOQUE 2: Resultado directo por N° de Factura --}}
        <div class="sr-card">
            <div class="sr-header">
                <h3 class="sr-title">2. Resultado por N° de Factura</h3>
                <div class="sr-actions">
                    <x-filament::button type="button" size="sm" color="primary" wire:click="verifyCurrentSheet" icon="heroicon-o-magnifying-glass-circle">
                        Re-verificar
                    </x-filament::button>
                </div>
            </div>

            <div class="sr-row-list">
                @forelse($currentRows as $idx => $row)
                    <div class="sr-row-card" x-data="{ editing: false }" style="padding: 0.42rem 0.6rem; gap: 0.25rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.35rem; flex-wrap: wrap;">
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; font-size: 0.74rem; color: #f4f4f5;">
                                <span style="color: #71717a; font-weight: 700;">#{{ $idx + 1 }}</span>
                                <strong class="sr-mono">{{ $row['invoice_number'] ?: '-' }}</strong>
                                <span style="color: #52525b;">|</span>
                                <span class="sr-mono" style="color: #d4d4d8;">CI {{ $row['ci_number'] ?: '-' }}</span>
                                @if(($row['match_status'] ?? null) === 'delivered')
                                    <span class="sr-badge sr-badge-green">Entregado</span>
                                @elseif(($row['match_status'] ?? null) === 'delivered_other_branch')
                                    <span class="sr-badge sr-badge-blue">Otra sucursal</span>
                                @elseif(($row['match_status'] ?? null) === 'pending_delivery')
                                    <span class="sr-badge sr-badge-amber">Sin entregar</span>
                                @elseif(($row['match_status'] ?? null) === 'not_found')
                                    <span class="sr-badge sr-badge-red">No encontrado</span>
                                @endif
                                @if(!empty($row['control_code']))
                                    <span class="sr-mono" style="font-size: 0.66rem; color: #94a3b8;">Cód: {{ $row['control_code'] }}</span>
                                @endif
                            </div>

                            <div style="display: flex; align-items: center; gap: 0.2rem;">
                                <button type="button" x-on:click="editing = !editing" title="Editar fila"
                                        style="background: transparent; border: none; color: #94a3b8; cursor: pointer; font-size: 0.75rem; padding: 0.1rem 0.25rem;">✎</button>
                                <button type="button" wire:click="removeRow({{ $idx }})" class="sr-remove" title="Quitar fila" style="font-size: 0.75rem; padding: 0.1rem 0.25rem;">✕</button>
                            </div>
                        </div>

                        <div class="sr-msg" style="font-size: 0.68rem; color: #a1a1aa;">
                            @if(!empty($row['sphere_color']) || !empty($row['prize_label']))
                                <span style="color: #e4e4e7;">{{ trim(($row['sphere_color'] ?? '').' '.($row['prize_label'] ?? '')) }}</span>
                            @endif
                            @if(!empty($row['match_message']))
                                <span> &middot; {{ $row['match_message'] }}</span>
                            @endif
                        </div>

                        <div x-show="editing" x-cloak class="sr-row-fields" style="margin-top: 0.3rem;">
                            <div>
                                <label class="sr-field-label">N° Factura</label>
                                <input type="text" wire:model="currentRows.{{ $idx }}.invoice_number" class="sr-input sr-mono" />
                            </div>
                            <div>
                                <label class="sr-field-label">C.I.</label>
                                <input type="text" wire:model="currentRows.{{ $idx }}.ci_number" class="sr-input sr-mono" />
                            </div>
                            <div class="sr-field-prize">
                                <label class="sr-field-label">Premio hoja</label>
                                <input type="text" wire:model="currentRows.{{ $idx }}.prize_label" class="sr-input" />
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="sr-empty">Sube la foto de una hoja para ver el resultado automáticamente.</div>
                @endforelse
            </div>

            @if($lastSheetSummary)
                <div class="sr-summary-bar">
                    <strong>Hoja {{ $lastSheetSummary['activation_date'] }}:</strong>
                    Total: <strong>{{ $lastSheetSummary['total'] }}</strong> &nbsp;|&nbsp;
                    <span style="color: #86efac;">Entregados: <strong>{{ $lastSheetSummary['delivered'] }}</strong></span> &nbsp;|&nbsp;
                    <span style="color: #fcd34d;">Sin entregar: <strong>{{ $lastSheetSummary['pending_delivery'] }}</strong></span> &nbsp;|&nbsp;
                    <span style="color: #fca5a5;">No encontrados: <strong>{{ $lastSheetSummary['not_found'] }}</strong></span>
                </div>
            @endif
        </div>

        {{-- BLOQUE 3: Mini Caché Acumulado --}}
        @php($stats = $this->getAccumulatedStats())
        <div class="sr-card">
            <div class="sr-header">
                <div>
                    <h3 class="sr-title">3. Historial de Revisiones de Hojas (Pendientes por fecha)</h3>
                    <p class="sr-sub">
                        Hojas: <strong>{{ $stats['sheets'] }}</strong> &nbsp;|&nbsp;
                        Entregados: <strong style="color: #86efac;">{{ $stats['delivered'] }}</strong> &nbsp;|&nbsp;
                        Sin entregar: <strong style="color: #fcd34d;">{{ $stats['pending_delivery'] }}</strong> &nbsp;|&nbsp;
                        No encontrados: <strong style="color: #fca5a5;">{{ $stats['not_found'] }}</strong>
                    </p>
                </div>

                <div class="sr-actions">
                    <x-filament::button type="button" size="sm" color="gray" wire:click="reverifyCachedSheets" icon="heroicon-o-arrow-path">
                        Re-verificar todo
                    </x-filament::button>
                    @if($stats['pending_delivery'] > 0)
                        <x-filament::button type="button" size="sm" color="success"
                                            wire:click="completeAllPendingFromCache"
                                            wire:confirm="¿Marcar como Entregados en el sistema todos los registros pendientes?"
                                            icon="heroicon-o-check-badge">
                            Completar todos ({{ $stats['pending_delivery'] }})
                        </x-filament::button>
                    @endif
                    @if($stats['sheets'] > 0)
                        <x-filament::button type="button" size="sm" color="danger"
                                            wire:click="clearCache"
                                            wire:confirm="¿Limpiar el historial de hojas escaneadas?"
                                            icon="heroicon-o-trash">
                            Limpiar historial
                        </x-filament::button>
                    @endif
                </div>
            </div>

            @if($stats['sheets'] > 0)
                @php($dateGroups = $this->getCachedGroupedByDate())
                @php($selectedDate = collect($dateGroups)->contains('activation_date', $activeDateTab) ? $activeDateTab : ($dateGroups[0]['activation_date'] ?? ''))
                <div wire:key="date-tabs-{{ md5(json_encode($dateGroups)) }}"
                     x-data="{ activeTab: @js($selectedDate) }">
                    {{-- Tabs tipo badge por fecha (cambio instantáneo 0ms en navegador, sin petición al server) --}}
                    <div class="sr-tabs">
                        @foreach($dateGroups as $dg)
                            <button type="button"
                                    x-on:click="activeTab = @js($dg['activation_date'])"
                                    x-bind:class="activeTab === @js($dg['activation_date']) ? 'sr-tab sr-tab-active' : 'sr-tab'">
                                <span>{{ $dg['formatted_date'] }}</span>
                                <span class="sr-tab-count">{{ $dg['total'] }} reg.</span>
                                @if(($dg['pending_delivery'] + $dg['not_found']) > 0)
                                    <span class="sr-tab-count" style="background: rgba(245,158,11,0.3); color: #fde68a;">
                                        {{ $dg['pending_delivery'] + $dg['not_found'] }} pend.
                                    </span>
                                @endif
                            </button>
                        @endforeach
                    </div>

                    {{-- Contenido solo de la fecha seleccionada --}}
                    @foreach($dateGroups as $dateGroup)
                        <div x-show="activeTab === @js($dateGroup['activation_date'])"
                             x-cloak
                             style="border: 1px solid rgba(255,255,255,0.1); border-radius: 0.6rem; padding: 0.7rem 0.8rem; background: rgba(255,255,255,0.02);">
                            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.5rem;">
                                <div style="font-size: 0.85rem; font-weight: 600; color: #f4f4f5;">
                                    {{ $dateGroup['formatted_date'] }} &middot; {{ $dateGroup['sheets_count'] }} hoja(s) &middot; {{ $dateGroup['total'] }} registro(s)
                                </div>
                                <div style="font-size: 0.76rem; color: #a1a1aa;">
                                    <span style="color: #86efac;">Entregados: <strong>{{ $dateGroup['delivered'] }}</strong></span> &nbsp;|&nbsp;
                                    <span style="color: #fcd34d;">Sin entregar: <strong>{{ $dateGroup['pending_delivery'] }}</strong></span> &nbsp;|&nbsp;
                                    <span style="color: #fca5a5;">No encontrados: <strong>{{ $dateGroup['not_found'] }}</strong></span>
                                </div>
                            </div>

                            @if(count($dateGroup['pending_items']) > 0)
                                <div class="sr-item-list">
                                    @foreach($dateGroup['pending_items'] as $item)
                                        @php($r = $item['row'])
                                        <div class="sr-item-card">
                                            <div class="sr-item-meta">
                                                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.45rem;">
                                                    <strong class="sr-mono">Fact: {{ $r['invoice_number'] ?: '-' }}</strong>
                                                    <span style="color: #71717a;">|</span>
                                                    <span class="sr-mono">CI: {{ $r['ci_number'] ?: '-' }}</span>
                                                    @if(!empty($r['control_code']))
                                                        <span class="sr-mono" style="font-size: 0.7rem; color: #94a3b8;">| Cód: {{ $r['control_code'] }}</span>
                                                    @endif
                                                    @if(($r['match_status'] ?? null) === 'pending_delivery')
                                                        <span class="sr-badge sr-badge-amber">Sin entregar ({{ $r['current_db_status'] }})</span>
                                                    @elseif(($r['match_status'] ?? null) === 'delivered_other_branch')
                                                        <span class="sr-badge sr-badge-blue">Otra sucursal ({{ $r['current_db_branch'] ?: 'Otro usuario' }})</span>
                                                    @else
                                                        <span class="sr-badge sr-badge-red">No encontrado</span>
                                                    @endif
                                                </div>
                                                <div style="font-size: 0.76rem; color: #a1a1aa;">
                                                    {{ $r['client_name'] ?: 'Sin nombre en sistema' }}
                                                    @if(!empty($r['sphere_color']) || !empty($r['prize_label']))
                                                        &middot; Premio hoja: <strong style="color: #e4e4e7;">{{ trim(($r['sphere_color'] ?? '').' '.($r['prize_label'] ?? '')) }}</strong>
                                                    @endif
                                                </div>
                                            </div>

                                            <div>
                                                @if(($r['match_status'] ?? null) === 'pending_delivery' && !empty($r['form_id']))
                                                    <x-filament::button type="button" size="xs" color="success"
                                                                        wire:click="completePendingForm('{{ $item['sheet_id'] }}', {{ $item['row_index'] }})">
                                                        Completar entrega
                                                    </x-filament::button>
                                                @else
                                                    @php($copyText = "Fecha: {$dateGroup['formatted_date']} | Factura: ".($r['invoice_number'] ?: '-')." | CI: ".($r['ci_number'] ?: '-')." | Premio: ".(trim(($r['sphere_color'] ?? '').' '.($r['prize_label'] ?? '')) ?: '-'))
                                                    <button type="button"
                                                            x-data="{ copied: false }"
                                                            x-on:click="navigator.clipboard.writeText(@js($copyText)); copied = true; setTimeout(() => copied = false, 1500)"
                                                            class="sr-tab" style="padding: 0.25rem 0.6rem; font-size: 0.72rem;">
                                                        <span x-show="!copied">Copiar datos</span>
                                                        <span x-show="copied" x-cloak style="color: #86efac;">¡Copiado!</span>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div style="font-size: 0.8rem; color: #86efac; padding: 0.65rem 0 0.2rem 0;">
                                    ¡Todo al día para esta fecha! Todos sus registros están entregados.
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
        <script>
            function sheetScanner() {
                return {
                    statusText: '',
                    async handleFile(event) {
                        const file = event.target.files[0];
                        if (!file) return;

                        this.statusText = 'Leyendo hoja y verificando facturas en el sistema...';

                        try {
                            const [dayBlob, headerBlob, enhancedBlob] = await Promise.all([
                                this.cropDayBox(file),
                                this.cropTopHeader(file),
                                this.preprocessImage(file),
                            ]);

                            const dayWorker = await Tesseract.createWorker('eng');
                            await dayWorker.setParameters({
                                tessedit_char_whitelist: '0123456789',
                                tessedit_pageseg_mode: '7',
                            });
                            const dayRes = await dayWorker.recognize(dayBlob);
                            await dayWorker.terminate();

                            const headerRes = await Tesseract.recognize(headerBlob, 'spa');

                            const result = await Tesseract.recognize(enhancedBlob, 'spa', {
                                logger: m => {
                                    if (m.status === 'recognizing text') {
                                        this.statusText = `Analizando hoja: ${Math.round((m.progress || 0) * 100)}%`;
                                    }
                                }
                            });

                            const parsed = this.parseSheetText(
                                result?.data?.text || '',
                                headerRes?.data?.text || '',
                                dayRes?.data?.text || ''
                            );
                            await this.$wire.setExtractedData(parsed.activationDate, parsed.rows);
                            await this.$wire.verifyCurrentSheet();
                            this.statusText = `Verificación completada (${parsed.activationDate || 'Dic 2026'}).`;
                        } catch (err) {
                            console.error(err);
                            this.statusText = 'Error al leer la hoja: ' + (err?.message || err);
                        }
                    },
                    cropDayBox(file) {
                        return new Promise((resolve) => {
                            const img = new Image();
                            img.onload = () => {
                                const sx = Math.round(img.width * 0.755);
                                const sy = Math.round(img.height * 0.02);
                                const sw = Math.max(1, Math.round(img.width * 0.065));
                                const sh = Math.max(1, Math.round(img.height * 0.045));

                                const canvas = document.createElement('canvas');
                                canvas.width = sw * 4;
                                canvas.height = sh * 4;
                                const ctx = canvas.getContext('2d');
                                ctx.drawImage(img, sx, sy, sw, sh, 0, 0, canvas.width, canvas.height);

                                const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                                const d = imgData.data;
                                for (let i = 0; i < d.length; i += 4) {
                                    const gray = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
                                    const contrasted = gray < 135 ? Math.max(0, gray * 0.5) : Math.min(255, gray * 1.2);
                                    d[i] = d[i + 1] = d[i + 2] = contrasted;
                                }
                                ctx.putImageData(imgData, 0, 0);
                                canvas.toBlob(blob => resolve(blob || file), 'image/png');
                            };
                            img.onerror = () => resolve(file);
                            img.src = URL.createObjectURL(file);
                        });
                    },
                    cropTopHeader(file) {
                        return new Promise((resolve) => {
                            const img = new Image();
                            img.onload = () => {
                                const sx = Math.round(img.width * 0.50);
                                const sy = 0;
                                const sw = Math.max(1, img.width - sx);
                                const sh = Math.max(1, Math.round(img.height * 0.14));

                                const canvas = document.createElement('canvas');
                                canvas.width = sw * 2;
                                canvas.height = sh * 2;
                                const ctx = canvas.getContext('2d');
                                ctx.drawImage(img, sx, sy, sw, sh, 0, 0, canvas.width, canvas.height);

                                const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                                const d = imgData.data;
                                for (let i = 0; i < d.length; i += 4) {
                                    const gray = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
                                    const contrasted = gray < 150 ? Math.max(0, gray * 0.5) : Math.min(255, gray * 1.15);
                                    d[i] = d[i + 1] = d[i + 2] = contrasted;
                                }
                                ctx.putImageData(imgData, 0, 0);
                                canvas.toBlob(blob => resolve(blob || file), 'image/png');
                            };
                            img.onerror = () => resolve(file);
                            img.src = URL.createObjectURL(file);
                        });
                    },
                    preprocessImage(file) {
                        return new Promise((resolve) => {
                            const img = new Image();
                            img.onload = () => {
                                const scale = Math.min(2, 2000 / Math.max(img.width, 1));
                                const canvas = document.createElement('canvas');
                                canvas.width = Math.round(img.width * scale);
                                canvas.height = Math.round(img.height * scale);
                                const ctx = canvas.getContext('2d');
                                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

                                const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                                const d = imgData.data;
                                for (let i = 0; i < d.length; i += 4) {
                                    const gray = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
                                    const contrasted = gray < 145 ? Math.max(0, gray * 0.55) : Math.min(255, gray * 1.15);
                                    d[i] = d[i + 1] = d[i + 2] = contrasted;
                                }
                                ctx.putImageData(imgData, 0, 0);
                                canvas.toBlob(blob => resolve(blob || file), 'image/png');
                            };
                            img.onerror = () => resolve(file);
                            img.src = URL.createObjectURL(file);
                        });
                    },
                    parseSheetText(text, headerText = '', dayBoxText = '') {
                        let activationDate = '';

                        const cleanDayBox = (dayBoxText || '').replace(/\D/g, '');
                        if (cleanDayBox.length >= 1 && cleanDayBox.length <= 2) {
                            const dayNum = parseInt(cleanDayBox, 10);
                            if (dayNum >= 1 && dayNum <= 31) {
                                activationDate = `2026-12-${String(dayNum).padStart(2, '0')}`;
                            }
                        }

                        if (!activationDate) {
                            // Quitar "DICIEMBRE ..." y cualquier año 202X para que nunca tome el "26" de "2026"
                            const stripYear = (s) => (s || '')
                                .replace(/DICIEMB\w*\s*\d*/gi, 'DICIEMBRE')
                                .replace(/\b20\s*2[0-9]\b/g, '');
                            const cleanHeader = stripYear(headerText);
                            const combinedHeader = `${cleanHeader}\n${stripYear(text.slice(0, 300))}`;
                            const dateMatch = combinedHeader.match(/ACTIVACI[OÓ]N\s*[:.]?\s*(\d{1,2})/i)
                                || combinedHeader.match(/\b(0?[1-9]|[12]\d|3[01])\s*(?:DE|0E)?\s*DICIEMB/i)
                                || cleanHeader.match(/\b(0?[1-9]|[12]\d|3[01])\b/);

                            if (dateMatch) {
                                const dayNum = parseInt(dateMatch[1], 10);
                                if (dayNum >= 1 && dayNum <= 31) {
                                    activationDate = `2026-12-${String(dayNum).padStart(2, '0')}`;
                                }
                            }
                        }

                        const lines = text.split(/\r?\n/).map(l => l.trim()).filter(Boolean);
                        const rows = [];
                        let pendingInvoice = '';
                        let currentSphere = '';
                        let currentPrize = '';

                        for (const line of lines) {
                            if (/roja/i.test(line)) currentSphere = 'Roja';
                            else if (/platead/i.test(line)) currentSphere = 'Plateada';
                            else if (/dorad/i.test(line)) currentSphere = 'Dorada';

                            if (/5\s*%.*regalo|regalo.*5\s*%/i.test(line)) currentPrize = '5% + Regalo';
                            else if (/5\s*%/i.test(line)) currentPrize = '5%';
                            else {
                                const pm = line.match(/\b(50|100|200|500|1000|5000|10000)\s*(?:Bs|bs)?\b/);
                                if (pm) currentPrize = pm[1] + ' Bs';
                            }

                            const digits = line.replace(/[^0-9]/g, '');
                            if (digits.length >= 6 && digits.length <= 9 && !/2026/.test(digits)) {
                                if (!pendingInvoice) {
                                    pendingInvoice = digits;
                                } else {
                                    rows.push({
                                        invoice_number: pendingInvoice,
                                        ci_number: digits,
                                        sphere_color: currentSphere,
                                        prize_label: currentPrize,
                                    });
                                    pendingInvoice = '';
                                    currentSphere = '';
                                    currentPrize = '';
                                }
                            }
                        }

                        if (pendingInvoice) {
                            rows.push({
                                invoice_number: pendingInvoice,
                                ci_number: '',
                                sphere_color: currentSphere,
                                prize_label: currentPrize,
                            });
                        }

                        return { activationDate, rows };
                    }
                };
            }
        </script>
    @endpush
</x-filament-panels::page>
