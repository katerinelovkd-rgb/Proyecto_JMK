<?php

namespace App\Filament\Admin\Resources\Productos\Pages;

use App\Filament\Admin\Resources\Productos\ProductoResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditProducto extends EditRecord
{
    protected static string $resource = ProductoResource::class;

    public function getTitle(): string
    {
        return 'Editar producto';
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->label('Ver'),
            DeleteAction::make()
                ->label('Eliminar')
                ->successNotificationTitle('El producto se ha eliminado exitosamente'),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'El producto se ha editado exitosamente';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}