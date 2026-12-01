<?php

namespace App\Filament\Resources\Pedidos\Pages;

use App\Filament\Resources\Pedidos\PedidoResource;
use App\Services\PedidoService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreatePedido extends CreateRecord
{
    protected static string $resource = PedidoResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string
    {
        return 'Registrar pedido';
    }

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(PedidoService::class)->guardar($data);
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title('No se pudo registrar el pedido')
                ->body($exception->validator->errors()->first())
                ->send();

            throw $exception;
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Pedido registrado y existencias actualizadas correctamente';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}