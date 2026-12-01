<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ScopesDashboardToBranch;
use App\Models\Form as FormModel;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;

class FormTypeChart extends ChartWidget
{
    use InteractsWithPageFilters;
    use ScopesDashboardToBranch;

    protected static ?string $heading = 'Participaciones por Canal (Ecommerce vs POS)';

    protected static ?int $sort = 3;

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

        $base = static::scopeFormQueryToBranch(FormModel::whereBetween('created_at', [$start, $end]));

        $ecoValid = (clone $base)->where('business_unit', 'ECO')->whereIn('status', ['used', 'delivered'])->count();
        $ecoPending = (clone $base)->where('business_unit', 'ECO')->where('status', 'registered')->count();

        $posValid = (clone $base)->where(function ($q) {
            $q->whereNull('business_unit')->orWhere('business_unit', '!=', 'ECO');
        })->whereIn('status', ['used', 'delivered'])->count();
        $posPending = (clone $base)->where(function ($q) {
            $q->whereNull('business_unit')->orWhere('business_unit', '!=', 'ECO');
        })->where('status', 'registered')->count();

        $invalidated = (clone $base)->where('status', 'invalidated')->count();

        $items = [
            'Ecommerce (Canjeados)' => [$ecoValid, '#10b981'],
            'Ecommerce (Pendientes)' => [$ecoPending, '#3b82f6'],
            'Tiendas POS (Entregados)' => [$posValid, '#E22319'],
            'Tiendas POS (Pendientes)' => [$posPending, '#f59e0b'],
            'Invalidados' => [$invalidated, '#64748b'],
        ];

        $total = $ecoValid + $ecoPending + $posValid + $posPending + $invalidated;
        $labels = [];
        $values = [];
        $bgColors = [];

        foreach ($items as $label => [$val, $color]) {
            if ($val > 0 || $total === 0) {
                $labels[] = $label;
                $values[] = $val;
                $bgColors[] = $color;
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total',
                    'data' => $values,
                    'backgroundColor' => $bgColors,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
