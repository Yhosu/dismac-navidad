<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ScopesDashboardToBranch;
use App\Models\Form as FormModel;
use App\Models\PrizeBranch;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class StatsOverview extends BaseWidget
{
    use InteractsWithPageFilters;
    use ScopesDashboardToBranch;

    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return auth()->user()->isAdmin() || auth()->user()->isSubadmin();
    }

    protected static ?string $pollingInterval = null;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $startDate = $this->filters['startDate'] ?? now()->startOfDay();
        $endDate = $this->filters['endDate'] ?? now()->endOfDay();

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $agg = static::scopeFormQueryToBranch(FormModel::whereBetween('forms.created_at', [$start, $end]))
            ->selectRaw("
                COUNT(*) as total_forms,
                SUM(CASE WHEN forms.status = 'delivered' THEN 1 ELSE 0 END) as delivered_count,
                SUM(CASE WHEN forms.status = 'used' THEN 1 ELSE 0 END) as used_count,
                SUM(CASE WHEN forms.status = 'registered' THEN 1 ELSE 0 END) as registered_count,
                SUM(CASE WHEN forms.status = 'registered' AND forms.business_unit = 'ECO' THEN 1 ELSE 0 END) as pending_eco,
                SUM(CASE WHEN forms.status = 'registered' AND (forms.business_unit IS NULL OR forms.business_unit != 'ECO') THEN 1 ELSE 0 END) as pending_pos,
                SUM(CASE WHEN forms.status = 'invalidated' THEN 1 ELSE 0 END) as invalidated_count,
                COUNT(DISTINCT forms.ci_number) as unique_clients,
                SUM(CASE WHEN forms.sphere_color = 'Roja' THEN 1 ELSE 0 END) as roja_count,
                SUM(CASE WHEN forms.sphere_color = 'Plateada' THEN 1 ELSE 0 END) as plateada_count,
                SUM(CASE WHEN forms.sphere_color = 'Dorada' THEN 1 ELSE 0 END) as dorada_count,
                SUM(CASE WHEN forms.business_unit = 'ECO' THEN 1 ELSE 0 END) as eco_total,
                SUM(CASE WHEN forms.business_unit = 'ECO' AND forms.status IN ('used', 'delivered') THEN 1 ELSE 0 END) as eco_valid,
                SUM(CASE WHEN forms.business_unit IS NULL OR forms.business_unit != 'ECO' THEN 1 ELSE 0 END) as pos_total,
                SUM(CASE WHEN (forms.business_unit IS NULL OR forms.business_unit != 'ECO') AND forms.status IN ('used', 'delivered') THEN 1 ELSE 0 END) as pos_valid
            ")
            ->first();

        $totalForms = (int) ($agg->total_forms ?? 0);
        $deliveredCount = (int) ($agg->delivered_count ?? 0);
        $usedCount = (int) ($agg->used_count ?? 0);
        $deliveredOrUsed = $deliveredCount + $usedCount;

        $registeredCount = (int) ($agg->registered_count ?? 0);
        $pendingEcoCount = (int) ($agg->pending_eco ?? 0);
        $pendingPosCount = (int) ($agg->pending_pos ?? 0);

        $invalidatedCount = (int) ($agg->invalidated_count ?? 0);
        $uniqueClients = (int) ($agg->unique_clients ?? 0);

        $rojaCount = (int) ($agg->roja_count ?? 0);
        $plateadaCount = (int) ($agg->plateada_count ?? 0);
        $doradaCount = (int) ($agg->dorada_count ?? 0);

        $ecoTotal = (int) ($agg->eco_total ?? 0);
        $ecoValid = (int) ($agg->eco_valid ?? 0);
        $posTotal = (int) ($agg->pos_total ?? 0);
        $posValid = (int) ($agg->pos_valid ?? 0);

        $totalAmountDelivered = (float) static::scopeFormQueryToBranch(
            FormModel::whereBetween('forms.created_at', [$start, $end])
                ->whereIn('forms.status', ['used', 'delivered'])
                ->whereNotNull('forms.prize_id')
        )
            ->join('prizes', 'forms.prize_id', '=', 'prizes.id')
            ->sum('prizes.amount');

        $user = auth()->user();
        $globalStock = (int) PrizeBranch::when(
            $user && $user->isBranchAccount(),
            fn ($q) => $q->where('branch_id', $user->branch_id)
        )->sum('stock');

        return [
            Stat::make('Total Participaciones', $totalForms)
                ->description("{$uniqueClients} clientes únicos (CI)")
                ->descriptionIcon('heroicon-m-document-text')
                ->color('primary')
                ->extraAttributes(['class' => 'flex flex-col items-center justify-center text-center']),

            Stat::make('Premios Entregados', $deliveredOrUsed)
                ->description("{$deliveredCount} POS físico | {$usedCount} ECO globo")
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success')
                ->extraAttributes(['class' => 'flex flex-col items-center justify-center text-center']),

            Stat::make('Pendientes de Canje', $registeredCount)
                ->description("{$pendingPosCount} en POS | {$pendingEcoCount} globo virtual")
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning')
                ->extraAttributes(['class' => 'flex flex-col items-center justify-center text-center']),

            Stat::make('Monto Entregado', 'Bs. '.number_format($totalAmountDelivered, 0))
                ->description('Valor acumulado canjeado')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->extraAttributes(['class' => 'flex flex-col items-center justify-center text-center']),

            Stat::make('Esferas Ganadas', $rojaCount + $plateadaCount + $doradaCount)
                ->description("{$rojaCount} Rojas | {$plateadaCount} Plateadas | {$doradaCount} Doradas")
                ->descriptionIcon('heroicon-m-sparkles')
                ->color('info')
                ->extraAttributes(['class' => 'flex flex-col items-center justify-center text-center']),

            Stat::make('Ecommerce (ECO)', "{$ecoValid} Canjeados")
                ->description("{$pendingEcoCount} pendientes | Total: {$ecoTotal}")
                ->descriptionIcon('heroicon-m-globe-alt')
                ->color('primary')
                ->extraAttributes(['class' => 'flex flex-col items-center justify-center text-center']),

            Stat::make('Tiendas Físicas (POS)', "{$posValid} Entregados")
                ->description("{$pendingPosCount} pendientes | Total: {$posTotal}")
                ->descriptionIcon('heroicon-m-building-storefront')
                ->color('warning')
                ->extraAttributes(['class' => 'flex flex-col items-center justify-center text-center']),

            Stat::make('Stock Disponible / Anulados', number_format($globalStock))
                ->description("{$invalidatedCount} formularios invalidados")
                ->descriptionIcon('heroicon-m-archive-box')
                ->color($invalidatedCount > 0 ? 'danger' : 'gray')
                ->extraAttributes(['class' => 'flex flex-col items-center justify-center text-center']),
        ];
    }
}
