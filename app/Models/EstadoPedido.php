<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;

class EstadoPedido extends Model
{
    public const REGLA_TIPO = '/\A(?=.*\p{L})[^\p{N}\r\n]+\z/u';

    protected $table = 'estado_pedido';

    protected $primaryKey = 'id_estado_pedido';

    protected $fillable = [
        'tipo',
    ];

    protected static function booted(): void
    {
        static::saving(function (EstadoPedido $estado): void {
            Validator::make(['tipo' => $estado->tipo], [
                'tipo' => ['required', 'string', 'max:20', 'regex:'.self::REGLA_TIPO],
            ], [
                'tipo.regex' => 'El estado del pedido debe contener letras y no puede incluir números.',
            ])->validate();
        });
    }

    // Varios pedidos pueden tener el mismo estado actual.
    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'id_estado_pedido', 'id_estado_pedido');
    }
}
