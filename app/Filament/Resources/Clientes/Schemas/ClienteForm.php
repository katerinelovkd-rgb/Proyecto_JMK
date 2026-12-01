<?php

namespace App\Filament\Resources\Clientes\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Validation\Rules\Unique;

class ClienteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nombre')
                    ->label('Nombre')
                    ->placeholder('Ej. Ana')
                    ->required()
                    ->maxLength(50)
                    ->regex('/^[\pL\s\'-]+$/u')
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get) => $rule
                            ->where('primer_apellido', $get('primer_apellido'))
                            ->where('segundo_apellido', $get('segundo_apellido')),
                    )
                    ->validationMessages([
                        'required' => 'El nombre es obligatorio.',
                        'max' => 'El nombre no puede pasar de 50 caracteres.',
                        'regex' => 'El nombre solo puede contener letras y espacios.',
                        'unique' => 'Este cliente ya está registrado.',
                    ]),

                TextInput::make('primer_apellido')
                    ->label('Primer apellido')
                    ->placeholder('Ej. López')
                    ->required()
                    ->maxLength(50)
                    ->regex('/^[\pL\s\'-]+$/u')
                    ->validationMessages([
                        'required' => 'El primer apellido es obligatorio.',
                        'max' => 'El primer apellido no puede pasar de 50 caracteres.',
                        'regex' => 'El primer apellido solo puede contener letras y espacios.',
                    ]),

                TextInput::make('segundo_apellido')
                    ->label('Segundo apellido')
                    ->placeholder('Ej. García')
                    ->required()
                    ->maxLength(50)
                    ->regex('/^[\pL\s\'-]+$/u')
                    ->validationMessages([
                        'required' => 'El segundo apellido es obligatorio.',
                        'max' => 'El segundo apellido no puede pasar de 50 caracteres.',
                        'regex' => 'El segundo apellido solo puede contener letras y espacios.',
                    ]),

                TextInput::make('telefono')
                    ->label('Teléfono')
                    ->placeholder('Ej. 5512345678')
                    ->tel()
                    ->numeric()
                    ->required()
                    ->minLength(10)
                    ->maxLength(10)
                    ->regex('/^[0-9]{10}$/')
                    ->validationMessages([
                        'required' => 'El teléfono es obligatorio.',
                        'numeric' => 'El teléfono solo puede contener números.',
                        'min' => 'El teléfono debe tener 10 dígitos.',
                        'max' => 'El teléfono no puede pasar de 10 dígitos.',
                        'regex' => 'El teléfono debe contener exactamente 10 dígitos.',
                    ]),
            ])
            ->columns(2);
    }
}