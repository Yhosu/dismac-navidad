<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Form;
use App\Models\Prize;
use App\Models\PrizeBranch;
use OpenSpout\Common\Entity\Style\Style;
use Rap2hpoutre\FastExcel\FastExcel;
use Rap2hpoutre\FastExcel\SheetCollection;

class DailyReportService
{
    /**
     * Obtener resumen de métricas para el reporte diario adaptado al modelo Form.
     */
    public function getSummaryData(?string $dateStart = null, ?string $dateEnd = null): array
    {
        $query = Form::query()
            ->when($dateStart, fn ($q) => $q->whereDate('created_at', '>=', $dateStart))
            ->when($dateEnd, fn ($q) => $q->whereDate('created_at', '<=', $dateEnd));

        $totalForms = (clone $query)->count();
        $totalUtilizados = (clone $query)->where('status', 'used')->count();
        $totalEntregados = (clone $query)->where('status', 'delivered')->count();
        $totalPendientes = (clone $query)->whereIn('status', ['registered', 'pending'])->count();
        $totalInvalidos = (clone $query)->where('status', 'invalidated')->count();
        $totalConPremio = (clone $query)->whereNotNull('prize_id')->count();
        $totalEco = (clone $query)->where('business_unit', 'ECO')->count();
        $totalPos = (clone $query)->where('business_unit', '!=', 'ECO')->count();
        $totalDismac = (clone $query)->where('type', 'dismac')->count();
        $totalInformal = (clone $query)->where('type', 'informal-market')->count();

        // Agrupados por Premio asignado
        $porPremio = (clone $query)
            ->whereNotNull('prize_id')
            ->selectRaw('prize_id, COUNT(*) as total')
            ->groupBy('prize_id')
            ->with('prize')
            ->get()
            ->sortByDesc('total');

        // Agrupados por Sucursal
        $porSucursal = (clone $query)
            ->whereNotNull('branch_id')
            ->selectRaw('branch_id, COUNT(*) as total')
            ->groupBy('branch_id')
            ->with('branch')
            ->get()
            ->sortByDesc('total');

        // Agrupados por Ciudad
        $porCiudad = (clone $query)
            ->whereNotNull('city')
            ->selectRaw('city, COUNT(*) as total')
            ->groupBy('city')
            ->get()
            ->sortByDesc('total');

        return compact(
            'totalForms',
            'totalUtilizados',
            'totalEntregados',
            'totalPendientes',
            'totalInvalidos',
            'totalConPremio',
            'totalEco',
            'totalPos',
            'totalDismac',
            'totalInformal',
            'porSucursal',
            'porPremio',
            'porCiudad'
        );
    }

    /**
     * Formatear fila de Form reutilizando el template predefinido.
     */
    public function formatFormRow(Form $form): array
    {
        return [
            'ID' => $form->id,
            'Fecha                       ' => $form->updated_at ? $form->updated_at->format('d/m/Y') : ($form->created_at ? $form->created_at->format('d/m/Y') : ''),
            'Hora                        ' => $form->updated_at ? $form->updated_at->format('H:i') : ($form->created_at ? $form->created_at->format('H:i') : ''),
            'Cliente / Participante      ' => $form->name,
            'CI                          ' => $form->ci_number,
            'Teléfono                    ' => $form->cellphone,
            'Ciudad                      ' => $form->city,
            'Esfera                      ' => $form->sphere_color ? "{$form->sphere_color}".($form->sphere_tier ? " ({$form->sphere_tier})" : '') : '-',
            'Premio                      ' => optional($form->prize)->name ?? 'S/P',
            'Valor Premio (Bs.)          ' => (float) (optional($form->prize)->amount ?? 0),
            'Unidad de Negocio           ' => $form->business_unit,
            'Estado                      ' => match ($form->status) {
                'delivered' => 'Entregado (POS)',
                'invalidated' => 'Invalidado',
                'registered' => 'Registrado',
                'pending' => 'Pendiente',
                'used' => 'Utilizado (ECO)',
                default => $form->status ?? '',
            },
            'Sucursal                    ' => optional($form->branch)->name ?? 'No asignada',
            'Ciudad Sucursal             ' => optional($form->branch)->city ?? '-',
            'Sucursal Recojo (ECO)       ' => $form->pickupBranch
                ? "{$form->pickupBranch->name} ({$form->pickupBranch->city})"
                : ($form->business_unit === 'ECO' ? 'Sin seleccionar' : '-'),
            'Código Control Venta        ' => optional($form->sale)->control_code ?? $form->control_code ?? 'N/A',
            'Asignado Por                ' => optional($form->user)->name ?? 'Automático (ECO)',
            'Observaciones               ' => $form->observations ?? '',
        ];
    }

