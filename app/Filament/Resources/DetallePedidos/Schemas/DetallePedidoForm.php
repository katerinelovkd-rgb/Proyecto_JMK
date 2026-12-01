<?php

namespace App\Filament\Resources\DetallePedidos\Schemas;

use App\Models\Producto;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class DetallePedidoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('id_pedido')
                    ->label('Pedido')
                    ->relationship(
                        name: 'pedido',
                        titleAttribute: 'nombre_pedido'
                    )
                    ->searchable()
                    ->preload()
                    ->placeholder('Selecciona un pedido')
                    ->required()
                    ->validationMessages([
                        'required' => 'Debes seleccionar un pedido.',
                    ]),

                Select::make('id_producto')
                    ->label('Producto')
                    ->relationship(
                        name: 'producto',
                        titleAttribute: 'nombre_producto'
                    )
                    ->searchable()
                    ->preload()
                    ->placeholder('Selecciona un producto')
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Set $set, $state): void {
                        $producto = filled($state)
                            ? Producto::find($state)
                            : null;

                        $set('precio_unitario', $producto?->precio);
                    })
                    ->validationMessages([
                        'required' => 'Debes seleccionar un producto.',
                    ]),

                TextInput::make('cantidad')
                    ->label('Cantidad')
                    ->placeholder('Ej. 1')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(2147483647)
                    ->default(1)
                    ->required()
                    ->validationMessages([
                        'required' => 'La cantidad es obligatoria.',
                        'integer' => 'La cantidad debe ser un número entero.',
                        'min' => 'La cantidad debe ser al menos 1.',
                        'max' => 'La cantidad excede el límite permitido.',
                    ]),

                TextInput::make('precio_unitario')
                    ->label('Precio unitario')
                    ->placeholder('Ej. 45')
                    ->integer()
                    ->prefix('$')
                    ->minValue(0)
                    ->maxValue(999999)
                    ->helperText('Se completa al seleccionar un producto.')
                    ->required()
                    ->validationMessages([
                        'required' => 'El precio unitario es obligatorio.',
                        'integer' => 'El precio unitario debe ser un número entero, sin decimales.',
                        'min' => 'El precio unitario no puede ser negativo.',
                        'max' => 'El precio unitario no puede exceder $999,999.',
                    ]),
            ])
            ->columns(2);
    }
}