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

        $baseQuery = static::scopeFormQueryToBranch(FormModel::whereBetween('created_at', [$start, $end]));

        $totalForms = (clone $baseQuery)->count();
        $deliveredCount = (clone $baseQuery)->where('status', 'delivered')->count();
        $usedCount = (clone $baseQuery)->where('status', 'used')->count();
        $deliveredOrUsed = $deliveredCount + $usedCount;

        $registeredCount = (clone $baseQuery)->where('status', 'registered')->count();
        $pendingEcoCount = (clone $baseQuery)->where('status', 'registered')->where('business_unit', 'ECO')->count();
        $pendingPosCount = (clone $baseQuery)->where('status', 'registered')->where(function ($q) {
            $q->whereNull('business_unit')->orWhere('business_unit', '!=', 'ECO');
        })->count();

        $invalidatedCount = (clone $baseQuery)->where('status', 'invalidated')->count();
        $uniqueClients = (clone $baseQuery)->whereNotNull('ci_number')->distinct('ci_number')->count('ci_number');

        $totalAmountDelivered = (float) static::scopeFormQueryToBranch(
            FormModel::whereBetween('forms.created_at', [$start, $end])
                ->whereIn('forms.status', ['used', 'delivered'])
                ->whereNotNull('forms.prize_id')
        )
            ->join('prizes', 'forms.prize_id', '=', 'prizes.id')
            ->sum('prizes.amount');

        $rojaCount = (clone $baseQuery)->where('sphere_color', 'Roja')->count();
        $plateadaCount = (clone $baseQuery)->where('sphere_color', 'Plateada')->count();
        $doradaCount = (clone $baseQuery)->where('sphere_color', 'Dorada')->count();

        $ecoTotal = (clone $baseQuery)->where('business_unit', 'ECO')->count();
        $ecoValid = (clone $baseQuery)->where('business_unit', 'ECO')->whereIn('status', ['used', 'delivered'])->count();

        $posTotal = (clone $baseQuery)->where(function ($q) {
            $q->whereNull('business_unit')->orWhere('business_unit', '!=', 'ECO');
        })->count();
        $posValid = (clone $baseQuery)->where(function ($q) {
            $q->whereNull('business_unit')->orWhere('business_unit', '!=', 'ECO');
        })->whereIn('status', ['used', 'delivered'])->count();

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
