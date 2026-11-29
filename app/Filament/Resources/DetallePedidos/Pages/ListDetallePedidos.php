<?php

namespace App\Filament\Resources\DetallePedidos\Pages;

use App\Filament\Resources\DetallePedidos\DetallePedidoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDetallePedidos extends ListRecords
{
    protected static string $resource = DetallePedidoResource::class;

    public function getTitle(): string
    {
        return 'Detalles de pedido';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Nuevo detalle de pedido'),
        ];
    }
}
