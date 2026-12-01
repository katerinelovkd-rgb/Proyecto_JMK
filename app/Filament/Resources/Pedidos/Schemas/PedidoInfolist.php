<?php

namespace App\Filament\Resources\Pedidos\Schemas;

use App\Models\DetallePedido;
use App\Models\Pedido;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PedidoInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('nombre_pedido')
                    ->label('Pedido'),

                TextEntry::make('cliente.nombre_completo')
                    ->label('Cliente')
                    ->placeholder('-'),

                TextEntry::make('cliente.telefono')
                    ->label('Teléfono del cliente')
                    ->placeholder('Sin teléfono'),

                TextEntry::make('estado.tipo')
                    ->label('Estado')
                    ->badge()
                    ->placeholder('-'),

                RepeatableEntry::make('detalles')
                    ->label('Productos del pedido')
                    ->schema([
                        TextEntry::make('producto.nombre_producto')
                            ->label('Producto')
                            ->placeholder('-'),

                        TextEntry::make('cantidad')
                            ->label('Cantidad'),

                        TextEntry::make('precio_unitario')
                            ->label('Precio unitario')
                            ->money('MXN'),

                        TextEntry::make('importe')
                            ->label('Importe')
                            ->state(fn (DetallePedido $record): int => $record->cantidad * $record->precio_unitario)
                            ->money('MXN'),
                    ])
                    ->columns(4)
                    ->columnSpanFull(),

                TextEntry::make('total')
                    ->label('Total del pedido')
                    ->state(fn (Pedido $record) => $record->detalles->sum(fn (DetallePedido $detalle) => $detalle->cantidad * $detalle->precio_unitario))
                    ->money('MXN')
                    ->weight('bold'),

                TextEntry::make('created_at')
                    ->label('Fecha de registro')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-'),

                TextEntry::make('updated_at')
                    ->label('Última actualización')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-'),
            ])
            ->columns(2);
    }
}