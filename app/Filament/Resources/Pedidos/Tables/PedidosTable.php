<?php

namespace App\Filament\Resources\Pedidos\Tables;

use App\Filament\Resources\Pedidos\PedidoResource;
use App\Models\Cliente;
use App\Models\EstadoPedido;
use App\Models\Pedido;
use App\Services\PedidoService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PedidosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre_pedido')
                    ->label('Pedido')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('cliente.telefono')
                    ->label('Teléfono del cliente')
                    ->placeholder('Sin teléfono')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('cliente.nombre')
                    ->label('Cliente')
                    ->placeholder('-')
                    ->formatStateUsing(
                        fn (Pedido $record): string => trim(
                            ($record->cliente?->nombre ?? '') . ' ' .
                            ($record->cliente?->primer_apellido ?? '') . ' ' .
                            ($record->cliente?->segundo_apellido ?? '')
                        )
                    )
                    ->searchable([
                        'nombre',
                        'primer_apellido',
                        'segundo_apellido',
                    ])
                    ->sortable(),

                SelectColumn::make('id_estado_pedido')
                    ->label('Estado del pedido')
                    ->options(fn (): array => EstadoPedido::query()
                        ->orderBy('id_estado_pedido')
                        ->pluck('tipo', 'id_estado_pedido')
                        ->toArray())
                    ->selectablePlaceholder(false)
                    ->rules(['required', 'integer', 'exists:estado_pedido,id_estado_pedido'])
                    ->disabled(fn (Pedido $record): bool => ! PedidoResource::canEdit($record))
                    ->searchable(
                        query: fn (Builder $query, string $search): Builder => $query->whereHas(
                            'estado',
                            fn (Builder $estado): Builder => $estado->where('tipo', 'like', '%' . $search . '%')
                        )
                    )
                    ->afterStateUpdated(function (): void {
                        Notification::make()
                            ->title('Estado del pedido actualizado correctamente')
                            ->success()
                            ->send();
                    })
                    ->sortable(),

                TextColumn::make('detalles_count')
                    ->label('Productos')
                    ->counts('detalles')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('id_cliente')
                    ->label('Cliente')
                    ->placeholder('Todos')
                    ->relationship('cliente', 'nombre')
                    ->getOptionLabelFromRecordUsing(
                        fn (Cliente $record): string => $record->nombre_completo . ($record->telefono ? ' · ' . $record->telefono : ' · Sin teléfono')
                    )
                    ->searchable([
                        'nombre',
                        'primer_apellido',
                        'segundo_apellido',
                        'telefono',
                    ])
                    ->preload(),

                SelectFilter::make('id_estado_pedido')
                    ->label('Estado del pedido')
                    ->placeholder('Todos')
                    ->relationship('estado', 'tipo')
                    ->searchable()
                    ->preload(),
            ])
            ->deferFilters(false)
            ->filtersTriggerAction(
                fn (Action $action) => $action
                    ->button()
                    ->label('Filtros')
            )
            ->recordActions([
                ViewAction::make()
                    ->label('Ver'),

                EditAction::make()
                    ->label('Editar'),

                DeleteAction::make()
                    ->label('Eliminar')
                    ->requiresConfirmation()
                    ->modalDescription('Se eliminarán los detalles y se devolverán al inventario las unidades descontadas por este pedido.')
                    ->using(fn (Pedido $record): bool => app(PedidoService::class)->eliminar($record))
                    ->successNotificationTitle('Pedido eliminado y existencias actualizadas'),
            ])
            ->defaultSort('id_pedido', 'desc')
            ->emptyStateHeading('Aún no hay pedidos')
            ->emptyStateDescription('Cuando registres un pedido aparecerá aquí.');
    }
}