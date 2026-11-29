<?php

namespace App\Filament\Resources\EstadoPedidos\Pages;

use App\Filament\Resources\EstadoPedidos\EstadoPedidoResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEstadoPedido extends CreateRecord
{
    protected static string $resource = EstadoPedidoResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string
    {
        return 'Registrar estado de pedido';
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Estado de pedido registrado correctamente';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}