<?php

namespace App\Filament\Resources\Clientes\Pages\Concerns;

use App\Models\Cliente;
use Filament\Notifications\Notification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

trait NotificaClienteDuplicado
{
    protected function notificarErrorCliente(ValidationException|UniqueConstraintViolationException $exception): never
    {
        $mensaje = $exception instanceof UniqueConstraintViolationException
            ? Cliente::MENSAJE_DUPLICADO
            : ($exception->errors()['telefono'][0] ?? null);

        if ($mensaje === null) {
            throw $exception;
        }

        if ($mensaje === Cliente::MENSAJE_DUPLICADO) {
            Notification::make()
                ->title(Cliente::MENSAJE_DUPLICADO)
                ->body('Ya existe un cliente con el mismo nombre, apellidos y teléfono.')
                ->warning()
                ->send();
        }

        throw ValidationException::withMessages(['data.telefono' => $mensaje]);
    }
}
