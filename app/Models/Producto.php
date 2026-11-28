<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class Producto extends Model
{
    public const REGLA_NOMBRE = '/\A(?=.*\p{L})[^\p{N}\r\n]+\z/u';

    protected $table = 'producto';

    protected $primaryKey = 'id_producto';

    protected $fillable = [
        'nombre_producto',
        'precio',
    ];

    protected $casts = [
        'precio' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Producto $producto): void {
            Validator::make(['nombre_producto' => $producto->nombre_producto], [
                'nombre_producto' => ['required', 'string', 'max:20', 'regex:'.self::REGLA_NOMBRE],
            ], [
                'nombre_producto.regex' => 'El nombre del producto debe contener letras y no puede incluir números.',
            ])->validate();

            if (! $producto->exists || ($producto->getAttributes()['precio'] ?? null) !== $producto->getRawOriginal('precio')) {
                Validator::make(['precio' => $producto->getAttributes()['precio'] ?? null], [
                    'precio' => ['required', 'integer', 'min:0', 'max:999999'],
                ], [
                    'precio.integer' => 'El precio debe ser un número entero, sin decimales.',
                ])->validate();
            }
        });
    }

    // El inventario de un producto sin pedidos se elimina en la misma transacción.
    // La clave foránea de detalle_pedido protege también la base de datos.
    public function delete()
    {
        return DB::transaction(function () {
            if (! $this->exists) {
                return null;
            }

            static::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($this->detalles()->exists()) {
                return false;
            }

            $this->inventarios()->delete();

            return parent::delete();
        });
    }

    // Un producto puede aparecer en varios renglones de pedidos.
    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'id_producto', 'id_producto');
    }

    // Los pedidos y los productos se conectan mediante detalle_pedido.
    public function pedidos(): BelongsToMany
    {
        return $this->belongsToMany(
            Pedido::class,
            'detalle_pedido',
            'id_producto',
            'id_pedido',
            'id_producto',
            'id_pedido'
        )->withPivot('id_detalle_pedido', 'cantidad', 'precio_unitario')
            ->withTimestamps();
    }

    // Propuesta 1:N para inventario. Consulta el supuesto en LEEME.md.
    public function inventarios(): HasMany
    {
        return $this->hasMany(Inventario::class, 'id_producto', 'id_producto');
    }
}
