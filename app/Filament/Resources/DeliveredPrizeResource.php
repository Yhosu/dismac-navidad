<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DeliveredPrizeResource\Pages;
use App\Models\Form as FormModel;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Layout\Panel;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Rap2hpoutre\FastExcel\FastExcel;

class DeliveredPrizeResource extends Resource
{
    protected static ?string $model = FormModel::class;

    protected static ?string $slug = 'delivered-prizes';

    protected static ?string $navigationIcon = 'heroicon-o-gift-top';

    protected static ?string $navigationGroup = 'Dismac Navidad';

    protected static ?string $navigationLabel = 'Premios Entregados';

    protected static ?string $modelLabel = 'Premio Entregado';

    protected static ?string $pluralModelLabel = 'Premios Entregados';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->whereNotNull('prize_id')
            ->where('status', 'delivered')
            ->with(['branch', 'pickupBranch', 'prize', 'user', 'sale']);

        $user = auth()->user();
        if ($user && $user->isBranchAccount()) {
            $query->where(function (Builder $q) use ($user) {
                $q->where('branch_id', $user->branch_id)
                    ->orWhere('pickup_branch_id', $user->branch_id);
            });
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Cliente')
                    ->icon('heroicon-m-user')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('ci_number')
                    ->label('CI')
                    ->icon('heroicon-m-identification')
                    ->searchable(),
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
                    ->badge()
                    ->color('success')
                    ->sortable(),
                Tables\Columns\TextColumn::make('branch.name')
                    ->label('Sucursal')
                    ->sortable()
                    ->searchable()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'used' => 'Utilizado (ECO)',
                        'delivered' => 'Entregado (POS)',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'used' => 'purple',
                        'delivered' => 'success',
                        default => 'gray',
                    }),
                Panel::make([
                    Stack::make([
                        Tables\Columns\TextColumn::make('control_code')
                            ->label('Cód. Control')
                            ->icon('heroicon-m-qr-code')
                            ->fontFamily('mono')
                            ->copyable()
                            ->formatStateUsing(fn ($state) => "Cód. Control: ".($state ?: '-'))
                            ->searchable(),
                        Tables\Columns\TextColumn::make('prize.amount')
                            ->label('Valor (Bs.)')
                            ->icon('heroicon-m-banknotes')
                            ->formatStateUsing(fn ($state) => 'Valor: Bs. '.number_format((float) $state, 0))
                            ->sortable(),
                        Tables\Columns\TextColumn::make('user.name')
                            ->label('Asignado por')
                            ->icon('heroicon-m-user-circle')
                            ->formatStateUsing(fn ($state) => 'Asignado por: '.($state ?: 'Automático (ECO)'))
                            ->placeholder('Asignado por: Automático (ECO)')
                            ->sortable(),
                        Tables\Columns\TextColumn::make('pickupBranch.name')
                            ->label('Sucursal Recojo (ECO)')
                            ->icon('heroicon-m-building-storefront')
                            ->formatStateUsing(fn ($state, FormModel $record) => 'Sucursal Recojo (ECO): '.($state ? "{$state}".($record->pickupBranch?->city ? " ({$record->pickupBranch->city})" : '') : '-'))
                            ->visible(fn (?FormModel $record) => filled($record?->pickup_branch_id)),
                        Tables\Columns\TextColumn::make('invoice_url')
                            ->label('Factura')
                            ->icon('heroicon-m-document-text')
                            ->formatStateUsing(fn ($state, ?FormModel $record) => ($record && $record->invoice_view_url) ? 'Factura: 📄 Ver / Descargar Documento' : 'Factura: Sin documento adjunto')
                            ->color(fn ($state, ?FormModel $record) => ($record && $record->invoice_view_url) ? 'primary' : 'gray')
                            ->url(fn (?FormModel $record) => $record?->invoice_view_url)
                            ->openUrlInNewTab(),
                        Tables\Columns\TextColumn::make('updated_at')
                            ->label('Fecha Entrega')
                            ->icon('heroicon-m-calendar')
                            ->formatStateUsing(fn ($state) => $state ? 'Fecha Entrega: '.\Illuminate\Support\Carbon::parse($state)->format('d/m/Y H:i') : '-')
                            ->sortable(),
                    ])->space(1),
                ])->collapsible(),
            ])
            ->filters([
                SelectFilter::make('business_unit')
                    ->label('Canal')
                    ->options([
                        'ECO' => 'Ecommerce (ECO)',
                        'RET' => 'Retail / PDC (RET)',
                        'ACE' => 'ACE',
                    ]),
                SelectFilter::make('city')
                    ->label('Ciudad')
                    ->options([
                        'Santa Cruz' => 'Santa Cruz',
                        'Cochabamba' => 'Cochabamba',
                        'La Paz' => 'La Paz',
                        'El Alto' => 'El Alto',
                        'Chuquisaca' => 'Chuquisaca',
                        'Tarija' => 'Tarija',
                        'Nacional' => 'Nacional',
                    ]),
                SelectFilter::make('branch_id')
                    ->label('Sucursal Entrega / Stock')
                    ->relationship('branch', 'name')
                    ->searchable()
                    ->preload()
                    ->visible(fn () => auth()->user()?->isAdmin() ?? false),
                SelectFilter::make('pickup_branch_id')
                    ->label('Sucursal Recojo (ECO)')
                    ->relationship('pickupBranch', 'name')
                    ->searchable()
                    ->preload()
                    ->visible(fn () => auth()->user()?->isAdmin() ?? false),
                SelectFilter::make('user_id')
                    ->label('Usuario / Administrador')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->visible(fn () => auth()->user()?->isAdmin() ?? false),
                SelectFilter::make('prize_id')
                    ->label('Premio')
                    ->relationship('prize', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('sphere_color')
                    ->label('Esfera')
                    ->options([
                        'Roja' => 'Roja (T1)',
                        'Plateada' => 'Plateada (T2)',
                        'Dorada' => 'Dorada (T3)',
                    ]),
                Filter::make('fecha_entrega')
                    ->form([
                        DatePicker::make('from')->label('Desde'),
                        DatePicker::make('until')->label('Hasta'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('updated_at', '>=', $d))
                            ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('updated_at', '<=', $d));
                    }),
            ])
            ->actions([
                FormResource::makeChangePrizeAction(),
                Tables\Actions\Action::make('ver_factura')
                    ->label('Ver Factura')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('info')
                    ->slideOver()
                    ->modalHeading(fn (?FormModel $record) => 'Factura: '.($record?->name ?? '').' ('.($record?->control_code ?? '-').')')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar')
                    ->visible(fn (?FormModel $record) => filled($record?->invoice_view_url))
                    ->form(fn (?FormModel $record) => [
                        Placeholder::make('invoice_preview_modal')
                            ->label('')
                            ->content(FormResource::renderInvoicePreviewHtml($record?->invoice_view_url)),
                    ]),
            ])
            ->headerActions([
                Tables\Actions\Action::make('export')
                    ->label('Exportar Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function ($livewire) {
                        $records = $livewire->getFilteredTableQuery()->get();
                        $data = $records->map(fn (FormModel $item) => [
                            'Cliente' => $item->name,
                            'CI' => $item->ci_number,
                            'Canal' => $item->business_unit ?? '-',
                            'Cód. Control' => $item->control_code,
                            'Esfera' => $item->sphere_color ?? '-',
                            'Premio' => $item->prize?->name ?? '-',
                            'Valor (Bs.)' => $item->prize?->amount ?? 0,
                            'Sucursal' => $item->branch?->name ?? '-',
                            'Ciudad' => $item->branch?->city ?? '-',
                            'Sucursal Recojo / Entrega' => $item->pickupBranch?->name ?? $item->branch?->name ?? '-',
                            'Ciudad Recojo / Entrega' => $item->pickupBranch?->city ?? $item->branch?->city ?? '-',
                            'Entregado por' => $item->user?->name ?? 'Automático (ECO)',
                            'Estado' => match ($item->status) {
                                'delivered' => 'Entregado',
                                'used' => 'Reventado / Pendiente de Recojo',
                                'registered' => 'Registrado',
                                'pending' => 'Pendiente de Validación',
                                'invalidated' => 'Invalidado',
                                default => ucfirst((string) $item->status),
                            },
                            'Fecha Entrega' => $item->updated_at?->format('Y-m-d H:i:s'),
                        ]);

                        return (new FastExcel($data))->download('premios_entregados_'.now()->format('Ymd_His').'.xlsx');
                    }),
            ])
            ->defaultSort('updated_at', 'desc')
            ->defaultPaginationPageOption(25);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDeliveredPrizes::route('/'),
        ];
    }
}
