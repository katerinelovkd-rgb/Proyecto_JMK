<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Cliente extends Model
{
    public const MENSAJE_DUPLICADO = 'El cliente ya está registrado';

    protected $table = 'cliente';

    protected $primaryKey = 'id_cliente';

    protected $fillable = [
        'nombre',
        'primer_apellido',
        'segundo_apellido',
        'telefono',
    ];

    protected static function booted(): void
    {
        static::saving(function (Cliente $cliente): void {
            foreach (['nombre', 'primer_apellido', 'segundo_apellido'] as $campo) {
                $cliente->{$campo} = Str::squish((string) $cliente->{$campo});
            }

            $cliente->telefono = trim((string) $cliente->telefono);

            $datos = Validator::make($cliente->only(['nombre', 'primer_apellido', 'segundo_apellido', 'telefono']), [
                'nombre' => ['required', 'string', 'max:50'],
                'primer_apellido' => ['required', 'string', 'max:50'],
                'segundo_apellido' => ['required', 'string', 'max:50'],
                'telefono' => ['required', 'regex:/^[0-9]{10}$/'],
            ], [
                'telefono.required' => 'El teléfono es obligatorio.',
                'telefono.regex' => 'El teléfono debe contener exactamente 10 dígitos.',
            ])->validate();

            if (self::yaRegistrado($datos, $cliente->exists ? $cliente->getKey() : null)) {
                throw ValidationException::withMessages(['telefono' => self::MENSAJE_DUPLICADO]);
            }
        });
    }

    public static function yaRegistrado(array $datos, ?int $excluir = null): bool
    {
        $normalizar = fn ($valor): string => Str::lower(Str::squish((string) $valor));

        // Un teléfono puede pertenecer a más de una persona. Solo se rechaza
        // la combinación completa, incluso si cambió el uso de mayúsculas.
        return self::query()
            ->where('telefono', trim((string) $datos['telefono']))
            ->when($excluir !== null, fn ($query) => $query->where('id_cliente', '!=', $excluir))
            ->get(['nombre', 'primer_apellido', 'segundo_apellido'])
            ->contains(fn (Cliente $cliente): bool =>
                $normalizar($cliente->nombre) === $normalizar($datos['nombre'])
                && $normalizar($cliente->primer_apellido) === $normalizar($datos['primer_apellido'])
                && $normalizar($cliente->segundo_apellido) === $normalizar($datos['segundo_apellido']));
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombre} {$this->primer_apellido} {$this->segundo_apellido}");
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(
            Pedido::class,
            'id_cliente',
            'id_cliente'
        );
    }
}
