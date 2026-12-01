<?php

namespace App\Filament\Resources\DetallePedidos\Pages;

use App\Filament\Resources\DetallePedidos\DetallePedidoResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditDetallePedido extends EditRecord
{
    protected static string $resource = DetallePedidoResource::class;

    public function getTitle(): string
    {
        return 'Editar detalle de pedido';
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->label('Ver'),

            DeleteAction::make()
                ->label('Eliminar')
                ->requiresConfirmation()
                ->successNotificationTitle('Detalle de pedido eliminado correctamente'),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Detalle de pedido actualizado correctamente';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}