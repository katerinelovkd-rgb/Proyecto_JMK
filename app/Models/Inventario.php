<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;

class Inventario extends Model
{
    protected $table = 'inventario';

    protected $primaryKey = 'id_inventario';

    protected $fillable = [
        'id_producto',
        'existencia',
    ];

    protected $casts = [
        'existencia' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Inventario $inventario): void {
            if (! $inventario->exists || ($inventario->getAttributes()['existencia'] ?? null) !== $inventario->getRawOriginal('existencia')) {
                Validator::make(['existencia' => $inventario->getAttributes()['existencia'] ?? null], [
                    'existencia' => ['required', 'integer', 'min:0', 'max:2147483647'],
                ])->validate();
            }
        });
    }

    // Cada registro de inventario corresponde a un producto.
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }
}