    /**
     * Generar las 4 pestañas requeridas para el Excel diario:
     * 1. Premios Entregados {fecha}
     * 2. Acumulado a la Fecha
     * 3. Entregados por Sucursal
     * 4. Stock por Sucursal
     */
    public function generateDailyReportSheets(?string $yesterday = null): SheetCollection
    {
        $targetDate = $yesterday ?: now()->subDay()->toDateString();

        // 1. Pestaña: Premios Entregados {fecha} (correspondiente al día $targetDate)
        $deliveredDay = Form::query()
            ->whereNotNull('prize_id')
            ->whereIn('status', ['delivered', 'used'])
            ->whereDate('updated_at', $targetDate)
            ->with(['prize', 'branch', 'pickupBranch', 'sale', 'user'])
            ->orderBy('updated_at', 'desc')
            ->get();

        // 2. Pestaña: Acumulado a la Fecha (total de registros hasta $targetDate)
        $deliveredGlobal = Form::query()
            ->whereNotNull('prize_id')
            ->whereIn('status', ['delivered', 'used'])
            ->whereDate('updated_at', '<=', $targetDate)
            ->with(['prize', 'branch', 'pickupBranch', 'sale', 'user'])
            ->orderBy('updated_at', 'desc')
            ->get();

        $dayRows = $deliveredDay->map(fn ($form) => $this->formatFormRow($form));
        $accumulatedRows = $deliveredGlobal->map(fn ($form) => $this->formatFormRow($form));

        // 2. Pestaña: Resumen por Sucursal (Premios entregados por sucursal)
        $prizes = Prize::orderBy('amount', 'asc')->get();
        $branches = Branch::orderBy('city')->orderBy('name')->get();

        $byBranchRows = collect();
        foreach ($branches as $branch) {
            $branchDelivered = $deliveredGlobal->where('branch_id', $branch->id);
            $branchDayDelivered = $branchDelivered->filter(fn ($f) => $f->updated_at?->toDateString() === $targetDate);

            $row = [
                'Ciudad                      ' => $branch->city,
                'Sucursal                    ' => $branch->name,
                'Canal                       ' => $branch->channel,
                'Entregados Día              ' => $branchDayDelivered->count(),
                'Entregados Acumulados       ' => $branchDelivered->count(),
                'Monto Acumulado (Bs.)       ' => (float) $branchDelivered->sum(fn ($f) => $f->prize?->amount ?? 0),
            ];

            foreach ($prizes as $prize) {
                $row[$prize->name.' (Entreg.)'] = $branchDelivered->where('prize_id', $prize->id)->count();
            }

            $byBranchRows->push($row);
        }

        // 3. Pestaña: Stock por Sucursal
        $stockMap = PrizeBranch::all()
            ->mapWithKeys(fn ($item) => ["{$item->prize_id}.{$item->branch_id}" => $item->stock]);

        $matrixData = collect();
        foreach ($branches as $branch) {
            $row = [
                'Ciudad                      ' => $branch->city,
                'Sucursal                    ' => $branch->name,
                'Canal                       ' => $branch->channel,
            ];
            $totalStock = 0;
            foreach ($prizes as $prize) {
                $stock = (int) $stockMap->get("{$prize->id}.{$branch->id}", 0);
                $row[$prize->name.'          '] = $stock;
                $totalStock += $stock;
            }
            $row['TOTAL STOCK            '] = $totalStock;
            $matrixData->push($row);
        }

        return new SheetCollection([
            "Premios Entregados {$targetDate}" => $dayRows,
            'Acumulado a la Fecha' => $accumulatedRows,
            'Entregados por Sucursal' => $byBranchRows,
            'Stock por Sucursal' => $matrixData,
        ]);
    }

    /**
     * Exportar el Excel con estilo a la ruta indicada.
     */
    public function exportDailyReportToPath(string $path, ?string $yesterday = null): string
    {
        $sheets = $this->generateDailyReportSheets($yesterday);
        $headerStyle = (new Style)
            ->setFontBold()
            ->setBackgroundColor('E2E8F0');

        (new FastExcel($sheets))
            ->headerStyle($headerStyle)
            ->export($path);

        return $path;
    }
}
