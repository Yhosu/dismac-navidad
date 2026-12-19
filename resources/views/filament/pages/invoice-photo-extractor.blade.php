<x-filament-panels::page>
    <div class="space-y-6"
         x-data="invoiceExtractor()"
         x-init="init()">

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Columna izquierda: Carga de imagen y vista previa --}}
            <div class="lg:col-span-5 space-y-4 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div>
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                        1. Sube la foto de la factura Dismac
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Se leerá el texto (OCR) y el código QR SIAT automáticamente en tu navegador.
                    </p>
                </div>

                <input type="file"
                       accept="image/*"
                       x-on:change="handleFile($event)"
                       class="block w-full text-sm text-gray-600 file:mr-4 file:rounded-lg file:border-0 file:bg-primary-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-primary-700 hover:file:bg-primary-100 dark:text-gray-300" />

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">Canal (UDN)</label>
                        <select x-model="overrides.business_unit" x-on:change="rebuildJson()"
                                class="w-full rounded-lg border-gray-300 text-xs shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="RET">RET (Retail)</option>
                            <option value="ACE">ACE</option>
                            <option value="ECO">ECO (Ecommerce)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">Celular (si no está en foto)</label>
                        <input type="text" x-model="overrides.cellphone" x-on:input="rebuildJson()" placeholder="Ej: 70000000"
                               class="w-full rounded-lg border-gray-300 text-xs shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>

                <div x-show="statusText" class="rounded-lg bg-blue-50 p-3 text-xs text-blue-800 dark:bg-blue-950 dark:text-blue-200">
                    <span x-text="statusText"></span>
                </div>

                <div x-show="previewUrl" class="overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
                    <img :src="previewUrl" alt="Vista previa factura" class="max-h-96 w-full object-contain bg-gray-100 dark:bg-gray-950" />
                </div>

                <div x-show="rawOcrText" class="space-y-1">
                    <label class="block text-xs font-medium text-gray-500">Texto detectado (OCR)</label>
                    <textarea x-model="rawOcrText" rows="6" readonly
                              class="w-full rounded-lg border-gray-200 bg-gray-50 font-mono text-[11px] text-gray-600 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-400"></textarea>
                </div>
            </div>

            {{-- Columna derecha: JSON generado + Envío directo --}}
            <div class="lg:col-span-7 space-y-4 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                            2. JSON estilo <code>registerParticipant</code>
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Verifica o edita cualquier campo (ej. <code>cellphone</code>, <code>city_agency</code>, <code>name</code>) antes de registrar.
                        </p>
                    </div>
                    <button type="button"
                            x-on:click="copyJson()"
                            class="rounded-lg bg-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-800 hover:bg-gray-300 dark:bg-gray-800 dark:text-gray-200">
                        <span x-show="!copied">Copiar JSON</span>
                        <span x-show="copied" x-cloak class="text-green-600">¡Copiado!</span>
                    </button>
                </div>

                <textarea wire:model="generatedJson"
                          x-ref="jsonBox"
                          rows="20"
                          placeholder="Sube una imagen de factura para generar automáticamente el JSON..."
                          class="w-full rounded-lg border-gray-300 font-mono text-xs shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100"></textarea>

                <div class="flex justify-end gap-2">
                    <x-filament::button type="button" wire:click="registerFromJson" icon="heroicon-o-check-circle" color="success">
                        Registrar Participante Directamente
                    </x-filament::button>
                </div>
            </div>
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

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
        <script>
            function invoiceExtractor() {
                return {
                    previewUrl: null,
                    statusText: '',
                    rawOcrText: '',
                    copied: false,
                    parsedData: null,
                    overrides: {
                        business_unit: 'RET',
                        cellphone: '0',
                    },
                    init() {},
                    copyJson() {
                        navigator.clipboard.writeText(this.$refs.jsonBox.value || '');
                        this.copied = true;
                        setTimeout(() => this.copied = false, 1500);
                    },
                    async handleFile(event) {
                        const file = event.target.files[0];
                        if (!file) return;

                        this.previewUrl = URL.createObjectURL(file);
                        this.statusText = 'Leyendo código QR y extrayendo texto de la factura (puede tardar unos segundos)...';
                        this.rawOcrText = '';

                        try {
                            const qrUrl = await this.decodeQrFromFile(file);
                            const result = await Tesseract.recognize(file, 'spa', {
                                logger: m => {
                                    if (m.status === 'recognizing text') {
                                        this.statusText = `Procesando OCR: ${Math.round((m.progress || 0) * 100)}%`;
                                    }
                                }
                            });

                            this.rawOcrText = result?.data?.text || '';
                            this.parsedData = this.parseDismacInvoice(this.rawOcrText, qrUrl);
                            this.rebuildJson();
                            this.statusText = qrUrl
                                ? 'Extracción completada (QR SIAT + OCR leídos).'
                                : 'Extracción completada por OCR. Revisa los campos antes de registrar.';
                        } catch (err) {
                            console.error(err);
                            this.statusText = 'Error al procesar la imagen: ' + (err?.message || err);
                        }
                    },
                    decodeQrFromFile(file) {
                        return new Promise((resolve) => {
                            if (typeof jsQR === 'undefined') return resolve(null);
                            const img = new Image();
                            img.onload = () => {
                                const canvas = document.createElement('canvas');
                                const ctx = canvas.getContext('2d');
                                canvas.width = img.width;
                                canvas.height = img.height;
                                ctx.drawImage(img, 0, 0);
                                const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                                const code = jsQR(imgData.data, imgData.width, imgData.height);
                                resolve(code ? code.data : null);
                            };
                            img.onerror = () => resolve(null);
                            img.src = URL.createObjectURL(file);
                        });
                    },
                    parseDismacInvoice(text, qrUrl) {
                        const clean = text.replace(/\r/g, '');
                        const pick = (regex) => {
                            const m = clean.match(regex);
                            return m ? m[1].trim() : '';
                        };

                        const nit = pick(/NIT\s*[:.]?\s*(\d{7,15})/i) || '1027967025';
                        const invoiceNumRaw = pick(/FACTURA\s*N[°ºo]?\s*[:.]?\s*(\d+)/i)
                            || pick(/N[°ºo]\s*Documento\s*[:.]?\s*(\d+)/i);
                        const invoiceNumber = invoiceNumRaw ? parseInt(invoiceNumRaw, 10) : null;

                        // COD AUTORIZACION puede venir en varias líneas hexadecimales
                        let cuf = '';
                        const cufMatch = clean.match(/COD\.?\s*AUTORIZACI[OÓ]N\s*[:.]?\s*([A-F0-9\s\n]{20,120})/i);
                        if (cufMatch) {
                            cuf = cufMatch[1].replace(/[^A-F0-9]/gi, '').toUpperCase();
                            if (cuf.length > 64) cuf = cuf.slice(0, 64);
                        }

                        let invoiceUrl = qrUrl || '';
                        if (!invoiceUrl && cuf && invoiceNumber) {
                            invoiceUrl = `https://siat.impuestos.gob.bo/consulta/QR?nit=${nit}&cuf=${cuf}&numero=${invoiceNumber}&t=1`;
                        }

                        const name = pick(/Se[ñn]or(?:\(es\))?\s*[:.]?\s*([^\n]+)/i);
                        const ciNumber = pick(/CI\/NIT\s*[:.]?\s*([A-Z0-9-]+)/i);

                        const dateStr = pick(/Fecha\s*[:.]?\s*(\d{2}\/\d{2}\/\d{4})/i);
                        const timeStr = pick(/Hora\s*[:.]?\s*(\d{2}:\d{2})/i) || '12:00';
                        let saleDate = new Date().toISOString();
                        if (dateStr) {
                            const [d, m, y] = dateStr.split('/');
                            saleDate = `${y}-${m}-${d}T${timeStr}:00-04:00`;
                        }

                        const city = pick(/Lugar\s*[:.]?\s*([^\n]+)/i) || 'Santa Cruz';
                        const controlCode = pick(/N[°ºo]\s*Control\s*[:.]?\s*(\d+)/i);
                        const almacen = pick(/Almac[eé]n\s*[:.]?\s*([^\n]+)/i);
                        const saleType = /MINICUOTAS/i.test(clean) ? 'MINICUOTAS' : 'CONTADO';

                        const totalRaw = pick(/TOTAL\s+A\s+PAGAR\s+Bs\.?\s*([\d.,]+)/i)
                            || pick(/SUB\s*TOTAL\s+Bs\.?\s*([\d.,]+)/i);
                        const totalAmount = totalRaw
                            ? parseFloat(totalRaw.replace(/,/g, ''))
                            : 0;

                        const itemName = pick(/Lugar\s*[:.]?\s*[^\n]+\n+([^\n]+)/i) || 'Producto Dismac';

                        return {
                            name: name || 'NOMBRE CLIENTE',
                            cellphone: this.overrides.cellphone || '0',
                            ci_number: ciNumber || '',
                            city: city,
                            city_agency: almacen ? `ALMACEN ${almacen}` : city.toUpperCase(),
                            total_amount: totalAmount,
                            invoice_number: invoiceNumber,
                            invoice_url: invoiceUrl,
                            sale_date: saleDate,
                            document_type: 'CI',
                            business_unit: this.overrides.business_unit || 'RET',
                            control_code: controlCode || '',
                            sale_type: saleType,
                            sale_items: [
                                {
                                    code_brand: 0,
                                    name: itemName,
                                    amount: totalAmount,
                                    quantity: 1,
                                    category: 0,
                                }
                            ]
                        };
                    },
                    rebuildJson() {
                        if (!this.parsedData) return;
                        this.parsedData.business_unit = this.overrides.business_unit || 'RET';
                        this.parsedData.cellphone = this.overrides.cellphone || '0';
                        const json = JSON.stringify(this.parsedData, null, 2);
                        this.$wire.set('generatedJson', json);
                    }
                };
            }
        </script>
    @endpush
</x-filament-panels::page>
