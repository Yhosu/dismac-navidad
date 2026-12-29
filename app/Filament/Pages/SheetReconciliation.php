<?php

namespace App\Filament\Pages;

use App\Models\Branch;
use App\Models\Form as FormModel;
use App\Models\Prize;
use App\Models\PrizeBranch;
use App\Models\PrizeStockHistory;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\WithFileUploads;

class SheetReconciliation extends Page
{
    use WithFileUploads;
    protected static ?string $navigationIcon = 'heroicon-o-document-check';

    protected static ?string $navigationGroup = 'Conciliación';

    protected static ?string $navigationLabel = 'Conciliación de Hojas';

    protected static ?string $title = 'Conciliación de Hojas de Activación';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.sheet-reconciliation';

    public const ALLOWED_EMAIL = 'montenegropenanataly@gmail.com';

    public string $activationDate = '';

    /** @var array<int, array<string, mixed>> */
    public array $currentRows = [];

    /** @var array<int, array<string, mixed>> */
    public array $cachedSheets = [];

    public ?array $lastSheetSummary = null;

    public string $activeDateTab = '';

    public $photo = null;

    public function hasGeminiKey(): bool
    {
        return filled($this->resolveGeminiApiKey());
    }

    protected function resolveGeminiApiKey(): string
    {
        $envPath = base_path('.env');
        if (is_file($envPath)) {
            $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if (str_starts_with($trimmed, 'GEMINI_API_KEY=')) {
                    $val = trim(substr($trimmed, strlen('GEMINI_API_KEY=')), "\"' ");
                    if ($val !== '') {
                        return $val;
                    }
                }
            }
        }

