<?php

namespace App\Filament\Admin\Resources\Inventarios\Pages;

use App\Filament\Admin\Resources\Inventarios\InventarioResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditInventario extends EditRecord
{
    protected static string $resource = InventarioResource::class;

    public function getTitle(): string
    {
        return 'Editar inventario';
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->label('Ver'),
            DeleteAction::make()
                ->label('Eliminar')
                ->successNotificationTitle('El inventario se ha eliminado exitosamente'),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'El inventario se ha editado exitosamente';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}