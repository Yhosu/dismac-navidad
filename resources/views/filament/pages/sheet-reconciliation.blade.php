<x-filament-panels::page>
    <style>
        .sr-wrap { display: flex; flex-direction: column; gap: 1.5rem; }
        .sr-card {
            background: #18181b;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 0.75rem;
            padding: 1.25rem 1.5rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.25);
        }
        .sr-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .sr-title { font-size: 1rem; font-weight: 600; color: #f4f4f5; margin: 0; }
        .sr-sub { font-size: 0.78rem; color: #a1a1aa; margin: 0.25rem 0 0 0; }
        .sr-date-pill {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 0.5rem;
            padding: 0.4rem 0.75rem;
            font-size: 0.8rem;
            color: #e4e4e7;
        }
        .sr-status-box {
            margin-top: 0.85rem;
            background: rgba(59, 130, 246, 0.14);
            border: 1px solid rgba(59, 130, 246, 0.35);
            color: #bfdbfe;
            border-radius: 0.5rem;
            padding: 0.65rem 0.9rem;
            font-size: 0.8rem;
        }
        .sr-summary-bar {
            margin-top: 1rem;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 0.5rem;
            padding: 0.7rem 0.9rem;
            font-size: 0.82rem;
            color: #e4e4e7;
        }
        .sr-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; }
        .sr-table-wrap { overflow-x: auto; margin-top: 0.5rem; }
        .sr-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; text-align: left; }
        .sr-table th {
            padding: 0.65rem 0.75rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
            color: #a1a1aa;
            font-weight: 600;
            white-space: nowrap;
        }
        .sr-table td {
            padding: 0.65rem 0.75rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            vertical-align: middle;
            color: #e4e4e7;
        }
        .sr-input {
            background: #09090b;
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 0.4rem;
            color: #f4f4f5;
            padding: 0.38rem 0.6rem;
            font-size: 0.8rem;
            width: 8.5rem;
        }
        .sr-input-wide { width: 10.5rem; }
        .sr-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
        .sr-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.2rem 0.55rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .sr-badge-green { background: rgba(34, 197, 94, 0.18); color: #86efac; border: 1px solid rgba(34, 197, 94, 0.35); }
        .sr-badge-blue { background: rgba(59, 130, 246, 0.18); color: #93c5fd; border: 1px solid rgba(59, 130, 246, 0.35); }
        .sr-badge-amber { background: rgba(245, 158, 11, 0.18); color: #fcd34d; border: 1px solid rgba(245, 158, 11, 0.35); }
        .sr-badge-red { background: rgba(239, 68, 68, 0.18); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.35); }
        .sr-msg { margin-left: 0.45rem; font-size: 0.78rem; color: #cbd5e1; }
        .sr-remove { background: transparent; border: none; color: #f87171; cursor: pointer; font-size: 0.9rem; padding: 0.2rem 0.4rem; }
        .sr-empty { text-align: center; padding: 1.5rem; color: #71717a; }
        .sr-tabs {
            display: flex;
            gap: 0.5rem;
            overflow-x: auto;
            padding-bottom: 0.5rem;
            margin-top: 0.75rem;
            margin-bottom: 0.75rem;
            -webkit-overflow-scrolling: touch;
        }
        .sr-tab {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.45rem 0.85rem;
            border-radius: 9999px;
            font-size: 0.78rem;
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
                <input type="file"
                       accept="image/*"
                       capture="environment"
                       wire:model="photo"
                       style="color: #d4d4d8; font-size: 0.85rem;" />

                <div wire:loading wire:target="photo" class="sr-status-box">
                    Analizando imagen...
                </div>
            @else
                <input type="file"
                       accept="image/*"
                       capture="environment"
                       x-on:change="handleFile($event)"
                       style="color: #d4d4d8; font-size: 0.85rem;" />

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

            <div class="sr-table-wrap">
                <table class="sr-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>N° Factura</th>
                            <th>C.I.</th>
                            <th>Premio hoja</th>
                            <th>Resultado en Sistema</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($currentRows as $idx => $row)
                            <tr>
                                <td style="color: #71717a;">{{ $idx + 1 }}</td>
                                <td>
                                    <input type="text" wire:model="currentRows.{{ $idx }}.invoice_number" class="sr-input sr-mono" />
                                </td>
                                <td>
                                    <input type="text" wire:model="currentRows.{{ $idx }}.ci_number" class="sr-input sr-mono" />
                                </td>
                                <td>
                                    <input type="text" wire:model="currentRows.{{ $idx }}.prize_label" class="sr-input sr-input-wide" />
                                </td>
                                <td>
                                    @if(($row['match_status'] ?? null) === 'delivered')
                                        <span class="sr-badge sr-badge-green">Entregado</span>
                                        <span class="sr-msg">{{ $row['match_message'] }}</span>
                                    @elseif(($row['match_status'] ?? null) === 'delivered_other_branch')
                                        <span class="sr-badge sr-badge-blue">Otra sucursal</span>
                                        <span class="sr-msg">{{ $row['match_message'] }}</span>
                                    @elseif(($row['match_status'] ?? null) === 'pending_delivery')
                                        <span class="sr-badge sr-badge-amber">Sin entregar</span>
                                        <span class="sr-msg">{{ $row['match_message'] }}</span>
                                    @elseif(($row['match_status'] ?? null) === 'not_found')
                                        <span class="sr-badge sr-badge-red">No encontrado</span>
                                    @else
                                        <span style="color: #71717a;">Pendiente</span>
                                    @endif
                                </td>
                                <td>
                                    <button type="button" wire:click="removeRow({{ $idx }})" class="sr-remove" title="Quitar fila">✕</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="sr-empty">Sube la foto de una hoja para ver el resultado automáticamente.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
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
                <div x-data="{ activeTab: '{{ $dateGroups[0]['activation_date'] ?? '' }}' }">
                    {{-- Tabs tipo badge por fecha (deslizables en celular) --}}
                    <div class="sr-tabs">
                        @foreach($dateGroups as $dg)
                            <button type="button"
                                    x-on:click="activeTab = '{{ $dg['activation_date'] }}'"
                                    :class="activeTab === '{{ $dg['activation_date'] }}' ? 'sr-tab sr-tab-active' : 'sr-tab'">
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
                        <div x-show="activeTab === '{{ $dateGroup['activation_date'] }}'"
                             style="border: 1px solid rgba(255,255,255,0.1); border-radius: 0.65rem; padding: 0.9rem 1rem; background: rgba(255,255,255,0.02);">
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
