<?php

namespace App\Filament\Admin\Resources\Productos\Schemas;

use App\Models\Producto;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProductoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nombre_producto')
                    ->label('Nombre del producto')
                    ->placeholder('Ej. Café americano')
                    ->required()
                    ->maxLength(20)
                    ->regex(Producto::REGLA_NOMBRE)
                    ->unique(table: Producto::class, column: 'nombre_producto', ignoreRecord: true)
                    ->validationMessages([
                        'required' => 'El nombre del producto es obligatorio.',
                        'max' => 'El nombre no puede pasar de 20 caracteres.',
                        'regex' => 'El nombre del producto debe contener letras y no puede incluir números.',
                        'unique' => 'Ya existe un producto registrado con este nombre.',
                    ]),

                TextInput::make('precio')
                    ->label('Precio unitario')
                    ->placeholder('Ej. 45')
                    ->integer()
                    ->prefix('$')
                    ->minValue(0)
                    ->maxValue(999999)
                    ->required()
                    ->helperText('Ingresa un número entero, sin decimales.')
                    ->validationMessages([
                        'required' => 'El precio es obligatorio.',
                        'integer' => 'El precio debe ser un número entero, sin decimales.',
                        'min' => 'El precio no puede ser negativo.',
                        'max' => 'El precio no puede exceder $999,999.',
                    ]),
            ])
            ->columns(2);
    }
}