<?php

namespace App\Filament\Resources\EstadoPedidos\Schemas;

use App\Models\EstadoPedido;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EstadoPedidoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('tipo')
                    ->label('Estado del pedido')
                    ->placeholder('Ej. en preparación')
                    ->required()
                    ->maxLength(20)
                    ->regex(EstadoPedido::REGLA_TIPO)
                    ->unique(ignoreRecord: true)
                    ->validationMessages([
                        'required' => 'El estado es obligatorio.',
                        'max' => 'El estado no puede pasar de 20 caracteres.',
                        'regex' => 'El estado del pedido debe contener letras y no puede incluir números.',
                        'unique' => 'Ese estado ya existe.',
                    ]),
            ]);
    }
}
