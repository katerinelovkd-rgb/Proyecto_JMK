<?php

namespace App\Filament\Resources\DetallePedidos\Pages;

use App\Filament\Resources\DetallePedidos\DetallePedidoResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDetallePedido extends CreateRecord
{
    protected static string $resource = DetallePedidoResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string
    {
        return 'Registrar detalle de pedido';
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Detalle de pedido registrado correctamente';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}