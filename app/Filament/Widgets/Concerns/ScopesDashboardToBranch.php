<?php

namespace App\Filament\Widgets\Concerns;

use App\Filament\Resources\FormResource;
use Illuminate\Database\Eloquent\Builder;

trait ScopesDashboardToBranch
{
    protected static function scopeFormQueryToBranch(Builder $query): Builder
    {
        $user = auth()->user();
        if (! $user || ! $user->isBranchAccount()) {
            return $query;
        }

        $user->loadMissing('branch');
        $cityAliases = FormResource::cityAliasesFor($user->branch?->city);

        return $query->where(function (Builder $q) use ($user, $cityAliases) {
            $q->where('forms.branch_id', $user->branch_id)
                ->orWhere(function (Builder $sub) use ($cityAliases) {
                    $sub->where('forms.status', 'registered')
                        ->whereNull('forms.branch_id');

                    if (! empty($cityAliases)) {
                        $sub->where(function (Builder $cq) use ($cityAliases) {
                            $cq->whereIn('forms.city', $cityAliases)
                                ->orWhereHas('sale', fn (Builder $sq) => $sq->whereIn('city_agency', $cityAliases));
                        });
                    }
                });
        });
    }
}
