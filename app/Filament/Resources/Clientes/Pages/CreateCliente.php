<?php

namespace App\Filament\Resources\Clientes\Pages;

use App\Filament\Resources\Clientes\ClienteResource;
use App\Filament\Resources\Clientes\Pages\Concerns\NotificaClienteDuplicado;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class CreateCliente extends CreateRecord
{
    use NotificaClienteDuplicado;

    protected static string $resource = ClienteResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string
    {
        return 'Registrar cliente';
    }

    protected function onValidationError(ValidationException $exception): void
    {
        Notification::make()
            ->danger()
            ->title('No se pudo registrar el cliente')
            ->body($exception->validator->errors()->first())
            ->send();
    }

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return parent::handleRecordCreation($data);
        } catch (ValidationException|UniqueConstraintViolationException $exception) {
            $this->notificarErrorCliente($exception);
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Cliente registrado correctamente';
    }

    protected function getRedirectUrl(): string
    {
        return ClienteResource::getUrl('index');
    }
}