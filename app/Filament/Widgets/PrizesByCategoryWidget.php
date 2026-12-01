<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ScopesDashboardToBranch;
use App\Models\Form as FormModel;
use App\Models\Prize;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PrizesByCategoryWidget extends Widget
{
    use InteractsWithPageFilters;
    use ScopesDashboardToBranch;

    protected static bool $isLazy = false;

    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    protected static string $view = 'filament.widgets.prizes-by-category-widget';

    public static function canView(): bool
    {
        return auth()->user()->isAdmin() || auth()->user()->isSubadmin();
    }

    public function getViewData(): array
    {
        $startDate = ! empty($this->filters['startDate']) ? $this->filters['startDate'] : now()->startOfDay();
        $endDate = ! empty($this->filters['endDate']) ? $this->filters['endDate'] : now()->endOfDay();

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $prizes = Prize::orderBy('amount', 'asc')->get();

        $records = static::scopeFormQueryToBranch(
            FormModel::whereBetween('created_at', [$start, $end])
                ->whereNotNull('prize_id')
        )
            ->select(
                'prize_id',
                DB::raw("CASE WHEN business_unit = 'ECO' THEN 'ECO' ELSE 'POS' END as channel_group"),
                'status',
                DB::raw('count(*) as total')
            )
            ->groupBy('prize_id', 'channel_group', 'status')
            ->get();

        $matrix = [];
        $totals = [
            'eco_valid' => 0,
            'eco_invalid' => 0,
            'pos_valid' => 0,
            'pos_invalid' => 0,
            'total_valid' => 0,
            'total_invalid' => 0,
            'total_amount_delivered' => 0,
        ];

        foreach ($prizes as $prize) {
            $ecoValid = (int) ($records->where('prize_id', $prize->id)->where('channel_group', 'ECO')->whereIn('status', ['used', 'delivered'])->sum('total'));
            $ecoInvalid = (int) ($records->where('prize_id', $prize->id)->where('channel_group', 'ECO')->where('status', 'invalidated')->sum('total'));

            $posValid = (int) ($records->where('prize_id', $prize->id)->where('channel_group', 'POS')->whereIn('status', ['used', 'delivered'])->sum('total'));
            $posInvalid = (int) ($records->where('prize_id', $prize->id)->where('channel_group', 'POS')->where('status', 'invalidated')->sum('total'));

            $validSum = $ecoValid + $posValid;
            $invalidSum = $ecoInvalid + $posInvalid;
            $amountSum = $validSum * (float) $prize->amount;

            $matrix[] = [
                'id' => $prize->id,
                'name' => $prize->name,
                'amount' => (float) $prize->amount,
                'eco_valid' => $ecoValid,
                'eco_invalid' => $ecoInvalid,
                'pos_valid' => $posValid,
                'pos_invalid' => $posInvalid,
                'total_valid' => $validSum,
                'total_invalid' => $invalidSum,
                'total_amount' => $amountSum,
            ];

            $totals['eco_valid'] += $ecoValid;
            $totals['eco_invalid'] += $ecoInvalid;
            $totals['pos_valid'] += $posValid;
            $totals['pos_invalid'] += $posInvalid;
            $totals['total_valid'] += $validSum;
            $totals['total_invalid'] += $invalidSum;
            $totals['total_amount_delivered'] += $amountSum;
        }

        $ecoInvalidNoPrize = (int) static::scopeFormQueryToBranch(
            FormModel::whereBetween('created_at', [$start, $end])
                ->where('business_unit', 'ECO')
                ->where('status', 'invalidated')
                ->whereNull('prize_id')
        )->count();

        $posInvalidNoPrize = (int) static::scopeFormQueryToBranch(
            FormModel::whereBetween('created_at', [$start, $end])
                ->where(function ($q) {
                    $q->whereNull('business_unit')->orWhere('business_unit', '!=', 'ECO');
                })
                ->where('status', 'invalidated')
                ->whereNull('prize_id')
        )->count();

        $totals['eco_invalid_all'] = $totals['eco_invalid'] + $ecoInvalidNoPrize;
        $totals['pos_invalid_all'] = $totals['pos_invalid'] + $posInvalidNoPrize;
        $totals['total_invalid_all'] = $totals['total_invalid'] + $ecoInvalidNoPrize + $posInvalidNoPrize;

        return [
            'matrix' => $matrix,
            'totals' => $totals,
            'noPrizeInvalid' => [
                'eco' => $ecoInvalidNoPrize,
                'pos' => $posInvalidNoPrize,
                'total' => $ecoInvalidNoPrize + $posInvalidNoPrize,
            ],
        ];
    }
}
