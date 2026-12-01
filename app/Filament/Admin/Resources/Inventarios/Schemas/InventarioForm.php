<?php

namespace App\Filament\Admin\Resources\Inventarios\Schemas;

use App\Models\Inventario;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InventarioForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('id_producto')
                    ->label('Producto')
                    ->placeholder('Selecciona un producto')
                    ->relationship('producto', 'nombre_producto')
                    ->searchable()
                    ->preload()
                    ->unique(table: Inventario::class, column: 'id_producto', ignoreRecord: true)
                    ->required()
                    ->validationMessages([
                        'required' => 'El producto es obligatorio.',
                        'unique' => 'Este producto ya existe en el inventario. Usa la opción Editar para aumentar existencias.',
                    ]),

                TextInput::make('existencia')
                    ->label('Existencia')
                    ->placeholder('Ej. 10')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(2147483647)
                    ->required()
                    ->validationMessages([
                        'required' => 'La existencia es obligatoria.',
                        'integer' => 'La existencia debe ser un número entero.',
                        'min' => 'La existencia no puede ser negativa.',
                        'max' => 'La existencia excede el valor máximo permitido.',
                    ]),
            ])
            ->columns(2);
    }
}