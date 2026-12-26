<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FormResource\Pages;
use App\Models\Branch;
use App\Models\Prize;
use App\Models\PrizeBranch;
use App\Models\PrizeStockHistory;
use App\Models\Form as FormModel;
use App\Services\FileUploadService;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Layout\Panel;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Rap2hpoutre\FastExcel\FastExcel;

class FormResource extends Resource
{
    protected static ?string $model = FormModel::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Dismac Navidad';

    protected static ?string $navigationLabel = 'Premios por Entregar (Pendientes)';

    protected static ?string $modelLabel = 'Premio por Entregar';

    protected static ?string $pluralModelLabel = 'Premios por Entregar (Pendientes)';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nombre Cliente')
                    ->required()
                    ->disabled(fn () => ! static::isSpecialUser()),
                Forms\Components\TextInput::make('ci_number')
                    ->label('CI')
                    ->required()
                    ->disabled(fn () => ! static::isSpecialUser()),
                Forms\Components\TextInput::make('code')
                    ->label('Código Cupón')
                    ->disabled(fn () => ! static::isSpecialUser())
                    ->dehydrated(fn () => static::isSpecialUser())
                    ->hidden(fn () => ! static::isSpecialUser()),
                Forms\Components\TextInput::make('assigned_code_info')
                    ->label('Cupón Dismac Asignado (Relación)')
                    ->disabled()
                    ->dehydrated(false)
                    ->formatStateUsing(fn (?FormModel $record) => $record?->assignedCode ? "{$record->assignedCode->code} (Valor: Bs. {$record->assignedCode->value})" : 'Sin cupón asignado')
                    ->visible(fn (?FormModel $record) => $record && ($record->type === 'dismac' || $record->code_id)),
                Forms\Components\TextInput::make('control_code')
                    ->label('Código de Control')
                    ->disabled(fn () => ! static::isSpecialUser())
                    ->placeholder('Sin código de control')
                    ->formatStateUsing(fn (?FormModel $record) => $record?->control_code ?: $record?->sale?->control_code),
                Forms\Components\TextInput::make('participant_id')
                    ->label('ID Participante')
                    ->disabled(fn () => ! static::isSpecialUser())
                    ->hidden(fn () => ! static::isSpecialUser()),
                Forms\Components\TextInput::make('cellphone')
                    ->label('Celular')
                    ->disabled(fn () => ! static::isSpecialUser())
                    ->suffixAction(
                        Forms\Components\Actions\Action::make('whatsapp')
                            ->icon('heroicon-o-chat-bubble-left-right')
                            ->color('success')
                            ->tooltip('Abrir WhatsApp Web con cliente')
                            ->url(function (?FormModel $record) {
                                if (! $record) {
                                    return null;
                                }
                                if ($record->status === 'used') {
                                    return static::getRequestBankDataWhatsAppUrl($record);
                                }
                                return static::getValidateWhatsAppUrl($record);
                            })
                            ->openUrlInNewTab()
                            ->visible(fn (?FormModel $record) => $record && ($record->type === 'informal-market' || $record->business_unit === 'informal-market') && $record->cellphone)
                    ),
                Select::make('city')
                    ->label('Ciudad')
                    ->options([
                        'Chuquisaca' => 'Chuquisaca',
                        'Cochabamba' => 'Cochabamba',
                        'El Alto' => 'El Alto',
                        'La Paz' => 'La Paz',
                        'Montero' => 'Montero',
                        'Santa Cruz' => 'Santa Cruz',
                        'Tarija' => 'Tarija',
                        'Nacional' => 'Nacional',
                    ])
                    ->disabled(fn () => ! static::isSpecialUser()),
                Select::make('status')
                    ->label('Estado')
                    ->options([
                        'registered' => 'Registrado',
                        'pending' => 'Pendiente',
                        'used' => 'Pendiente de entrega (ECO)',
                        'invalidated' => 'Invalidado',
                        'delivered' => 'Entregado',
                    ])
                    ->default('registered')
                    ->required()
                    ->disabled(fn () => ! static::isSpecialUser())
                    ->hidden(fn () => ! static::isSpecialUser()),
                Select::make('type')
                    ->label('Tipo de Registro')
                    ->options([
                        'dismac' => 'Dismac',
                        'informal-market' => 'Mercado Informal',
                    ])
                    ->disabled(fn () => ! static::isSpecialUser())
                    ->hidden(fn () => ! static::isSpecialUser()),
                Select::make('branch_id')
                    ->label('Sucursal')
                    ->relationship('branch', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Model $record) => "{$record->name} - {$record->city}")
                    ->searchable()
                    ->preload()
                    ->disabled(fn () => ! static::isSpecialUser())
                    ->hidden(fn () => ! static::isSpecialUser()),
                Select::make('prize_id')
                    ->label('Premio Entregado')
                    ->relationship('prize', 'name')
                    ->searchable()
                    ->preload()
                    ->disabled(fn () => ! static::isSpecialUser())
                    ->hidden(fn () => ! static::isSpecialUser()),
                Forms\Components\TextInput::make('invoice_url')
                    ->label('URL de Factura (Enlace)')
                    ->url()
                    ->columnSpanFull()
                    ->disabled(fn () => ! static::isSpecialUser())
                    ->hidden(fn () => ! static::isSpecialUser()),
                Forms\Components\FileUpload::make('invoice_image')
                    ->label('Imagen Factura')
                    ->disk('public')
                    ->directory('temp-invoices')
                    ->image()
                    ->columnSpanFull()
                    ->disabled(fn () => ! static::isSpecialUser()),
                Textarea::make('invalidation_reason')
                    ->label('Razón de invalidación')
                    ->columnSpanFull()
                    ->visible(fn (?Model $record) => $record?->status === 'invalidated')
                    ->disabled(fn () => ! static::isSpecialUser()),
                Textarea::make('observations')
                    ->label('Observaciones')
                    ->columnSpanFull()
                    ->disabled(fn () => ! static::isSpecialUser()),
            ]);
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
                    ->searchable()
                    ->formatStateUsing(fn ($state) => $state ? "CI: {$state}" : '-'),
                Tables\Columns\TextColumn::make('city')
                    ->label('Ciudad')
                    ->icon('heroicon-m-map-pin')
                    ->searchable()
                    ->formatStateUsing(fn ($state) => $state ? "Ciudad: {$state}" : '-'),
                Tables\Columns\TextColumn::make('control_code')
                    ->label('Cód. Control')
                    ->icon('heroicon-m-qr-code')
                    ->fontFamily('mono')
                    ->copyable()
                    ->placeholder('-')
                    ->getStateUsing(fn (?FormModel $record) => $record?->control_code ?: $record?->sale?->control_code)
                    ->formatStateUsing(fn ($state) => $state ? "Cod. Control: {$state}" : '-')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function ($sub) use ($search) {
                            $sub->where('control_code', 'like', "%{$search}%")
                                ->orWhereHas('sale', fn ($q) => $q->where('control_code', 'like', "%{$search}%"));
                        });
                    }),
                Tables\Columns\TextColumn::make('sphere_color')
                    ->label('Esfera')
                    ->badge()
                    ->formatStateUsing(fn (?string $state, FormModel $record): string => $state ? "{$state}".($record->sphere_tier ? " ({$record->sphere_tier})" : '') : '-')
                    ->color(fn (?string $state): string => match ($state) {
                        'Roja' => 'danger',
                        'Plateada' => 'gray',
                        'Dorada' => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('prize.name')
                    ->label('Premio')
                    ->icon('heroicon-m-gift')
                    ->placeholder('Sin asignar')
                    ->badge()
                    ->color(fn ($state) => $state ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('business_unit')
                    ->label('Canal')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state ?: '-')
                    ->color(fn (?string $state): string => match ($state) {
                        'ECO' => 'info',
                        'RET' => 'gray',
                        'ACE' => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('pickupBranch.name')
                    ->label('Sucursal Recojo (ECO)')
                    ->icon('heroicon-m-building-storefront')
                    ->badge()
                    ->color('info')
                    ->placeholder('')
                    ->formatStateUsing(fn (?string $state, ?FormModel $record): ?string => $state ? "Recojo ECO: {$state}".($record?->pickupBranch?->city ? " ({$record->pickupBranch->city})" : '') : null),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'registered' => 'Registrado',
                        'pending' => 'Pendiente',
                        'used' => 'Pendiente de entrega (ECO)',
                        'invalidated' => 'Invalidado',
                        'delivered' => 'Entregado',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'registered' => 'warning',
                        'pending' => 'info',
                        'used' => 'purple',
                        'invalidated' => 'danger',
                        'delivered' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),

                Panel::make([
                    Stack::make([
                        Tables\Columns\TextColumn::make('cellphone')
                            ->label('Celular')
                            ->icon('heroicon-m-phone')
                            ->searchable()
                            ->copyable()
                            ->formatStateUsing(fn ($state) => $state ? "Cel: {$state}" : 'Cel: -'),
                        Tables\Columns\TextColumn::make('created_at')
                            ->label('Fecha')
                            ->icon('heroicon-m-calendar')
                            ->formatStateUsing(fn ($state) => $state ? 'Fecha: '.\Illuminate\Support\Carbon::parse($state)->format('d/m/Y H:i') : '-')
                            ->sortable(),
                        Tables\Columns\TextColumn::make('code')
                            ->label('Código')
                            ->icon('heroicon-m-ticket')
                            ->searchable()
                            ->copyable()
                            ->formatStateUsing(fn ($state) => $state ? "Código: {$state}" : 'Código: -'),
                        Tables\Columns\TextColumn::make('branch.name')
                            ->label('Sucursal')
                            ->icon('heroicon-m-map')
                            ->placeholder('Sucursal: No asignada')
                            ->formatStateUsing(fn ($state, ?FormModel $record) => "Sucursal: {$state}".($record?->branch?->city ? " ({$record->branch->city})" : '')),
                        Tables\Columns\TextColumn::make('pickupBranch.name')
                            ->label('Sucursal Recojo (ECO)')
                            ->icon('heroicon-m-building-storefront')
                            ->color('info')
                            ->visible(fn (?FormModel $record): bool => ! empty($record?->pickup_branch_id))
                            ->formatStateUsing(function ($state, ?FormModel $record) {
                                if (! $state) {
                                    return null;
                                }
                                $label = "Sucursal Recojo (ECO): {$state}".($record?->pickupBranch?->city ? " ({$record->pickupBranch->city})" : '');
                                $user = auth()->user();
                                if ($user && $user->isBranchAccount() && $record?->status === 'used' && $record->pickup_branch_id !== $user->branch_id) {
                                    $label .= ' — ⚠️ Recojo en otra sucursal (pedir cambio a Admin)';
                                }

                                return $label;
                            }),
                        Tables\Columns\TextColumn::make('business_unit')
                            ->label('Canal / UDN')
                            ->icon('heroicon-m-building-storefront')
                            ->placeholder('Canal UDN: No especificado')
                            ->formatStateUsing(fn ($state) => "Canal UDN: ".($state ?: 'No especificado')),
                        Tables\Columns\TextColumn::make('invoice_url')
                            ->label('Factura / Nota de Venta')
                            ->icon('heroicon-m-document-text')
                            ->formatStateUsing(fn ($state, ?FormModel $record) => ($record && $record->invoice_view_url) ? 'Factura/Nota de Venta: 📄 Ver / Descargar Documento' : 'Factura/Nota de Venta: Sin documento adjunto')
                            ->color(fn ($state, ?FormModel $record) => ($record && $record->invoice_view_url) ? 'primary' : 'gray')
                            ->url(fn (?FormModel $record) => $record?->invoice_view_url)
                            ->openUrlInNewTab(),
                        Tables\Columns\TextColumn::make('voucher')
                            ->label('Comprobante de Entrega / Transferencia')
                            ->icon('heroicon-m-check-badge')
                            ->formatStateUsing(function ($state, ?FormModel $record) {
                                if ($record && $record->voucher_view_url) {
                                    return 'Comprobante: ✅ Ver / Descargar Voucher';
                                }
                                if ($record && $record->status === 'delivered') {
                                    return 'Comprobante: Entregado sin comprobante digital';
                                }
                                return 'Comprobante: Sin comprobante';
                            })
                            ->color(fn ($state, ?FormModel $record) => ($record && $record->voucher_view_url) ? 'success' : 'gray')
                            ->url(fn (?FormModel $record) => $record?->voucher_view_url)
                            ->openUrlInNewTab(),
                        Tables\Columns\TextColumn::make('user.name')
                            ->label('Validación')
                            ->icon('heroicon-m-shield-check')
                            ->formatStateUsing(function ($state, ?FormModel $record) {
                                if (! $record) {
                                    return '-';
                                }

                                if ($record->type === 'dismac') {
                                    return $state ? "Validado Por: {$state}" : 'Validación: Automática (Registro Dismac)';
                                }

                                if ($state) {
                                    return "Validado Por: {$state}";
                                }

                                if ($record->status === 'pending') {
                                    return 'Validación: Pendiente de revisión';
                                }

                                return 'Validación: Registrado / Aprobado';
                            }),
                        Tables\Columns\TextColumn::make('invalidation_reason')
                            ->label('Motivo de Invalidación')
                            ->icon(fn ($state) => $state ? 'heroicon-m-exclamation-triangle' : null)
                            ->color('danger')
                            ->placeholder('')
                            ->formatStateUsing(fn ($state) => $state ? "Motivo Invalidación: {$state}" : null),
                        Tables\Columns\TextColumn::make('observations')
                            ->label('Observaciones')
                            ->icon('heroicon-m-chat-bubble-left-ellipsis')
                            ->wrap()
                            ->placeholder('Observaciones: Sin observaciones')
                            ->formatStateUsing(fn ($state) => "Observaciones: ".($state ?: 'Sin observaciones')),
                    ])->space(2),
                ])->collapsible(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'registered' => 'Registrado',
                        'pending' => 'Pendiente',
                        'used' => 'Pendiente de entrega (ECO)',
                        'invalidated' => 'Invalidado',
                        'delivered' => 'Entregado',
                    ]),
                Tables\Filters\SelectFilter::make('type')
                    ->label('Tipo de Registro')
                    ->options([
                        'dismac' => 'Dismac',
                        'informal-market' => 'Mercado Informal',
                    ]),
                Tables\Filters\SelectFilter::make('city')
                    ->label('Ciudad')
                    ->options([
                        'Chuquisaca' => 'Chuquisaca',
                        'Cochabamba' => 'Cochabamba',
                        'El Alto' => 'El Alto',
                        'La Paz' => 'La Paz',
                        'Montero' => 'Montero',
                        'Santa Cruz' => 'Santa Cruz',
                        'Tarija' => 'Tarija',
                        'Nacional' => 'Nacional',
                    ]),
                Tables\Filters\SelectFilter::make('business_unit')
                    ->label('Canal')
                    ->options([
                        'ECO' => 'ECO',
                        'RET' => 'RET',
                        'ACE' => 'ACE',
                        'WEB' => 'WEB',
                    ]),
                Tables\Filters\Filter::make('control_code')
                    ->form([
                        Forms\Components\TextInput::make('control_code')
                            ->label('Código de Control'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['control_code'],
                            fn (Builder $query, $value): Builder => $query->where(function ($sub) use ($value) {
                                $sub->where('control_code', 'like', "%{$value}%")
                                    ->orWhereHas('sale', fn ($q) => $q->where('control_code', 'like', "%{$value}%"));
                            })
                        );
                    }),
                Tables\Filters\SelectFilter::make('branch_id')
                    ->label('Sucursal')
                    ->relationship('branch', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Model $record) => "{$record->name} - {$record->city}")
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('prize_id')
                    ->label('Premio')
                    ->relationship('prize', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        DatePicker::make('created_from')
                            ->label('Desde'),
                        DatePicker::make('created_until')
                            ->label('Hasta'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if ($data['created_from'] ?? null) {
                            $indicators[] = Tables\Filters\Indicator::make('Desde '.Carbon::parse($data['created_from'])->format('d/m/Y'))
                                ->removeField('created_from');
                        }

                        if ($data['created_until'] ?? null) {
                            $indicators[] = Tables\Filters\Indicator::make('Hasta '.Carbon::parse($data['created_until'])->format('d/m/Y'))
                                ->removeField('created_until');
                        }

                        return $indicators;
                    }),
            ], layout: FiltersLayout::Modal)
            ->filtersFormColumns(2)
            ->filtersFormWidth('2xl')
            ->actions([
                Tables\Actions\Action::make('validar')
                    ->label('Validar')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->button()
                    ->requiresConfirmation()
                    ->modalHeading(fn (?FormModel $record) => '¿Está seguro de validar este registro? ('.($record?->name ?? '').')')
                    ->modalDescription(function (?FormModel $record) {
                        if (! $record) {
                            return '';
                        }
                        $invoiceLink = $record->invoice_view_url ?: '#';
                        $invoiceHtml = $invoiceLink !== '#' ? "<a href='{$invoiceLink}' target='_blank' style='color: #00aa38; text-decoration: underline; font-weight: bold;'>🔍 Ver Factura / Comprobante Adjunto</a>" : "<span style='color: #666;'>Sin adjunto</span>";

                        $isInformalMarket = ($record->type === 'informal-market' || $record->business_unit === 'informal-market');
                        $whatsappAnchor = '';
                        if ($isInformalMarket && $record->code) {
                            $waUrl = static::getValidateWhatsAppUrl($record);
                            $whatsappAnchor = "
                                <div style='grid-column: span 2; background: #e8f5e9; padding: 6px 10px; border-radius: 6px; border: 1px dashed #4caf50; margin-top: 4px;'>
                                    <a href='{$waUrl}' target='_blank' rel='noopener noreferrer' style='display: inline-flex; align-items: center; gap: 7px; background-color: #25D366; color: #ffffff !important; padding: 8px 14px; border-radius: 6px; font-weight: bold; text-decoration: none; font-size: 0.85rem; box-shadow: 0 2px 4px rgba(0,0,0,0.15); white-space: nowrap;'>
                                        <svg xmlns=\"http://www.w3.org/2000/svg\" width=\"18\" height=\"18\" fill=\"currentColor\" viewBox=\"0 0 24 24\" style=\"flex-shrink: 0;\"><path d=\"M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z\"/></svg>
                                        <span>Enviar código</span>
                                    </a>
                                </div>
                            ";
                        }

                        return new HtmlString("
                            <div style='padding: 1.2rem; background-color: #f7fffa; border-left: 4px solid #00aa38; border-radius: 8px; font-size: 0.95rem; margin-bottom: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                                <h4 style='margin: 0 0 8px 0; font-weight: bold; color: #111;'>👤 {$record->name}</h4>
                                <div style='display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 0.9rem;'>
                                    <p style='margin: 0; color: #444;'><b>🎫 CI:</b> {$record->ci_number}</p>
                                    <p style='margin: 0; color: #444;'><b>📱 Celular:</b> {$record->cellphone}</p>
                                    <p style='margin: 0; color: #444;'><b>📍 Ciudad:</b> {$record->city}</p>
                                    <p style='margin: 0; color: #444;'><b>🏪 Canal:</b> {$record->business_unit}</p>
                                    <p style='margin: 0;'><b>📄 Factura:</b> {$invoiceHtml}</p>
                                    <div style='grid-column: span 2; background: #e8f5e9; padding: 6px 10px; border-radius: 6px; border: 1px dashed #4caf50; margin-top: 4px;'>
                                        <p style='margin: 0; color: #166534;'><b>🔢 Código Ruleta:</b> <span style='font-family: monospace; font-size: 1.05rem; font-weight: bold;'>{$record->code}</span></p>
                                        <p style='margin: 2px 0 0 0; font-size: 0.82rem; color: #2e7d32;'>📲 Este es el código que se debe enviar por WhatsApp al cliente ({$record->cellphone}) para que ingrese y gire la ruleta.</p>
                                    </div>
                                    {$whatsappAnchor}
                                </div>
                            </div>
                            <p style='margin: 0; color: #555;'>¿Está seguro de validar este formulario? Al confirmarlo, su estado cambiará a <b>Registrado</b> y quedará habilitado para participar en la ruleta / lavadora.</p>
                        ");
                    })
                    ->modalSubmitActionLabel('Sí, validar registro')
                    ->visible(fn (?FormModel $record) => $record?->status === 'pending')
                    ->action(function (?FormModel $record) {
                        if (! $record) {
                            return;
                        }
                        $record->update([
                            'status' => 'registered',
                            'user_id' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title('Formulario Validado con Éxito')
                            ->body('Se validó el formulario correctamente y quedó listo para participar.')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\ViewAction::make()
                    ->slideOver(),
                Tables\Actions\EditAction::make()
                    ->slideOver()
                    ->visible(fn () => auth()->user()?->isAdmin() ?? false),
                Tables\Actions\Action::make('solicitar_datos')
                    ->label('Solicitar Datos')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('info')
                    ->button()
                    ->tooltip('Solicitar datos bancarios por WhatsApp')
                    ->url(fn (?FormModel $record) => $record ? static::getRequestBankDataWhatsAppUrl($record) : null)
                    ->openUrlInNewTab()
                    ->visible(fn (?FormModel $record) => $record && ($record->type === 'informal-market' || $record->business_unit === 'informal-market') && $record->status === 'used'),
                Tables\Actions\Action::make('entregar_premio')
                    ->label('Confirmar Transferencia')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->slideOver()
                    ->modalHeading(fn (?FormModel $record) => 'Confirmar Transferencia Bancaria: '.($record?->name ?? ''))
                    ->visible(fn (?FormModel $record) => $record && ($record->type === 'informal-market' || $record->business_unit === 'informal-market') && (in_array($record->status, ['used']) || ($record->status === 'registered' && $record->prize_id)))
                    ->form(function (?FormModel $record) {
                        if (! $record) {
                            return [];
                        }
                        $prizeName = $record->prize?->name ?? 'Premio Asignado';
                        $displayPrize = $prizeName;
                        if ($record->prize?->amount && ! preg_match('/(?:Bs|\$)\b/i', $prizeName)) {
                            $displayPrize .= ' (Bs. '.$record->prize->amount.')';
                        }
                        $branchName = $record->branch ? "{$record->branch->name} ({$record->branch->city})" : 'No asignada';
                        $isInformalMarket = $record->business_unit === 'informal-market';

                        return [
                            Placeholder::make('info_entrega')
                                ->label('')
                                ->content(new HtmlString("
                                    <div style='padding: 1.2rem; background-color: #f0fdf4; border-left: 4px solid #16a34a; border-radius: 8px; font-size: 0.95rem; margin-bottom: 10px;'>
                                        <h4 style='margin: 0 0 6px 0; font-weight: bold; color: #166534;'>🎁 {$displayPrize}</h4>
                                        <p style='margin: 0 0 4px 0; color: #374151;'><b>👤 Cliente:</b> {$record->name} (CI: {$record->ci_number})</p>
                                        <p style='margin: 0 0 4px 0; color: #374151;'><b>📱 Teléfono:</b> {$record->cellphone}</p>
                                        <p style='margin: 0 0 4px 0; color: #374151;'><b>🔢 Código:</b> {$record->code}</p>
                                        <p style='margin: 0 0 4px 0; color: #374151;'><b>🏢 Sucursal:</b> {$branchName}</p>
                                        ".($isInformalMarket ? "
                                            <p style='margin: 4px 0 0 0; color: #047857; font-weight: 600;'>ℹ️ Suba la foto del comprobante de transferencia bancaria para confirmar la entrega y archivar en S3 optimizado.</p>
                                            <div style='margin-top: 10px; padding-top: 8px; border-top: 1px dashed #86efac; display: flex; align-items: center; justify-content: space-between; gap: 8px;'>
                                                <span style='font-size: 0.82rem; color: #166534;'>¿Faltan datos bancarios del cliente?</span>
                                                <a href='".static::getRequestBankDataWhatsAppUrl($record)."' target='_blank' rel='noopener noreferrer' style='display: inline-flex; align-items: center; gap: 6px; background-color: #25D366; color: white !important; padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: bold; text-decoration: none;'>
                                                    💬 Solicitar Datos por WhatsApp
                                                </a>
                                            </div>
                                        " : "")."
                                    </div>
                                ")),
                            Forms\Components\FileUpload::make('voucher')
                                ->label($isInformalMarket ? 'Comprobante de Transferencia Bancaria (Foto/PDF)' : 'Comprobante de Entrega / Voucher')
                                ->disk('public')
                                ->directory('temp-vouchers')
                                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/jpg', 'application/pdf'])
                                ->maxSize(10240)
                                ->required(),
                            Textarea::make('observations')
                                ->label('Observaciones de Entrega')
                                ->placeholder($isInformalMarket ? 'Ej: Transferencia bancaria realizada con éxito' : 'Ej: Entregado en efectivo en sucursal / Transferencia confirmada'),
                        ];
                    })
                    ->action(function (array $data, FormModel $record) {
                        if (static::hasDeliveredPrizeToday($record->ci_number, $record->id)) {
                            $detail = static::getDeliveredPrizeTodayDetails($record->ci_number, $record->id);
                            Notification::make()
                                ->title('Límite diario de entrega alcanzado')
                                ->body("El cliente con CI {$record->ci_number} ya recibió 1 premio hoy{$detail}. Solo se puede entregar 1 premio por día por cédula de identidad.")
                                ->danger()
                                ->send();

                            return;
                        }

                        $voucherPath = $record->voucher;

                        if (!empty($data['voucher'])) {
                            try {
                                $uploadResult = FileUploadService::uploadOptimizedFile($data['voucher'], 'vouchers');
                                $voucherPath = $uploadResult['path'];
                            } catch (\Throwable $e) {
                                Notification::make()
                                    ->title('Error al procesar el comprobante')
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->send();
                                return;
                            }
                        }

                        $record->update([
                            'status' => 'delivered',
                            'voucher' => $voucherPath,
                            'observations' => !empty($data['observations'])
                                ? ($record->observations ? $record->observations."\n".$data['observations'] : $data['observations'])
                                : $record->observations,
                            'user_id' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title($record->business_unit === 'informal-market' ? 'Transferencia Bancaria Confirmada' : 'Premio Entregado con Éxito')
                            ->body('El comprobante fue optimizado y guardado en S3. El estado cambió a Entregado.')
                            ->success()
                            ->send();
                    }),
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
                            ->content(static::renderInvoicePreviewHtml($record?->invoice_view_url)),
                    ]),
                Tables\Actions\Action::make('asignar_premio_pos')
                    ->label('Asignar Premio (POS)')
                    ->icon('heroicon-o-gift')
                    ->color('primary')
                    ->button()
                    ->slideOver()
                    ->modalHeading(fn (?FormModel $record) => 'Asignar Premio Físico (POS): '.($record?->name ?? ''))
                    ->visible(fn (?FormModel $record) => $record
                        && $record->status === 'registered'
                        && empty($record->prize_id)
                        && strtoupper((string) $record->business_unit) !== 'ECO')
                    ->form(function (?FormModel $record) {
                        if (! $record) {
                            return [];
                        }
                        $userBranchId = auth()->user()?->branch_id;
                        $sphereLabel = $record->sphere_color
                            ? "Esfera {$record->sphere_color}".($record->sphere_tier ? " ({$record->sphere_tier})" : '')
                            : 'Sin esfera definida';
                        $purchaseDate = $record->sale?->sale_date
                            ? \Illuminate\Support\Carbon::parse($record->sale->sale_date)->format('d/m/Y H:i')
                            : ($record->created_at ? \Illuminate\Support\Carbon::parse($record->created_at)->format('d/m/Y H:i') : '-');
                        $agencyLabel = $record->sale?->city_agency ?: ($record->city ?: '-');

                        return [
                            Placeholder::make('info_pos')
                                ->label('')
                                ->content(new HtmlString("
                                    <div style='padding: 1rem; background-color: #eff6ff; border-left: 4px solid #2563eb; border-radius: 8px; font-size: 0.95rem; margin-bottom: 10px;'>
                                        <h4 style='margin: 0 0 6px 0; font-weight: bold; color: #1e40af;'>🔮 {$sphereLabel}</h4>
                                        <p style='margin: 0 0 4px 0; color: #374151;'><b>👤 Cliente:</b> {$record->name} (CI: {$record->ci_number})</p>
                                        <p style='margin: 0 0 4px 0; color: #374151;'><b>🔢 Cód. Control:</b> ".($record->control_code ?: '-')."</p>
                                        <p style='margin: 0 0 4px 0; color: #374151;'><b>📅 Fecha Compra:</b> {$purchaseDate}</p>
                                        <p style='margin: 0; color: #374151;'><b>🏪 Canal / Agencia:</b> ".($record->business_unit ?: '-')." — {$agencyLabel}</p>
                                    </div>
                                ")),
                            Placeholder::make('invoice_preview')
                                ->label('Previsualización de Factura')
                                ->content(static::renderInvoicePreviewHtml($record->invoice_view_url)),
                            Select::make('branch_id')
                                ->label('Sucursal / Punto de Canje')
                                ->options(Branch::orderBy('name')->get()->mapWithKeys(fn ($b) => [$b->id => "{$b->name} ({$b->channel}) - {$b->city}"]))
                                ->default($userBranchId)
                                ->disabled(fn () => filled($userBranchId))
                                ->dehydrated()
                                ->required()
                                ->live(),
                            Select::make('prize_id')
                                ->label('Premio a Entregar (según stock disponible)')
                                ->options(function (Get $get) use ($record, $userBranchId) {
                                    $branchId = $get('branch_id') ?: $userBranchId;
                                    if (! $branchId) {
                                        return [];
                                    }

                                    return static::eligiblePrizeOptions($record, $branchId);
                                })
                                ->required()
                                ->native(true),
                            Textarea::make('observations')
                                ->label('Observaciones (Opcional)')
                                ->placeholder('Ej: Premio entregado físicamente en caja / punto de canje')
                                ->rows(2),
                        ];
                    })
                    ->action(function (array $data, FormModel $record) {
                        $branchId = auth()->user()?->branch_id ?: ($data['branch_id'] ?? null);
                        $prizeId = $data['prize_id'] ?? null;

                        if (! $branchId || ! $prizeId) {
                            Notification::make()
                                ->title('Datos incompletos')
                                ->body('Debe seleccionar una sucursal y un premio válido.')
                                ->danger()
                                ->send();

                            return;
                        }

                        try {
                            DB::transaction(function () use ($record, $branchId, $prizeId, $data) {
                                $freshRecord = FormModel::with(['branch', 'prize'])->where('id', $record->id)->lockForUpdate()->first();
                                if (! $freshRecord) {
                                    throw new \RuntimeException('Formulario no encontrado.');
                                }

                                if ($freshRecord->status !== 'registered' || ! empty($freshRecord->prize_id)) {
                                    $branchInfo = $freshRecord->branch ? " en {$freshRecord->branch->name}" : '';
                                    $prizeInfo = $freshRecord->prize ? " ({$freshRecord->prize->name})" : '';
                                    throw new \RuntimeException("Esta factura ya tiene un premio asignado{$branchInfo}{$prizeInfo}. No puede participar 2 veces.");
                                }

                                $duplicateRedemption = FormModel::query()
                                    ->where('id', '!=', $freshRecord->id)
                                    ->where(function (Builder $q) use ($freshRecord) {
                                        if (! empty($freshRecord->control_code)) {
                                            $q->where('control_code', $freshRecord->control_code);
                                        }
                                        if (! empty($freshRecord->sale_id)) {
                                            $q->orWhere('sale_id', $freshRecord->sale_id);
                                        }
                                    })
                                    ->where(function (Builder $q) {
                                        $q->whereNotNull('prize_id')
                                            ->orWhereIn('status', ['delivered', 'used']);
                                    })
                                    ->lockForUpdate()
                                    ->first();

                                if ($duplicateRedemption) {
                                    throw new \RuntimeException("Esta factura ya tiene un premio asignado (Cód. Control: {$freshRecord->control_code}). No puede participar 2 veces.");
                                }

                                if (static::hasDeliveredPrizeToday($freshRecord->ci_number, $freshRecord->id)) {
                                    $detail = static::getDeliveredPrizeTodayDetails($freshRecord->ci_number, $freshRecord->id);
                                    throw new \RuntimeException("El cliente con CI {$freshRecord->ci_number} ya recibió 1 premio hoy{$detail}. Solo se puede entregar 1 premio por día por cédula de identidad.");
                                }

                                $user = auth()->user();
                                if ($user && $user->isBranchAccount()) {
                                    $user->loadMissing('branch');
                                    $allowedCities = array_map('mb_strtolower', static::cityAliasesFor($user->branch?->city));
                                    $formCity = mb_strtolower(trim((string) ($freshRecord->city ?: $freshRecord->sale?->city_agency)));
                                    if ($formCity !== '' && ! in_array($formCity, $allowedCities, true)) {
                                        throw new \RuntimeException("Esta compra fue realizada en {$freshRecord->city} y solo puede canjearse en sucursales de esa ciudad.");
                                    }
                                }

                                $alreadySubtracted = PrizeStockHistory::where('form_id', $freshRecord->id)
                                    ->where('type', 'subtraction')
                                    ->exists();

                                if ($alreadySubtracted) {
                                    throw new \RuntimeException('Ya se registró un descuento de stock para esta factura. No puede participar 2 veces.');
                                }

                                $prizeBranch = PrizeBranch::where('branch_id', $branchId)
                                    ->where('prize_id', $prizeId)
                                    ->lockForUpdate()
                                    ->first();

                                if (! $prizeBranch || $prizeBranch->stock <= 0) {
                                    throw new \RuntimeException('No hay stock disponible para este premio en la sucursal seleccionada.');
                                }

                                PrizeStockHistory::create([
                                    'prize_id' => $prizeId,
                                    'branch_id' => $branchId,
                                    'quantity' => -1,
                                    'type' => 'subtraction',
                                    'form_id' => $freshRecord->id,
                                    'user_id' => auth()->id(),
                                    'description' => "Entrega física POS para {$freshRecord->name}",
                                ]);

                                $freshRecord->update([
                                    'branch_id' => $branchId,
                                    'prize_id' => $prizeId,
                                    'user_id' => auth()->id(),
                                    'status' => 'delivered',
                                    'observations' => ! empty($data['observations'])
                                        ? ($freshRecord->observations ? $freshRecord->observations."\n".$data['observations'] : $data['observations'])
                                        : $freshRecord->observations,
                                ]);
                            });

                            Notification::make()
                                ->title('Premio Asignado y Entregado')
                                ->body('Se descontó 1 unidad del stock de la sucursal y se marcó el formulario como entregado.')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al asignar premio')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('marcar_entregado')
                    ->label('Marcar como entregado')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->slideOver()
                    ->modalHeading(fn (?FormModel $record) => 'Marcar como Entregado: '.($record?->name ?? ''))
                    ->modalDescription('¿Desea marcar este cupón como entregado?')
                    ->visible(fn (?FormModel $record) => $record && ($record->type === 'dismac' || $record->business_unit === 'dismac' || $record->business_unit === 'ECO') && in_array($record->status, ['used']) && (! auth()->user()?->isBranchAccount() || $record->pickup_branch_id === auth()->user()?->branch_id))
                    ->form(function (?FormModel $record) {
                        if (! $record) {
                            return [];
                        }
                        $couponCode = $record->assignedCode?->code ?? $record->assigned_code?->code ?? 'XXXXX';
                        $branchName = $record->branch?->name ?? ($record->city ?: 'X');
                        $placeholderText = "Ej: De la sucursal {$branchName} me dijeron que el cupón {$couponCode} ya fue canjeado exitosamente";

                        return [
                            Placeholder::make('info_dismac')
                                ->label('')
                                ->content(new HtmlString("
                                    <div style='padding: 1rem; background-color: #f0fdf4; border-left: 4px solid #16a34a; border-radius: 8px; font-size: 0.95rem; margin-bottom: 8px;'>
                                        <h4 style='margin: 0 0 4px 0; font-weight: bold; color: #166534;'>🎟️ Cupón Dismac: {$couponCode}</h4>
                                        <p style='margin: 0 0 2px 0; color: #374151;'><b>👤 Cliente:</b> {$record->name} (CI: {$record->ci_number})</p>
                                        <p style='margin: 0 0 2px 0; color: #374151;'><b>🏢 Sucursal:</b> {$branchName}</p>
                                        <p style='margin: 8px 0 0 0; color: #047857; font-size: 0.88rem; font-weight: 500;'>
                                            ¿Desea confirmar que el cliente ya utilizó y canjeó este cupón en Dismac? El estado se actualizará a <b>Entregado</b>.
                                        </p>
                                    </div>
                                ")),
                            Textarea::make('observations')
                                ->label('Observaciones (Opcional)')
                                ->placeholder($placeholderText)
                                ->rows(3),
                        ];
                    })
                    ->modalSubmitActionLabel('Sí, marcar como entregado')
                    ->action(function (array $data, FormModel $record) {
                        if (static::hasDeliveredPrizeToday($record->ci_number, $record->id)) {
                            $detail = static::getDeliveredPrizeTodayDetails($record->ci_number, $record->id);
                            Notification::make()
                                ->title('Límite diario de entrega alcanzado')
                                ->body("El cliente con CI {$record->ci_number} ya recibió 1 premio hoy{$detail}. Solo se puede entregar 1 premio por día por cédula de identidad.")
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->update([
                            'status' => 'delivered',
                            'observations' => ! empty($data['observations'])
                                ? ($record->observations ? $record->observations."\n".$data['observations'] : $data['observations'])
                                : $record->observations,
                            'user_id' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title('Cupón Dismac Marcado como Entregado')
                            ->body('El formulario se actualizó correctamente a estado Entregado.')
                            ->success()
                            ->send();
                    }),
                static::makeChangePrizeAction(),
                static::makeChangeEcoPickupBranchAction(),
                static::makeResetDeliveryAction(),
                static::makeCancelFormAction(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('export')
                    ->label('Exportar Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function ($livewire) {
                        $query = $livewire->getFilteredTableQuery();
                        $data = $query->with(['prize', 'branch', 'sale', 'user', 'assignedCode'])->get()->map(fn ($item) => [
                            'Fecha Registro' => $item->created_at?->format('d/m/Y H:i') ?? '',
                            'Cliente' => $item->name,
                            'CI' => $item->ci_number,
                            'Teléfono' => $item->cellphone,
                            'Ciudad' => $item->city,
                            'Código Control' => $item->control_code ?? $item->sale?->control_code ?? '',
                            'Esfera' => $item->sphere_color ? "{$item->sphere_color}".($item->sphere_tier ? " ({$item->sphere_tier})" : '') : '-',
                            'Estado' => match ($item->status) {
                                'registered' => 'Registrado',
                                'pending' => 'Pendiente de Validación',
                                'used' => 'Reventado / Pendiente de Recojo',
                                'delivered' => 'Entregado',
                                'invalidated' => 'Invalidado',
                                default => $item->status ?? '',
                            },
                            'Premio' => $item->prize?->name ?? 'Sin asignar',
                            'Valor Premio (Bs)' => $item->prize?->amount ?? 0,
                            'Sucursal' => $item->branch?->name ?? 'Sin asignar',
                            'Sucursal de Recojo' => $item->pickupBranch
                                ? "{$item->pickupBranch->name} ({$item->pickupBranch->city})"
                                : ($item->business_unit === 'ECO' ? 'Sin seleccionar' : '-'),
                            'Canal UDN' => $item->business_unit ?? '',
                            'Factura / Comprobante' => $item->invoice_view_url ?? '',
                            'Comprobante Voucher' => $item->voucher_view_url ?? '',
                            'Validado Por' => $item->user?->name ?? ($item->type === 'dismac' ? 'Automático (Dismac)' : ($item->status === 'pending' ? 'Pendiente' : 'Aprobado')),
                            'Observaciones' => $item->observations ?? '',
                            'Motivo Invalidación' => $item->invalidation_reason ?? '',
                        ]);

                        return (new FastExcel($data))->download('formularios_'.now()->format('Ymd_His').'.xlsx');
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                ]),
            ])
            ->recordClasses(fn (?FormModel $record): ?string => $record?->business_unit === 'ECO'
                ? 'bg-sky-50/70 dark:bg-sky-950/30 border-l-4 border-sky-500'
                : null)
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageForms::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['branch', 'pickupBranch', 'prize', 'sale.valid_sale_items', 'saleItem', 'user', 'assignedCode']);

        $user = auth()->user();
        if ($user && $user->isBranchAccount()) {
            $user->loadMissing('branch');
            $cityAliases = static::cityAliasesFor($user->branch?->city);

            $query->where(function (Builder $outer) use ($user, $cityAliases) {
                // 1. Formularios POS pendientes de la misma ciudad
                $outer->where(function (Builder $posQuery) use ($cityAliases) {
                    $posQuery->where('status', 'registered')
                        ->whereNull('branch_id');

                    if (! empty($cityAliases)) {
                        $posQuery->where(function (Builder $q) use ($cityAliases) {
                            $q->whereIn('city', $cityAliases)
                                ->orWhereHas('sale', fn (Builder $sq) => $sq->whereIn('city_agency', $cityAliases));
                        });
                    }
                })
                // 2. Formularios Ecommerce cuya sucursal de recojo seleccionada es esta sucursal
                ->orWhere(function (Builder $ecoQuery) use ($user) {
                    $ecoQuery->where('pickup_branch_id', $user->branch_id)
                        ->whereIn('status', ['registered', 'used']);
                });
            });
        }

        return $query;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    protected static function isSpecialUser(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function eligiblePrizeOptions(FormModel $record, string $branchId, ?string $excludePrizeId = null): array
    {
        $allow50InT2ForCristobal = Branch::where('id', $branchId)
            ->where('name', 'like', '%Cristóbal de Mendoza%')
            ->exists();

        $query = PrizeBranch::with('prize')
            ->where('branch_id', $branchId)
            ->where('stock', '>', 0)
            ->when($excludePrizeId, fn (Builder $q) => $q->where('prize_id', '!=', $excludePrizeId))
            ->whereHas('prize', function ($q) use ($record, $allow50InT2ForCristobal) {
                $q->where('active', 1)
                    ->where(function ($sq) use ($record, $allow50InT2ForCristobal) {
                        if ($record->sphere_tier === 'T1' || $record->sphere_color === 'Roja') {
                            $sq->whereIn('amount', [50, 100])->orWhere('amount', 0);
                        } elseif ($record->sphere_tier === 'T2' || $record->sphere_color === 'Plateada') {
                            $amounts = $allow50InT2ForCristobal ? [50, 100, 200, 500] : [100, 200, 500];
                            $sq->whereIn('amount', $amounts)->orWhere('amount', 0);
                        } elseif ($record->sphere_tier === 'T3' || $record->sphere_color === 'Dorada') {
                            $sq->whereBetween('amount', [200, 10000])->orWhere('amount', 0);
                        } else {
                            $sq->whereNotNull('amount');
                        }
                    });
            });

        return $query->get()->mapWithKeys(fn ($pb) => [
            $pb->prize_id => "{$pb->prize->name} (Bs. {$pb->prize->amount}) — Stock: {$pb->stock}",
        ])->toArray();
    }

    public static function resolveStockBranchId(FormModel $record): ?string
    {
        if (! empty($record->branch_id)) {
            return $record->branch_id;
        }

        if (strtoupper((string) $record->business_unit) === 'ECO') {
            return Branch::where('channel', 'ECOMMERCE')->value('id');
        }

        return null;
    }

    public static function makeChangePrizeAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('cambiar_premio')
            ->label('Cambiar Premio')
            ->icon('heroicon-o-arrows-right-left')
            ->color('warning')
            ->slideOver()
            ->modalHeading(fn (?FormModel $record) => 'Cambiar Premio: '.($record?->name ?? ''))
            ->visible(fn (?FormModel $record) => (auth()->user()?->isAdmin() ?? false)
                && $record
                && filled($record->prize_id)
                && $record->status !== 'invalidated')
            ->form(function (?FormModel $record) {
                if (! $record) {
                    return [];
                }

                $branchId = static::resolveStockBranchId($record);
                $currentPrize = $record->prize?->name ?? 'Sin premio';
                $sphereLabel = $record->sphere_color
                    ? "Esfera {$record->sphere_color}".($record->sphere_tier ? " ({$record->sphere_tier})" : '')
                    : 'Sin esfera definida';
                $branchLabel = $branchId ? (Branch::find($branchId)?->name ?? 'Sucursal') : 'Sin sucursal';

                return [
                    Placeholder::make('info_cambio_premio')
                        ->label('')
                        ->content(new HtmlString("
                            <div style='padding: 1rem; background-color: #fffbeb; border-left: 4px solid #f59e0b; border-radius: 8px; font-size: 0.92rem; margin-bottom: 8px;'>
                                <h4 style='margin: 0 0 6px 0; font-weight: bold; color: #92400e;'>🔄 Cambio de Premio (Admin)</h4>
                                <p style='margin: 0 0 4px 0; color: #374151;'><b>👤 Cliente:</b> {$record->name} (CI: {$record->ci_number})</p>
                                <p style='margin: 0 0 4px 0; color: #374151;'><b>✨ Esfera:</b> {$sphereLabel}</p>
                                <p style='margin: 0 0 4px 0; color: #374151;'><b>🏢 Sucursal Stock:</b> {$branchLabel}</p>
                                <p style='margin: 0; color: #374151;'><b>🎁 Premio Actual:</b> {$currentPrize}</p>
                            </div>
                        ")),
                    Select::make('new_prize_id')
                        ->label('Nuevo Premio (disponible para esta esfera)')
                        ->options(fn () => $branchId ? static::eligiblePrizeOptions($record, $branchId, $record->prize_id) : [])
                        ->required()
                        ->native(true),
                    Textarea::make('observations')
                        ->label('Motivo del cambio (Opcional)')
                        ->placeholder('Ej: Cambio autorizado por administración')
                        ->rows(2),
                ];
            })
            ->action(function (array $data, ?FormModel $record) {
                if (! $record || ! (auth()->user()?->isAdmin() ?? false)) {
                    return;
                }

                $newPrizeId = $data['new_prize_id'] ?? null;
                if (! $newPrizeId) {
                    Notification::make()->title('Debe seleccionar un nuevo premio.')->danger()->send();

                    return;
                }

                try {
                    DB::transaction(function () use ($record, $newPrizeId, $data) {
                        $freshRecord = FormModel::with('prize')->where('id', $record->id)->lockForUpdate()->first();
                        if (! $freshRecord || $freshRecord->status === 'invalidated' || empty($freshRecord->prize_id)) {
                            throw new \RuntimeException('Este registro no es elegible para cambio de premio.');
                        }

                        if ($freshRecord->prize_id === $newPrizeId) {
                            throw new \RuntimeException('El nuevo premio debe ser diferente al premio actual.');
                        }

                        $branchId = static::resolveStockBranchId($freshRecord);
                        if (! $branchId) {
                            throw new \RuntimeException('No se pudo determinar la sucursal de stock para este registro.');
                        }

                        $newPrizeBranch = PrizeBranch::with('prize')
                            ->where('branch_id', $branchId)
                            ->where('prize_id', $newPrizeId)
                            ->lockForUpdate()
                            ->first();

                        if (! $newPrizeBranch || $newPrizeBranch->stock <= 0 || ! $newPrizeBranch->prize) {
                            throw new \RuntimeException('No hay stock disponible para el nuevo premio seleccionado.');
                        }

                        $oldPrizeId = $freshRecord->prize_id;
                        $oldPrizeName = $freshRecord->prize?->name ?? $oldPrizeId;
                        $newPrizeName = $newPrizeBranch->prize->name;

                        // 1. Devolver +1 al premio anterior
                        PrizeStockHistory::create([
                            'prize_id' => $oldPrizeId,
                            'branch_id' => $branchId,
                            'quantity' => 1,
                            'type' => 'addition',
                            'form_id' => $freshRecord->id,
                            'user_id' => auth()->id(),
                            'description' => "Cambio de premio (devolución): {$oldPrizeName} → {$newPrizeName}",
                        ]);

                        // 2. Descontar -1 al nuevo premio
                        PrizeStockHistory::create([
                            'prize_id' => $newPrizeId,
                            'branch_id' => $branchId,
                            'quantity' => -1,
                            'type' => 'subtraction',
                            'form_id' => $freshRecord->id,
                            'user_id' => auth()->id(),
                            'description' => "Cambio de premio (asignación): {$oldPrizeName} → {$newPrizeName}",
                        ]);

                        $note = "Cambio de premio (Admin): {$oldPrizeName} → {$newPrizeName}";
                        if (! empty($data['observations'])) {
                            $note .= ' — '.$data['observations'];
                        }

                        $freshRecord->update([
                            'prize_id' => $newPrizeId,
                            'branch_id' => $branchId,
                            'observations' => $freshRecord->observations ? $freshRecord->observations."\n".$note : $note,
                        ]);
                    });

                    Notification::make()
                        ->title('Premio cambiado con éxito')
                        ->body('Se devolvió +1 al stock del premio anterior y se descontó -1 al nuevo premio.')
                        ->success()
                        ->send();
                } catch (\Throwable $e) {
                    Notification::make()
                        ->title('Error al cambiar premio')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public static function makeChangeEcoPickupBranchAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('cambiar_sucursal_eco')
            ->label('Cambiar Sucursal (ECO)')
            ->icon('heroicon-o-map-pin')
            ->color('info')
            ->slideOver()
            ->modalHeading(fn (?FormModel $record) => 'Cambiar Sucursal de Recojo (ECO): '.($record?->name ?? ''))
            ->visible(fn (?FormModel $record) => (auth()->user()?->isAdmin() ?? false)
                && $record
                && strtoupper((string) $record->business_unit) === 'ECO'
                && filled($record->pickup_branch_id)
                && in_array($record->status, ['registered', 'used'], true))
            ->form(function (?FormModel $record) {
                if (! $record) {
                    return [];
                }

                $currentBranch = $record->pickupBranch
                    ? "{$record->pickupBranch->name} ({$record->pickupBranch->city})"
                    : 'Sin sucursal seleccionada';
                $prizeName = $record->prize?->name ?? 'Sin premio asignado';

                return [
                    Placeholder::make('info_cambio_sucursal_eco')
                        ->label('')
                        ->content(new HtmlString("
                            <div style='padding: 1rem; background-color: #eff6ff; border-left: 4px solid #3b82f6; border-radius: 8px; font-size: 0.92rem; margin-bottom: 8px;'>
                                <h4 style='margin: 0 0 6px 0; font-weight: bold; color: #1e40af;'>📍 Cambio de Sucursal de Entrega (ECO)</h4>
                                <p style='margin: 0 0 4px 0; color: #374151;'><b>👤 Cliente:</b> {$record->name} (CI: {$record->ci_number})</p>
                                <p style='margin: 0 0 4px 0; color: #374151;'><b>🎁 Premio:</b> {$prizeName}</p>
                                <p style='margin: 0; color: #374151;'><b>🏢 Sucursal Recojo Actual:</b> {$currentBranch}</p>
                            </div>
                        ")),
                    Select::make('new_pickup_branch_id')
                        ->label('Nueva Sucursal de Recojo (ECO)')
                        ->options(fn () => Branch::where('channel', 'RETAIL')
                            ->when($record->pickup_branch_id, fn (Builder $q) => $q->where('id', '!=', $record->pickup_branch_id))
                            ->orderBy('city')
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (Branch $b) => [$b->id => "{$b->name} ({$b->city})"])
                            ->toArray())
                        ->required()
                        ->searchable(),
                    Textarea::make('observations')
                        ->label('Motivo del cambio (Opcional)')
                        ->placeholder('Ej: Cliente solicitó cambiar de sucursal por error al elegir')
                        ->rows(2),
                ];
            })
            ->action(function (array $data, ?FormModel $record) {
                if (! $record || ! (auth()->user()?->isAdmin() ?? false)) {
                    return;
                }

                $newBranchId = $data['new_pickup_branch_id'] ?? null;
                $newBranch = $newBranchId ? Branch::where('channel', 'RETAIL')->find($newBranchId) : null;

                if (! $newBranch) {
                    Notification::make()->title('Debe seleccionar una sucursal válida.')->danger()->send();

                    return;
                }

                if ($record->pickup_branch_id === $newBranch->id) {
                    Notification::make()->title('La nueva sucursal debe ser diferente a la actual.')->danger()->send();

                    return;
                }

                $oldBranchName = $record->pickupBranch?->name ?? 'Sin sucursal';
                $note = "Cambio sucursal recojo ECO (Admin): {$oldBranchName} → {$newBranch->name}";
                if (! empty($data['observations'])) {
                    $note .= ' — '.$data['observations'];
                }

                $record->update([
                    'pickup_branch_id' => $newBranch->id,
                    'observations' => $record->observations ? $record->observations."\n".$note : $note,
                ]);

                Notification::make()
                    ->title('Sucursal de recojo actualizada')
                    ->body("El pedido ECO ahora se recogerá en {$newBranch->name} ({$newBranch->city}).")
                    ->success()
                    ->send();
            });
    }

    public static function makeResetDeliveryAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('reset_delivery')
            ->label('Resetear Entrega')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Resetear Entrega y Premio')
            ->modalDescription('Esta acción dejará el formulario sin sucursal de entrega y sin premio (estado Registrado), manteniendo su color y nivel de esfera intactos para que un PDC pueda asignarlo nuevamente. Si ya tenía premio entregado, repondrá +1 al stock.')
            ->visible(fn (?FormModel $record) => (auth()->user()?->isAdmin() ?? false)
                && $record
                && strtoupper((string) $record->business_unit) !== 'ECO'
                && (
                    $record->status !== 'registered'
                    || $record->prize_id !== null
                    || $record->branch_id !== null
                    || $record->user_id !== null
                ))
            ->action(function (?FormModel $record) {
                if (! $record || ! (auth()->user()?->isAdmin() ?? false)) {
                    return;
                }

                DB::transaction(function () use ($record) {
                    $freshRecord = FormModel::where('id', $record->id)->lockForUpdate()->first();
                    if (! $freshRecord || strtoupper((string) $freshRecord->business_unit) === 'ECO') {
                        return;
                    }

                    $previousStatus = $freshRecord->status;
                    $assignedCode = $freshRecord->assignedCode
                        ?: ($freshRecord->code_id ? \App\Models\Code::find($freshRecord->code_id) : null);

                    $wasSubtracted = PrizeStockHistory::where('form_id', $freshRecord->id)
                        ->where('type', 'subtraction')
                        ->exists();

                    $alreadyRestored = PrizeStockHistory::where('form_id', $freshRecord->id)
                        ->where('prize_id', $freshRecord->prize_id)
                        ->where('type', 'addition')
                        ->exists();

                    $stockBranchId = static::resolveStockBranchId($freshRecord);

                    if ($freshRecord->prize_id && $stockBranchId && (in_array($previousStatus, ['used', 'delivered'], true) || $wasSubtracted) && ! $alreadyRestored) {
                        $prizeBranch = \App\Models\PrizeBranch::firstOrCreate([
                            'prize_id' => $freshRecord->prize_id,
                            'branch_id' => $stockBranchId,
                        ]);
                        $prizeBranch->increment('stock', 1);
                    }

                    // Limpiar historial de stock de este form para permitir nueva asignación sin bloqueo
                    PrizeStockHistory::where('form_id', $freshRecord->id)->delete();

                    if ($assignedCode && ($assignedCode->is_used || $assignedCode->status === 'used')) {
                        $assignedCode->update([
                            'is_used' => false,
                            'status' => 'available',
                            'used_at' => null,
                            'form_id' => null,
                        ]);
                    }

                    $freshRecord->update([
                        'status' => 'registered',
                        'prize_id' => null,
                        'code_id' => null,
                        'user_id' => null,
                        'branch_id' => null,
                        'voucher' => null,
                        'is_scratched' => false,
                    ]);
                });

                Notification::make()
                    ->title('Entrega Reseteada')
                    ->body('El formulario volvió a estado Registrado conservando su esfera, sin sucursal ni premio.')
                    ->success()
                    ->send();
            });
    }

    public static function makeCancelFormAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('anular')
            ->label('Anular')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->slideOver()
            ->modalHeading('Anulación de Formulario / Premio')
            ->modalDescription('Importante: Si este formulario ya tenía un premio asignado, el sistema devolverá automáticamente +1 al stock de ese premio. No es necesario agregarlo manualmente en la Matriz de Stock.')
            ->visible(fn (?FormModel $record) => $record && (
                in_array($record->status, ['registered', 'used', 'pending'], true)
                || ($record->status === 'delivered' && (auth()->user()?->isAdmin() ?? false))
            ))
            ->form([
                Textarea::make('invalidation_reason')
                    ->label('Motivo de la anulación')
                    ->required()
                    ->placeholder('Escriba el motivo detallado de la anulación aquí...'),
            ])
            ->action(function (array $data, ?FormModel $record) {
                if (! $record) {
                    return;
                }

                DB::transaction(function () use ($record, $data) {
                    $freshRecord = FormModel::where('id', $record->id)->lockForUpdate()->first();
                    if (! $freshRecord || $freshRecord->status === 'invalidated') {
                        return;
                    }

                    if ($freshRecord->status === 'delivered' && ! (auth()->user()?->isAdmin() ?? false)) {
                        return;
                    }

                    $previousStatus = $freshRecord->status;
                    $alreadyRestored = PrizeStockHistory::where('form_id', $freshRecord->id)
                        ->where('prize_id', $freshRecord->prize_id)
                        ->where('type', 'addition')
                        ->where('description', 'like', 'Anulación de premio%')
                        ->exists();

                    $assignedCode = $freshRecord->assignedCode
                        ?: ($freshRecord->code_id ? \App\Models\Code::find($freshRecord->code_id) : null);

                    $observations = $freshRecord->observations;
                    if ($assignedCode) {
                        $releaseNote = "[Cupón Dismac {$assignedCode->code} liberado tras anulación]";
                        $observations = $observations ? "{$observations}\n{$releaseNote}" : $releaseNote;
                    }

                    $freshRecord->update([
                        'status' => 'invalidated',
                        'invalidation_reason' => $data['invalidation_reason'],
                        'observations' => $observations,
                        'user_id' => auth()->id(),
                    ]);

                    $wasSubtracted = PrizeStockHistory::where('form_id', $freshRecord->id)
                        ->where('type', 'subtraction')
                        ->exists();

                    $stockBranchId = static::resolveStockBranchId($freshRecord);

                    // Si tenía premio, sucursal, consumió stock y no se ha repuesto antes:
                    if ($freshRecord->prize_id && $stockBranchId && (in_array($previousStatus, ['used', 'delivered'], true) || $wasSubtracted) && ! $alreadyRestored) {
                        PrizeStockHistory::create([
                            'prize_id' => $freshRecord->prize_id,
                            'branch_id' => $stockBranchId,
                            'quantity' => 1,
                            'type' => 'addition',
                            'form_id' => $freshRecord->id,
                            'user_id' => auth()->id(),
                            'description' => 'Anulación de premio - Reposición de stock'.($assignedCode ? " (Cupón {$assignedCode->code} liberado)" : ''),
                        ]);

                        // Si es tipo Dismac y tenía cupón asignado, liberarlo en la tabla codes
                        if ($assignedCode && ($assignedCode->is_used || $assignedCode->status === 'used')) {
                            $assignedCode->update([
                                'is_used' => false,
                                'status' => 'available',
                                'used_at' => null,
                                'form_id' => null,
                            ]);
                        }

                        Notification::make()
                            ->title('Formulario Anulado')
                            ->body('Se ha invalidado el formulario, repuesto el stock del premio'.($assignedCode ? ' y liberado el cupón Dismac.' : '.'))
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Formulario Anulado')
                            ->body('Se ha invalidado el formulario.')
                            ->warning()
                            ->send();
                    }
                });
            });
    }

    public static function hasDeliveredPrizeToday(?string $ciNumber, ?string $excludeFormId = null): bool
    {
        $ci = trim((string) $ciNumber);
        if ($ci === '' || preg_match('/^0+$/', $ci)) {
            return false;
        }

        return FormModel::query()
            ->where('ci_number', $ci)
            ->when($excludeFormId, fn (Builder $q) => $q->where('id', '!=', $excludeFormId))
            ->where('status', 'delivered')
            ->whereDate('updated_at', \Illuminate\Support\Carbon::today())
            ->exists();
    }

    public static function getDeliveredPrizeTodayDetails(?string $ciNumber, ?string $excludeFormId = null): string
    {
        $ci = trim((string) $ciNumber);
        if ($ci === '' || preg_match('/^0+$/', $ci)) {
            return '';
        }

        $previous = FormModel::query()
            ->with(['branch', 'pickupBranch'])
            ->where('ci_number', $ci)
            ->when($excludeFormId, fn (Builder $q) => $q->where('id', '!=', $excludeFormId))
            ->where('status', 'delivered')
            ->whereDate('updated_at', \Illuminate\Support\Carbon::today())
            ->latest('updated_at')
            ->first();

        if (! $previous) {
            return '';
        }

        $branchName = $previous->pickupBranch?->name ?: ($previous->branch?->name ?: 'otra sucursal');
        $time = $previous->updated_at ? $previous->updated_at->format('H:i') : '';
        $code = $previous->control_code ? "Cód. Control: {$previous->control_code}" : '';

        $parts = array_filter([
            $time ? "a las {$time}" : null,
            "en {$branchName}",
            $code ? "({$code})" : null,
        ]);

        return $parts ? ' '.implode(' ', $parts) : '';
    }

    public static function cityAliasesFor(?string $city): array
    {
        $normalized = mb_strtolower(trim((string) $city));

        return match ($normalized) {
            'santa cruz', 'santa cruz de la sierra', 'scz' => ['Santa Cruz', 'Santa Cruz de la Sierra', 'SCZ'],
            'cochabamba', 'cba' => ['Cochabamba', 'CBA'],
            'la paz', 'lpz', 'el alto' => ['La Paz', 'LPZ', 'El Alto'],
            'montero' => ['Montero'],
            'chuquisaca', 'sucre' => ['Chuquisaca', 'Sucre'],
            'tarija' => ['Tarija'],
            default => $city ? [$city] : [],
        };
    }

    public static function renderInvoicePreviewHtml(?string $url): HtmlString
    {
        if (empty($url)) {
            return new HtmlString("<div style='padding: 0.75rem; border-radius: 8px; background: rgba(255,255,255,0.04); color: #9ca3af; font-size: 0.85rem;'>Sin factura adjunta.</div>");
        }

        $safeUrl = e($url);
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $isImage = (bool) preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $path);
        $isPdf = (bool) preg_match('/\.pdf$/i', $path);

        if ($isImage) {
            $preview = "<img src='{$safeUrl}' alt='Factura' style='max-width: 100%; max-height: 360px; border-radius: 8px; border: 1px solid #374151; object-fit: contain; margin-bottom: 8px;' />";
        } elseif ($isPdf) {
            $preview = "<iframe src='{$safeUrl}' style='width: 100%; height: 360px; border-radius: 8px; border: 1px solid #374151; background: #fff; margin-bottom: 8px;'></iframe>";
        } else {
            return new HtmlString("
                <div style='padding: 0.9rem 1rem; border-radius: 8px; border: 1px solid #374151; background: rgba(59,130,246,0.08);'>
                    <p style='margin: 0 0 8px 0; color: #d1d5db; font-size: 0.85rem;'>
                        🧾 <b>Factura electrónica externa (SIAT / enlace web):</b> por seguridad del portal de Impuestos Nacionales no se puede incrustar aquí dentro.
                    </p>
                    <a href='{$safeUrl}' target='_blank' rel='noopener noreferrer' style='display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 6px; background: #2563eb; color: #fff; font-weight: 600; font-size: 0.85rem; text-decoration: none;'>
                        🔍 Abrir factura en nueva pestaña
                    </a>
                </div>
            ");
        }

        return new HtmlString("
            <div>
                {$preview}
                <a href='{$safeUrl}' target='_blank' rel='noopener noreferrer' style='display: inline-flex; align-items: center; gap: 6px; color: #60a5fa; font-weight: 600; font-size: 0.85rem; text-decoration: underline;'>
                    🔍 Abrir factura en nueva pestaña
                </a>
            </div>
        ");
    }

    public static function formatWhatsAppUrl(?string $phone, string $text): string
    {
        $cleanPhone = preg_replace('/[^0-9]/', '', (string) $phone);
        if (strlen($cleanPhone) === 8) {
            $cleanPhone = '591' . $cleanPhone;
        }

        return 'https://api.whatsapp.com/send?phone=' . $cleanPhone . '&text=' . rawurlencode($text);
    }

    public static function getValidateWhatsAppUrl(FormModel $record): string
    {
        $name = trim($record->name ?? '');
        $greeting = $name ? "¡Hola {$name}!\n" : '';
        $code = $record->code ?? '';

        $message = "{$greeting}¡Gracias por participar en Dismac Navidad!\n\n"
            . "Te informamos que tu registro fue validado correctamente. A continuación, te enviamos tu código de participación:\n\n"
            . "🔑Código de participación: {$code}\n\n"
            . "¡Mucha suerte y gracias por participar!";

        return static::formatWhatsAppUrl($record->cellphone, $message);
    }

    public static function getRequestBankDataWhatsAppUrl(FormModel $record): string
    {
        $name = trim($record->name ?? '');
        $greeting = $name ? "¡Hola {$name}!\n" : '';

        $message = "{$greeting}¡Gracias por participar en Dismac Navidad!\n\n"
            . "Para realizar la transferencia de tu premio, envíanos tu QR o datos bancarios a tu nombre o los siguientes datos:\n\n"
            . "Banco:\n\n"
            . "Número de cuenta:\n\n"
            . "Nombre completo del titular:\n\n"
            . "Numero de Ci:\n\n"
            . "Importante: El QR o la cuenta bancaria deben estar a nombre del ganador.\n\n"
            . "Una vez recibidos los datos, procederemos a realizar la transferencia de tu premio.";

        return static::formatWhatsAppUrl($record->cellphone, $message);
    }
}
