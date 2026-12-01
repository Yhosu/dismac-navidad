<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PrizeResource\Pages;
use App\Models\Prize;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Layout\Panel;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PrizeResource extends Resource
{
    protected static ?string $model = Prize::class;

    protected static ?string $navigationIcon = 'heroicon-o-gift';

    protected static ?string $navigationGroup = 'Dismac Navidad';

    protected static ?string $navigationLabel = 'Premios';

    protected static ?string $modelLabel = 'Premio';

    protected static ?string $pluralModelLabel = 'Premios';

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('amount')
                    ->label('Monto / Valor')
                    ->numeric()
                    ->prefix('Bs.'),
                Forms\Components\Toggle::make('active')
                    ->label('Activo (Disponible para entrega)')
                    ->default(true),
                Forms\Components\Textarea::make('description')
                    ->label('Descripción')
                    ->maxLength(65535)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Monto')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('active')
                    ->label('Activo'),
                Panel::make([
                    Stack::make([
                        Tables\Columns\TextColumn::make('description')
                            ->label('Descripción')
                            ->icon('heroicon-m-information-circle')
                            ->formatStateUsing(fn ($state) => 'Descripción: '.($state ?: '-')),
                        Tables\Columns\TextColumn::make('created_at')
                            ->label('Creado el')
                            ->icon('heroicon-m-calendar')
                            ->formatStateUsing(fn ($state) => $state ? 'Creado el: '.\Illuminate\Support\Carbon::parse($state)->format('d/m/Y H:i') : '-')
                            ->sortable(),
                    ])->space(1),
                ])->collapsible(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make()->slideOver(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                ]),
            ]);
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManagePrizes::route('/'),
        ];
    }
}