        return trim((string) config('services.gemini.key'));
    }

    public function updatedPhoto(): void
    {
        abort_unless(static::canAccess(), 403);

        if (! $this->photo || ! $this->hasGeminiKey()) {
            return;
        }

        try {
            $parsed = $this->analyzePhotoWithGemini($this->photo);
            $this->setExtractedData($parsed['activation_date'] ?? '', $parsed['rows'] ?? []);
            $this->verifyCurrentSheet();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Error al analizar la imagen')
                ->body($e->getMessage())
                ->danger()
                ->send();
        } finally {
            $this->photo = null;
        }
    }

    /**
     * Envía la foto de la planilla manuscrita a Gemini 2.5 Flash y devuelve fecha + filas estructuradas.
     *
     * @return array{activation_date: string, rows: array<int, array<string, string>>}
     */
    protected function analyzePhotoWithGemini($uploadedFile): array
    {
        $apiKey = $this->resolveGeminiApiKey();
        $mimeType = $uploadedFile->getMimeType() ?: 'image/jpeg';
        $base64 = base64_encode(file_get_contents($uploadedFile->getRealPath()));

        $prompt = <<<'PROMPT'
Analiza esta foto de una hoja manuscrita de activación de Dismac.
Extrae:
1. "activation_date": la fecha escrita en la esquina superior derecha ("FECHA DE ACTIVACIÓN: [día] DE DICIEMBRE 2026") en formato YYYY-MM-DD (por ejemplo "2026-12-22"). Si solo se distingue el día, usa el año 2026 y mes 12.
2. "rows": lista con todas las filas llenadas (ignora las celdas vacías). Cada fila tiene:
   - "invoice_number": número de FACTURA (solo dígitos, tal como está escrito a mano).
   - "ci_number": número de C.I. (solo dígitos, tal como está escrito a mano).
   - "sphere_color": color de esfera ("Roja", "Plateada" o "Dorada").
   - "prize_label": premio anotado (por ejemplo "100 Bs", "500 Bs", "5%", "5% + Regalo").

Devuelve ÚNICAMENTE un JSON válido con esta estructura exacta:
{"activation_date":"2026-12-22","rows":[{"invoice_number":"4721019","ci_number":"5856490","sphere_color":"Plateada","prize_label":"100 Bs"}]}
PROMPT;

        $models = [
            'gemini-3.5-flash-lite',
            'gemini-3-flash-preview',
            'gemini-3.5-flash',
            'gemini-3.1-flash-lite',
            'gemini-flash-lite-latest',
        ];
        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                        [
                            'inline_data' => [
                                'mime_type' => $mimeType,
                                'data' => $base64,
                            ],
                        ],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.1,
                'responseMimeType' => 'application/json',
            ],
        ];

        $response = null;
        $lastErr = 'Error desconocido al consultar Gemini.';

        foreach ($models as $model) {
            for ($attempt = 0; $attempt < 2; $attempt++) {
                $response = Http::timeout(45)
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", $payload);

                if ($response->successful()) {
                    break 2;
                }

                $lastErr = $response->json('error.message') ?? $response->body();
                if (! in_array($response->status(), [429, 500, 502, 503, 504], true)) {
                    break;
                }

                usleep(700000);
            }
        }

        if (! $response || ! $response->successful()) {
            throw new \RuntimeException('Gemini API error: '.$lastErr);
        }

        $text = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
        $decoded = json_decode($text, true);

        if (! is_array($decoded)) {
            throw new \RuntimeException('La respuesta de Gemini no devolvió un JSON válido.');
        }

        return [
            'activation_date' => (string) ($decoded['activation_date'] ?? ''),
            'rows' => is_array($decoded['rows'] ?? null) ? $decoded['rows'] : [],
        ];
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && mb_strtolower(trim((string) $user->email)) === self::ALLOWED_EMAIL;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->activationDate = '';
        $this->loadCachedSheets();
    }

    protected function cacheKey(): string
    {
        return 'sheet_reconciliation_cache_'.auth()->id();
    }

    protected function loadCachedSheets(): void
    {
        $this->cachedSheets = Cache::get($this->cacheKey(), []);
        if ($this->activeDateTab === '' && ! empty($this->cachedSheets)) {
            $groups = $this->getCachedGroupedByDate();
            $this->activeDateTab = $groups[0]['activation_date'] ?? '';
        }
    }

    public function selectDateTab(string $date): void
    {
        $this->activeDateTab = $date;
    }

    protected function saveCachedSheets(): void
    {
        Cache::put($this->cacheKey(), $this->cachedSheets, now()->addDays(7));
    }

    public function setExtractedData(string $activationDate, array $rows): void
    {
        abort_unless(static::canAccess(), 403);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $activationDate)) {
            $this->activationDate = $activationDate;
        }

        $this->currentRows = collect($rows)->map(function ($row) {
            return [
                'invoice_number' => preg_replace('/\D/', '', (string) ($row['invoice_number'] ?? '')),
                'ci_number' => preg_replace('/\D/', '', (string) ($row['ci_number'] ?? '')),
                'sphere_color' => trim((string) ($row['sphere_color'] ?? '')),
                'prize_label' => trim((string) ($row['prize_label'] ?? '')),
                'match_status' => null,
                'match_message' => null,
                'form_id' => null,
                'current_db_status' => null,
                'current_db_prize' => null,
                'current_db_branch' => null,
                'current_db_updated_at' => null,
                'client_name' => null,
                'control_code' => null,
            ];
        })->values()->all();

        $this->lastSheetSummary = null;
    }

    public function addEmptyRow(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->currentRows[] = [
            'invoice_number' => '',
            'ci_number' => '',
            'sphere_color' => '',
            'prize_label' => '',
            'match_status' => null,
            'match_message' => null,
            'form_id' => null,
            'current_db_status' => null,
            'current_db_prize' => null,
            'current_db_branch' => null,
            'current_db_updated_at' => null,
            'client_name' => null,
            'control_code' => null,
        ];
    }

    public function removeRow(int $index): void
    {
        abort_unless(static::canAccess(), 403);

        unset($this->currentRows[$index]);
        $this->currentRows = array_values($this->currentRows);
    }

    public function verifyCurrentSheet(): void
    {
        abort_unless(static::canAccess(), 403);

        $validRows = collect($this->currentRows)
            ->filter(fn ($r) => trim((string) ($r['invoice_number'] ?? '')) !== '' || trim((string) ($r['ci_number'] ?? '')) !== '')
            ->values()
            ->all();

        if (empty($validRows)) {
            Notification::make()
                ->title('Sin filas para verificar')
                ->body('Sube una foto o agrega al menos una factura o CI.')
                ->warning()
                ->send();

            return;
        }

        $evaluated = [];
        $deliveredCount = 0;
        $pendingCount = 0;
        $notFoundCount = 0;

        foreach ($validRows as $row) {
            $evaluatedRow = $this->matchRowAgainstDatabase($row);
            $evaluated[] = $evaluatedRow;

            match ($evaluatedRow['match_status']) {
                'delivered', 'delivered_other_branch' => $deliveredCount++,
                'pending_delivery' => $pendingCount++,
                default => $notFoundCount++,
            };
        }

        $this->currentRows = $evaluated;

        $sheetEntry = [
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'scanned_at' => now('America/La_Paz')->format('d/m/Y H:i'),
            'activation_date' => $this->activationDate ?: now('America/La_Paz')->format('Y-m-d'),
            'total' => count($evaluated),
            'delivered' => $deliveredCount,
            'pending_delivery' => $pendingCount,
            'not_found' => $notFoundCount,
            'rows' => $evaluated,
        ];

        $this->lastSheetSummary = $sheetEntry;
        $this->activeDateTab = $sheetEntry['activation_date'];
        array_unshift($this->cachedSheets, $sheetEntry);
        $this->saveCachedSheets();

        if ($pendingCount === 0 && $notFoundCount === 0) {
            Notification::make()
                ->title('Hoja 100% registrada y entregada')
                ->body("Todos los {$deliveredCount} registros de esta hoja ya figuran como entregados en el sistema.")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Verificación completada')
                ->body("Entregados: {$deliveredCount} | Sin entregar en sistema: {$pendingCount} | No encontrados: {$notFoundCount}")
                ->warning()
                ->send();
        }
    }

    protected function matchRowAgainstDatabase(array $row): array
    {
        $invoice = preg_replace('/\D/', '', (string) ($row['invoice_number'] ?? ''));
        $ci = preg_replace('/\D/', '', (string) ($row['ci_number'] ?? ''));

        $form = null;

        // 1. Prioridad directa: match por número de factura
        if ($invoice !== '') {
            $form = FormModel::query()
                ->with(['sale', 'prize', 'branch', 'pickupBranch', 'user.branch'])
                ->whereHas('sale', fn ($q) => $q->where('invoice_number', $invoice))
                ->when($ci !== '', fn ($q) => $q->orderByRaw('CASE WHEN ci_number = ? THEN 0 ELSE 1 END', [$ci]))
                ->latest('created_at')
                ->first();
        }

        // 2. Fallback: match por CI si no se encontró por factura
        if (! $form && $ci !== '') {
            $form = FormModel::query()
                ->with(['sale', 'prize', 'branch', 'pickupBranch', 'user.branch'])
                ->where('ci_number', $ci)
                ->latest('created_at')
                ->first();
        }

        if (! $form) {
            $saleControlCode = $invoice !== ''
                ? \App\Models\Sale::where('invoice_number', $invoice)->latest('created_at')->value('control_code')
                : null;

            $row['match_status'] = 'not_found';
            $row['match_message'] = 'No existe en el sistema';
            $row['form_id'] = null;
            $row['control_code'] = $saleControlCode ?: null;

            return $row;
        }

        $effectiveBranchId = $form->pickup_branch_id
            ?: ($form->user?->branch_id ?: $form->branch_id);
        $effectiveBranchName = $form->pickupBranch?->name
            ?: ($form->user?->branch?->name ?: ($form->branch?->name ?: 'Sucursal desconocida'));

        $row['form_id'] = $form->id;
        $row['current_db_status'] = $form->status;
        $row['current_db_prize'] = $form->prize?->name;
        $row['current_db_branch'] = $effectiveBranchName;
        $row['current_db_updated_at'] = $form->updated_at?->format('d/m/Y H:i');
        $row['client_name'] = $form->name;
        $row['control_code'] = $form->control_code ?: $form->sale?->control_code;

        $user = auth()->user();
        $userBranchId = $user?->branch_id;
        $isOtherBranch = $form->status === 'delivered'
            && (
                ($userBranchId && $effectiveBranchId && $effectiveBranchId !== $userBranchId)
                || ($form->user_id && $user && (string) $form->user_id !== (string) $user->id && ! $userBranchId)
            );

        if ($form->status === 'delivered') {
            $row['match_status'] = $isOtherBranch ? 'delivered_other_branch' : 'delivered';
            $prizeText = $form->prize?->name ? " ({$form->prize->name})" : '';
            $row['match_message'] = $isOtherBranch
                ? "Entregado en otra sucursal: {$effectiveBranchName}{$prizeText}"
                : "Entregado en {$effectiveBranchName}{$prizeText}";
        } else {
            $row['match_status'] = 'pending_delivery';
            $row['match_message'] = "NO entregado aún (estado: {$form->status})";
        }

        return $row;
    }

    public function reverifyCachedSheets(): void
    {
        abort_unless(static::canAccess(), 403);

        foreach ($this->cachedSheets as $sIdx => $sheet) {
            $delivered = 0;
            $pending = 0;
            $notFound = 0;
            $updatedRows = [];

            foreach ($sheet['rows'] as $row) {
                $r = $this->matchRowAgainstDatabase($row);
                $updatedRows[] = $r;
                match ($r['match_status']) {
                    'delivered', 'delivered_other_branch' => $delivered++,
                    'pending_delivery' => $pending++,
                    default => $notFound++,
                };
            }

            $this->cachedSheets[$sIdx]['rows'] = $updatedRows;
            $this->cachedSheets[$sIdx]['delivered'] = $delivered;
            $this->cachedSheets[$sIdx]['pending_delivery'] = $pending;
            $this->cachedSheets[$sIdx]['not_found'] = $notFound;
        }

        $this->saveCachedSheets();

        Notification::make()
            ->title('Caché re-verificado')
            ->body('Se actualizó el estado de todas las hojas escaneadas contra la base de datos.')
            ->success()
            ->send();
    }

    public function completePendingForm(string $sheetId, int $rowIndex): void
    {
        abort_unless(static::canAccess(), 403);

        $sheetIdx = collect($this->cachedSheets)->search(fn ($s) => ($s['id'] ?? '') === $sheetId);
        if ($sheetIdx === false || ! isset($this->cachedSheets[$sheetIdx]['rows'][$rowIndex])) {
            return;
        }

        $row = $this->cachedSheets[$sheetIdx]['rows'][$rowIndex];
        $formId = $row['form_id'] ?? null;
        if (! $formId) {
            Notification::make()->title('Este registro no tiene formulario en el sistema')->danger()->send();

            return;
        }

        $activationDate = $this->cachedSheets[$sheetIdx]['activation_date'] ?? now('America/La_Paz')->format('Y-m-d');
        $prize = $this->resolvePrizeFromLabel((string) ($row['prize_label'] ?? ''));

        DB::transaction(function () use ($formId, $prize, $activationDate, $row) {
            $form = FormModel::where('id', $formId)->lockForUpdate()->first();
            if (! $form || $form->status === 'delivered') {
                return;
            }

            $user = auth()->user();
            $branchId = $user?->branch_id ?: $form->branch_id ?: Branch::where('channel', 'RETAIL')->value('id');

            $prizeId = $form->prize_id ?: $prize?->id;

            if ($prizeId && $branchId) {
                $alreadySubtracted = PrizeStockHistory::where('form_id', $form->id)
                    ->where('type', 'subtraction')
                    ->exists();

                if (! $alreadySubtracted) {
                    $pb = PrizeBranch::where('branch_id', $branchId)->where('prize_id', $prizeId)->lockForUpdate()->first();
                    if ($pb && $pb->stock > 0) {
                        PrizeStockHistory::create([
                            'prize_id' => $prizeId,
                            'branch_id' => $branchId,
                            'quantity' => -1,
                            'type' => 'subtraction',
                            'form_id' => $form->id,
                            'user_id' => $user?->id,
                            'description' => 'Actualización desde Conciliación de Hojas',
                        ]);
                    }
                }
            }

            $deliveryTimestamp = Carbon::parse($activationDate.' 18:00:00', 'America/La_Paz')->setTimezone(config('app.timezone', 'UTC'));
            $note = 'Regularizado desde Conciliación de Hojas (Fecha hoja: '.$activationDate.')';
            if (! empty($row['prize_label'])) {
                $note .= " — Premio anotado: {$row['prize_label']}";
            }

            $form->timestamps = false;
            $form->forceFill([
                'status' => 'delivered',
                'branch_id' => $branchId,
                'prize_id' => $prizeId,
                'user_id' => $user?->id ?: $form->user_id,
                'observations' => $form->observations ? $form->observations."\n".$note : $note,
                'updated_at' => $deliveryTimestamp,
            ])->save();
        });

        $this->reverifyCachedSheets();

        Notification::make()
            ->title('Registro actualizado a Entregado')
            ->body('Se marcó como entregado con la fecha de la hoja.')
            ->success()
            ->send();
    }

    public function completeAllPendingFromCache(): void
    {
        abort_unless(static::canAccess(), 403);

        $updated = 0;
        foreach ($this->cachedSheets as $sheet) {
            foreach ($sheet['rows'] as $rIdx => $row) {
                if (($row['match_status'] ?? null) === 'pending_delivery' && ! empty($row['form_id'])) {
                    $this->completePendingForm($sheet['id'], $rIdx);
                    $updated++;
                }
            }
        }

        Notification::make()
            ->title('Actualización masiva completada')
            ->body("Se actualizaron {$updated} registros pendientes a Entregado.")
            ->success()
            ->send();
    }

    public function clearCache(): void
    {
        abort_unless(static::canAccess(), 403);

        Cache::forget($this->cacheKey());
        $this->cachedSheets = [];
        $this->lastSheetSummary = null;

        Notification::make()
            ->title('Caché limpiado')
            ->body('Se vació el historial temporal de hojas escaneadas.')
            ->success()
            ->send();
    }

    protected function resolvePrizeFromLabel(string $label): ?Prize
    {
        $clean = mb_strtolower(trim($label));
        if ($clean === '') {
            return null;
        }

        if (str_contains($clean, 'regalo') || str_contains($clean, 'destapador') || str_contains($clean, 'termo') || str_contains($clean, 'merch')) {
            return Prize::where('active', 1)->where('name', 'like', '%Regalo%')->first();
        }

        if (str_contains($clean, '5%')) {
            return Prize::where('active', 1)->where('name', 'Cupón de Ahorro 5%')->first();
        }

        if (preg_match('/\b(10000|5000|2000|1000|500|200|100|50)\b/', str_replace([',', '.'], '', $clean), $m)) {
            return Prize::where('active', 1)->where('amount', (int) $m[1])->first();
        }

        return null;
    }

    public function getAccumulatedStats(): array
    {
        $totalRows = 0;
        $delivered = 0;
        $pending = 0;
        $notFound = 0;

        foreach ($this->cachedSheets as $sheet) {
            $totalRows += (int) ($sheet['total'] ?? 0);
            $delivered += (int) ($sheet['delivered'] ?? 0);
            $pending += (int) ($sheet['pending_delivery'] ?? 0);
            $notFound += (int) ($sheet['not_found'] ?? 0);
        }

        return [
            'sheets' => count($this->cachedSheets),
            'total' => $totalRows,
            'delivered' => $delivered,
            'pending_delivery' => $pending,
            'not_found' => $notFound,
        ];
    }

    /**
     * Agrupa las hojas cacheadas por fecha de activación (puede haber varias hojas de una misma fecha).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCachedGroupedByDate(): array
    {
        $grouped = [];

        foreach ($this->cachedSheets as $sheet) {
            $date = $sheet['activation_date'] ?: 'Sin fecha';
            if (! isset($grouped[$date])) {
                $grouped[$date] = [
                    'activation_date' => $date,
                    'formatted_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
                        ? Carbon::parse($date)->format('d/m/Y')
                        : $date,
                    'sheets_count' => 0,
                    'total' => 0,
                    'delivered' => 0,
                    'pending_delivery' => 0,
                    'not_found' => 0,
                    'pending_items' => [],
                ];
            }

            $grouped[$date]['sheets_count']++;
            $grouped[$date]['total'] += (int) ($sheet['total'] ?? 0);
            $grouped[$date]['delivered'] += (int) ($sheet['delivered'] ?? 0);
            $grouped[$date]['pending_delivery'] += (int) ($sheet['pending_delivery'] ?? 0);
            $grouped[$date]['not_found'] += (int) ($sheet['not_found'] ?? 0);

            foreach ($sheet['rows'] as $rIdx => $r) {
                if (($r['match_status'] ?? null) !== 'delivered') {
                    $grouped[$date]['pending_items'][] = [
                        'sheet_id' => $sheet['id'],
                        'row_index' => $rIdx,
                        'row' => $r,
                    ];
                }
            }
        }

        krsort($grouped);

        return array_values($grouped);
    }
}
