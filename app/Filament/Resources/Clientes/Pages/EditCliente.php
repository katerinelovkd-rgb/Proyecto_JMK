<?php

namespace App\Filament\Resources\Clientes\Pages;

use App\Filament\Resources\Clientes\ClienteResource;
use App\Filament\Resources\Clientes\Pages\Concerns\NotificaClienteDuplicado;
use App\Models\Cliente;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class EditCliente extends EditRecord
{
    use NotificaClienteDuplicado;

    protected static string $resource = ClienteResource::class;

    public function getTitle(): string
    {
        return 'Editar cliente';
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return parent::handleRecordUpdate($record, $data);
        } catch (ValidationException|UniqueConstraintViolationException $exception) {
            $this->notificarErrorCliente($exception);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->label('Ver'),
            DeleteAction::make()
                ->label('Eliminar')
                ->successNotificationTitle('Cliente eliminado correctamente')
                ->before(function (DeleteAction $action, Cliente $record): void {
                    if ($record->pedidos()->exists()) {
                        Notification::make()
                            ->warning()
                            ->title('No se puede eliminar el cliente')
                            ->body('Tiene pedidos asociados.')
                            ->send();

                        $action->halt();
                    }
                }),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Datos del cliente actualizados correctamente';
    }

    protected function getRedirectUrl(): string
    {
        return ClienteResource::getUrl('index');
    }
}