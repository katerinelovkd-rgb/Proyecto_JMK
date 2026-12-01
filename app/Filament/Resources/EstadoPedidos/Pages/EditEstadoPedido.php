<?php

namespace App\Filament\Resources\EstadoPedidos\Pages;

use App\Filament\Resources\EstadoPedidos\EstadoPedidoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEstadoPedido extends EditRecord
{
    protected static string $resource = EstadoPedidoResource::class;

    public function getTitle(): string
    {
        return 'Editar estado de pedido';
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label('Eliminar')
                ->requiresConfirmation()
                ->successNotificationTitle('Estado de pedido eliminado correctamente'),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Estado de pedido actualizado correctamente';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}