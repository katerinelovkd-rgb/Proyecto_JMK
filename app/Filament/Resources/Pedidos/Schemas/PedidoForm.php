<?php

namespace App\Filament\Resources\Pedidos\Schemas;

use App\Models\Cliente;
use App\Models\Producto;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PedidoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nombre_pedido')
                    ->label('Nombre del pedido')
                    ->placeholder('Ej. Pedido para llevar')
                    ->required()
                    ->maxLength(20)
                    ->columnSpanFull()
                    ->validationMessages([
                        'required' => 'El nombre del pedido es obligatorio.',
                        'max' => 'El nombre del pedido no puede pasar de 20 caracteres.',
                    ]),

                Select::make('id_cliente')
                    ->label('Cliente')
                    ->relationship(
                        name: 'cliente',
                        titleAttribute: 'nombre',
                    )
                    ->getOptionLabelFromRecordUsing(
                        fn (Cliente $record): string => $record->nombre_completo . ($record->telefono ? ' · ' . $record->telefono : ' · Sin teléfono')
                    )
                    ->searchable([
                        'nombre',
                        'primer_apellido',
                        'segundo_apellido',
                        'telefono',
                    ])
                    ->preload()
                    ->placeholder('Selecciona un cliente')
                    ->required()
                    ->validationMessages([
                        'required' => 'Debes seleccionar un cliente.',
                    ]),

                Select::make('id_estado_pedido')
                    ->label('Estado del pedido')
                    ->relationship(
                        name: 'estado',
                        titleAttribute: 'tipo',
                    )
                    ->searchable()
                    ->preload()
                    ->placeholder('Selecciona un estado')
                    ->required()
                    ->validationMessages([
                        'required' => 'Debes seleccionar un estado para el pedido.',
                    ]),

                Repeater::make('detalles')
                    ->label('Productos del pedido')
                    ->schema([
                        Hidden::make('id_detalle_pedido'),

                        Select::make('id_producto')
                            ->label('Producto')
                            ->placeholder('Selecciona un producto')
                            ->options(fn () => Producto::query()
                                ->orderBy('nombre_producto')
                                ->pluck('nombre_producto', 'id_producto'))
                            ->searchable()
                            ->required()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                            ->live()
                            ->afterStateUpdated(fn (Set $set, $state) => $set('precio_unitario', Producto::find($state)?->precio))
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
                            ->helperText(function (Get $get): ?string {
                                $producto = Producto::find($get('id_producto'));

                                return $producto ? 'Existencia actual: ' . $producto->inventarios()->sum('existencia') : null;
                            })
                            ->validationMessages([
                                'required' => 'La cantidad es obligatoria.',
                                'integer' => 'La cantidad debe ser un número entero.',
                                'min' => 'La cantidad debe ser al menos 1.',
                                'max' => 'La cantidad excede el límite permitido.',
                            ]),

                        TextInput::make('precio_unitario')
                            ->label('Precio unitario')
                            ->prefix('$')
                            ->integer()
                            ->readOnly()
                            ->dehydrated(false)
                            ->helperText('Se obtiene del producto seleccionado.'),
                    ])
                    ->columns(3)
                    ->defaultItems(1)
                    ->minItems(1)
                    ->required()
                    ->reorderable(false)
                    ->addActionLabel('Agregar producto')
                    ->columnSpanFull()
                    ->helperText('Las existencias se ajustarán automáticamente al guardar el pedido.')
                    ->validationMessages([
                        'required' => 'Debes agregar al menos un producto al pedido.',
                        'min' => 'Debes agregar al menos un producto al pedido.',
                    ]),
            ])
            ->columns(2);
    }
}