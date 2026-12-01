<?php

namespace App\Filament\Resources\DetallePedidos\Schemas;

use App\Models\DetallePedido;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class DetallePedidoInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('pedido.nombre_pedido')
                    ->label('Pedido')
                    ->placeholder('-'),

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
                    ->weight('bold')
                    ->state(
                        fn (DetallePedido $record): float =>
                            $record->cantidad * (float) $record->precio_unitario
                    )
                    ->money('MXN'),

                TextEntry::make('created_at')
                    ->label('Fecha de creación')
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