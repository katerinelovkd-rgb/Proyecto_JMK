<?php

namespace App\Services;

use App\Models\DetallePedido;
use App\Models\Inventario;
use App\Models\Pedido;
use App\Models\Producto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PedidoService
{
    public function guardar(array $data, ?Pedido $pedido = null): Pedido
    {
        $data = Validator::make(['data' => $data], [
            'data.nombre_pedido' => ['required', 'string', 'max:20'],
            'data.id_cliente' => ['required', 'integer', 'exists:cliente,id_cliente'],
            'data.id_estado_pedido' => ['required', 'integer', 'exists:estado_pedido,id_estado_pedido'],
            'data.detalles' => ['required', 'array', 'min:1'],
            'data.detalles.*.id_detalle_pedido' => ['nullable', 'integer', 'distinct'],
            'data.detalles.*.id_producto' => ['required', 'integer', 'distinct', 'exists:producto,id_producto'],
            'data.detalles.*.cantidad' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ], [
            'data.detalles.required' => 'Agrega al menos un producto al pedido.',
            'data.detalles.*.id_producto.distinct' => 'No repitas el mismo producto en el pedido.',
            'data.detalles.*.cantidad.integer' => 'La cantidad debe ser un número entero.',
            'data.detalles.*.cantidad.min' => 'La cantidad debe ser mayor que cero.',
        ])->validate()['data'];

        return DB::transaction(function () use ($data, $pedido): Pedido {
            $pedido = $pedido
                ? Pedido::query()->whereKey($pedido->getKey())->lockForUpdate()->firstOrFail()
                : new Pedido();

            $anteriores = $pedido->exists
                ? $pedido->detalles()->lockForUpdate()->get()->keyBy('id_detalle_pedido')
                : collect();

            $reservado = $this->reservas($anteriores);
            $solicitado = [];

            foreach ($data['detalles'] as $detalle) {
                $id = (int) $detalle['id_producto'];
                $solicitado[$id] = (int) $detalle['cantidad'];

                if (filled($detalle['id_detalle_pedido'] ?? null)
                    && ! $anteriores->has((int) $detalle['id_detalle_pedido'])) {
                    $this->error('Uno de los detalles no pertenece a este pedido.');
                }
            }

            $productos = $this->ajustarExistencias($reservado, $solicitado);

            $pedido->fill(collect($data)->only(['nombre_pedido', 'id_cliente', 'id_estado_pedido'])->all());
            $pedido->save();

            $conservar = [];

            foreach ($data['detalles'] as $detalle) {
                $productoId = (int) $detalle['id_producto'];
                $cantidad = (int) $detalle['cantidad'];
                $original = $anteriores->get((int) ($detalle['id_detalle_pedido'] ?? 0));

                // Conserva el precio histórico si el producto de ese renglón no cambió.
                $precio = $original && (int) $original->id_producto === $productoId
                    ? $original->precio_unitario
                    : $productos->get($productoId)->precio;

                $registro = $original ?? new DetallePedido();
                $registro->fill([
                    'id_pedido' => $pedido->getKey(),
                    'id_producto' => $productoId,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'cantidad_descontada' => $cantidad,
                ]);
                $registro->save();
                $conservar[] = $registro->getKey();
            }

            $pedido->detalles()->whereNotIn('id_detalle_pedido', $conservar)->delete();

            return $pedido;
        }, 3);
    }

    public function eliminar(Pedido $pedido): bool
    {
        return DB::transaction(function () use ($pedido): bool {
            $pedido = Pedido::query()->whereKey($pedido->getKey())->lockForUpdate()->firstOrFail();
            $detalles = $pedido->detalles()->lockForUpdate()->get();

            // Solo se devuelven cantidades que realmente se descontaron.
            $this->ajustarExistencias($this->reservas($detalles), []);
            $pedido->detalles()->delete();

            return (bool) $pedido->delete();
        }, 3);
    }

    private function reservas(Collection $detalles): array
    {
        $reservado = [];

        foreach ($detalles as $detalle) {
            $id = (int) $detalle->id_producto;
            $reservado[$id] = ($reservado[$id] ?? 0) + (int) $detalle->cantidad_descontada;
        }

        return $reservado;
    }

    private function ajustarExistencias(array $reservado, array $solicitado): Collection
    {
        $ids = array_unique(array_merge(array_keys($reservado), array_keys($solicitado)));
        sort($ids, SORT_NUMERIC);

        // Se bloquean los productos en un orden estable para serializar las ventas
        // y sus eliminaciones; también se bloquean los registros de inventario.
        $productos = Producto::query()->whereKey($ids)->orderBy('id_producto')
            ->lockForUpdate()->get()->keyBy('id_producto');
        $inventarios = Inventario::query()->whereIn('id_producto', $ids)
            ->orderBy('id_producto')->orderBy('id_inventario')
            ->lockForUpdate()->get()->groupBy('id_producto');

        foreach ($ids as $id) {
            $producto = $productos->get($id);
            $registros = $inventarios->get($id, collect());
            $diferencia = ($solicitado[$id] ?? 0) - ($reservado[$id] ?? 0);
            $disponible = (int) $registros->sum('existencia');

            if (! $producto) {
                $this->error('Uno de los productos seleccionados ya no existe.');
            }

            if ($diferencia > 0 && $diferencia > $disponible) {
                $this->error("Inventario insuficiente para {$producto->nombre_producto}. Disponibles: {$disponible}; unidades adicionales solicitadas: {$diferencia}.");
            }

            if ($diferencia > 0) {
                foreach ($registros as $registro) {
                    $descontar = min($diferencia, max(0, $registro->existencia));
                    $registro->decrement('existencia', $descontar);
                    $diferencia -= $descontar;

                    if ($diferencia === 0) {
                        break;
                    }
                }
            } elseif ($diferencia < 0) {
                if ($registro = $registros->first()) {
                    $registro->increment('existencia', -$diferencia);
                } else {
                    Inventario::create(['id_producto' => $id, 'existencia' => -$diferencia]);
                }
            }
        }

        return $productos;
    }

    private function error(string $mensaje): never
    {
        throw ValidationException::withMessages(['data.detalles' => $mensaje]);
    }
}
