<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MaterialResource\Pages;
use App\Filament\Resources\MaterialResource\RelationManagers;
use App\Models\Material;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MaterialResource extends Resource
{
    protected static ?string $model = Material::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'Inventory';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Material Information')
                    ->schema([
                        Forms\Components\TextInput::make('item_name')
                            ->label('Item Name')
                            ->required()
                            ->maxLength(255),
                        
                        Forms\Components\TextInput::make('quantity')
                            ->label('Quantity')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->live(onBlur: true) // Auto-update status preview
                            ->afterStateUpdated(function ($state, $set) {
                                // Calculate and preview status based on quantity
                                $model = new Material(['quantity' => $state]);
                                $set('status_preview', $model->calculateStatus());
                            }),
                        
                        Forms\Components\Placeholder::make('status_preview')
                            ->label('Status (Auto-calculated)')
                            ->content(fn ($get) => 
                                $get('quantity') ? 
                                    (new Material(['quantity' => $get('quantity')]))->calculateStatus() : 
                                    'Enter quantity to see status'
                            )
                            ->extraAttributes(['class' => 'text-lg font-semibold']),
                        
                        Forms\Components\Hidden::make('status'), // Hidden field, auto-calculated
                        
                        Forms\Components\TextInput::make('unit')
                            ->label('Unit')
                            ->required()
                            ->maxLength(50)
                            ->placeholder('e.g., kg, pieces, liters'),
                        
                        Forms\Components\TextInput::make('location')
                            ->label('Location')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g., Warehouse A, Shelf 3'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('item_name')
                    ->label('Item Name')
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('quantity')
                    ->label('Quantity')
                    ->sortable()
                    ->color(fn (Material $record) => match ($record->status) {
                        Material::STATUS_CRITICAL => 'danger',
                        Material::STATUS_LOW => 'warning',
                        Material::STATUS_MEDIUM => 'info',
                        Material::STATUS_HIGH => 'success',
                        default => 'gray',
                    }),
                
                Tables\Columns\TextColumn::make('unit')
                    ->label('Unit')
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('location')
                    ->label('Location')
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Material::STATUS_CRITICAL => 'danger',
                        Material::STATUS_LOW => 'warning',
                        Material::STATUS_MEDIUM => 'info',
                        Material::STATUS_HIGH => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => $state),
                
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(Material::getStatusOptions()),
                
                Tables\Filters\Filter::make('critical_stock')
                    ->label('Critical Stock (≤10)')
                    ->query(fn (Builder $query): Builder => 
                        $query->where('quantity', '<=', 10)
                    ),
                
                Tables\Filters\Filter::make('low_stock')
                    ->label('Low Stock (≤50)')
                    ->query(fn (Builder $query): Builder => 
                        $query->where('quantity', '<=', 50)->where('quantity', '>', 10)
                    ),
            ])
            ->actions([
                Tables\Actions\Action::make('updateStatus')
                    ->label('Recalc Status')
                    ->icon('heroicon-o-arrow-path')
                    ->action(function (Material $record) {
                        $record->status = $record->calculateStatus();
                        $record->save();
                    })
                    ->color('gray')
                    ->size('sm'),
                
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('recalculateStatus')
                        ->label('Recalculate Status')
                        ->icon('heroicon-o-arrow-path')
                        ->action(function ($records) {
                            foreach ($records as $record) {
                                $record->status = $record->calculateStatus();
                                $record->save();
                            }
                        }),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMaterials::route('/'),
            'create' => Pages\CreateMaterial::route('/create'),
            'edit' => Pages\EditMaterial::route('/{record}/edit'),
        ];
    }
}