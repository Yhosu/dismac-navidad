<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ScopesDashboardToBranch;
use App\Models\Form as FormModel;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;

class SphereDistributionChart extends ChartWidget
{
    use InteractsWithPageFilters;
    use ScopesDashboardToBranch;

    protected static ?string $heading = 'Distribución por Esfera (T1 / T2 / T3)';

    protected static ?int $sort = 4;

    public static function canView(): bool
    {
        return auth()->user()->isAdmin() || auth()->user()->isSubadmin();
    }

    protected static ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 1;

    protected static ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $startDate = $this->filters['startDate'] ?? now()->startOfDay();
        $endDate = $this->filters['endDate'] ?? now()->endOfDay();

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $agg = static::scopeFormQueryToBranch(
            FormModel::whereBetween('forms.created_at', [$start, $end])
                ->where('forms.status', '!=', 'invalidated')
        )
            ->selectRaw("
                SUM(CASE WHEN forms.sphere_color = 'Roja' THEN 1 ELSE 0 END) as roja,
                SUM(CASE WHEN forms.sphere_color = 'Plateada' THEN 1 ELSE 0 END) as plateada,
                SUM(CASE WHEN forms.sphere_color = 'Dorada' THEN 1 ELSE 0 END) as dorada
            ")
            ->first();

        $roja = (int) ($agg->roja ?? 0);
        $plateada = (int) ($agg->plateada ?? 0);
        $dorada = (int) ($agg->dorada ?? 0);

        return [
            'datasets' => [
                [
                    'label' => 'Esferas',
                    'data' => [$roja, $plateada, $dorada],
                    'backgroundColor' => ['#ef4444', '#94a3b8', '#f59e0b'],
                ],
            ],
            'labels' => ['Roja (T1)', 'Plateada (T2)', 'Dorada (T3)'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
