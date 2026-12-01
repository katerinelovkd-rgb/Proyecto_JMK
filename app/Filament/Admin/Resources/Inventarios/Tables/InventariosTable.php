<?php

namespace App\Filament\Admin\Resources\Inventarios\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InventariosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id_inventario')
                    ->label('ID Inventario')
                    ->sortable(),
                TextColumn::make('producto.nombre_producto')
                    ->label('Producto')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('existencia')
                    ->label('Existencia')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('id_inventario')
            ->emptyStateHeading('No hay registros de inventario')
            ->emptyStateDescription('Crea un nuevo registro para asignar existencias a un producto.')
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Ver'),
                EditAction::make()
                    ->label('Editar'),
                DeleteAction::make()
                    ->label('Eliminar')
                    ->successNotificationTitle('El inventario se ha eliminado exitosamente'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Eliminar seleccionados')
                        ->successNotificationTitle('Los registros de inventario se han eliminado exitosamente'),
                ]),
            ]);
    }
}