<?php

namespace App\Filament\Resources\Pedidos\Pages;

use App\Filament\Resources\Pedidos\PedidoResource;
use App\Models\Pedido;
use App\Services\PedidoService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditPedido extends EditRecord
{
    protected static string $resource = PedidoResource::class;

    public function getTitle(): string
    {
        return 'Editar pedido';
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->label('Ver'),

            DeleteAction::make()
                ->label('Eliminar')
                ->requiresConfirmation()
                ->modalDescription('Se eliminarán los detalles y se devolverán al inventario las unidades descontadas por este pedido.')
                ->using(fn (Pedido $record): bool => app(PedidoService::class)->eliminar($record))
                ->successNotificationTitle('Pedido eliminado y existencias actualizadas'),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['detalles'] = $this->getRecord()->detalles()->get()->map(fn ($detalle) => [
            'id_detalle_pedido' => $detalle->getKey(),
            'id_producto' => $detalle->id_producto,
            'cantidad' => $detalle->cantidad,
            'precio_unitario' => $detalle->precio_unitario,
        ])->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(PedidoService::class)->guardar($data, $record);
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title('No se pudo actualizar el pedido')
                ->body($exception->validator->errors()->first())
                ->send();

            throw $exception;
        }
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Pedido actualizado y existencias ajustadas correctamente';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
