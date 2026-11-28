<?php

namespace App\Filament\Resources\Clientes\Tables;

use App\Models\Cliente;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClientesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id_cliente')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('nombre')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('primer_apellido')
                    ->label('Primer apellido')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('segundo_apellido')
                    ->label('Segundo apellido')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('telefono')
                    ->label('Teléfono')
                    ->placeholder('Sin teléfono')
                    ->searchable()
                    ->copyable()
                    ->sortable(),
                TextColumn::make('pedidos_count')
                    ->label('Pedidos')
                    ->counts('pedidos')
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id_cliente')
            ->emptyStateHeading('No hay clientes registrados')
            ->filters([
                Filter::make('con_pedidos')
                    ->label('Solo clientes con pedidos')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->has('pedidos')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->label('Eliminar')
                    ->successNotificationTitle('Cliente eliminado correctamente')
                    ->before(function (DeleteAction $action, Cliente $record): void {
                        if ($record->pedidos()->exists()) {
                            Notification::make()->warning()->title('No se puede eliminar el cliente')
                                ->body('Tiene pedidos asociados.')->send();
                            $action->halt();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->successNotificationTitle('Clientes eliminados correctamente'),
                ]),
            ]);
    }
}
