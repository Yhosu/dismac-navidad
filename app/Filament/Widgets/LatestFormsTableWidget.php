<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ScopesDashboardToBranch;
use App\Models\Form as FormModel;
use Filament\Tables;
use Filament\Tables\Columns\Layout\Panel;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Carbon;

class LatestFormsTableWidget extends BaseWidget
{
    use InteractsWithPageFilters;
    use ScopesDashboardToBranch;

    protected static bool $isLazy = true;

    protected static ?string $pollingInterval = null;

    protected static ?int $sort = 8;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Últimas Participaciones Registradas';

    public static function canView(): bool
    {
        return auth()->user()->isAdmin() || auth()->user()->isSubadmin();
    }

    public function getTable(): Table
    {
        if (! isset($this->table)) {
            $this->bootedInteractsWithTable();
        }

        return parent::getTable();
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        if (! isset($this->table)) {
            $this->bootedInteractsWithTable();
        }

        return parent::render();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function () {
                $startDate = ! empty($this->filters['startDate']) ? $this->filters['startDate'] : now()->startOfDay();
                $endDate = ! empty($this->filters['endDate']) ? $this->filters['endDate'] : now()->endOfDay();

                $start = Carbon::parse($startDate)->startOfDay();
                $end = Carbon::parse($endDate)->endOfDay();

                return static::scopeFormQueryToBranch(
                    FormModel::query()
                        ->with(['prize', 'branch', 'sale'])
                        ->whereBetween('created_at', [$start, $end])
                )->latest();
            })
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Cliente')
                    ->icon('heroicon-m-user')
                    ->searchable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('ci_number')
                    ->label('CI')
                    ->icon('heroicon-m-identification')
                    ->formatStateUsing(fn ($state) => $state ? "CI: {$state}" : '-'),
                Tables\Columns\TextColumn::make('city')
                    ->label('Ciudad')
                    ->icon('heroicon-m-map-pin'),
                Tables\Columns\TextColumn::make('sphere_color')
                    ->label('Esfera')
                    ->badge()
                    ->formatStateUsing(fn (?string $state, FormModel $record): string => $state ? "{$state}".($record->sphere_tier ? " ({$record->sphere_tier})" : '') : '-')
                    ->color(fn (?string $state): string => match ($state) {
                        'Roja' => 'danger',
                        'Plateada' => 'gray',
                        'Dorada' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('prize.name')
                    ->label('Premio')
                    ->icon('heroicon-m-gift')
                    ->badge()
                    ->placeholder('Sin asignar')
                    ->color(fn ($state) => $state ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'registered' => 'Registrado',
                        'pending' => 'Pendiente',
                        'used' => 'Utilizado (ECO)',
                        'invalidated' => 'Invalidado',
                        'delivered' => 'Entregado (POS)',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'registered' => 'warning',
                        'pending' => 'info',
                        'used' => 'purple',
                        'invalidated' => 'danger',
                        'delivered' => 'success',
                        default => 'gray',
                    }),
                Panel::make([
                    Stack::make([
                        Tables\Columns\TextColumn::make('control_code')
                            ->label('Cód. Control')
                            ->icon('heroicon-m-qr-code')
                            ->fontFamily('mono')
                            ->getStateUsing(fn (FormModel $record) => $record->control_code ?: $record->sale?->control_code)
                            ->formatStateUsing(fn ($state) => 'Cód. Control: '.($state ?: '-')),
                        Tables\Columns\TextColumn::make('business_unit')
                            ->label('Canal')
                            ->icon('heroicon-m-building-storefront')
                            ->formatStateUsing(fn ($state) => 'Canal: '.(strtoupper((string) $state) === 'ECO' ? 'Ecommerce (ECO)' : ($state ?: 'POS'))),
                        Tables\Columns\TextColumn::make('branch.name')
                            ->label('Sucursal')
                            ->icon('heroicon-m-map')
                            ->formatStateUsing(fn ($state) => 'Sucursal: '.($state ?: 'No asignada')),
                        Tables\Columns\TextColumn::make('created_at')
                            ->label('Fecha')
                            ->icon('heroicon-m-calendar')
                            ->formatStateUsing(fn ($state) => $state ? 'Fecha: '.Carbon::parse($state)->format('d/m/Y H:i') : '-'),
                    ])->space(1),
                ])->collapsible(),
            ])
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }
}
