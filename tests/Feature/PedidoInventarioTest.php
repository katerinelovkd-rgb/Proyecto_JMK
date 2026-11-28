<?php

namespace Tests\Feature;

use App\Filament\Resources\Pedidos\Pages\ListPedidos;
use App\Models\Cliente;
use App\Models\EstadoPedido;
use App\Models\Inventario;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use App\Services\PedidoService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PedidoInventarioTest extends TestCase
{
    use RefreshDatabase;

    private Cliente $cliente;

    private EstadoPedido $estado;

    private Producto $producto;

    private Inventario $inventario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cliente = Cliente::create(['nombre' => 'Ana', 'primer_apellido' => 'López', 'segundo_apellido' => 'García', 'telefono' => '0000000001']);
        $this->estado = EstadoPedido::create(['tipo' => 'recibido']);
        $this->producto = Producto::create(['nombre_producto' => 'Ensalada', 'precio' => 80]);
        $this->inventario = Inventario::create(['id_producto' => $this->producto->getKey(), 'existencia' => 15]);
    }

    private function datos(array $detalles): array
    {
        return [
            'nombre_pedido' => 'Pedido de prueba',
            'id_cliente' => $this->cliente->getKey(),
            'id_estado_pedido' => $this->estado->getKey(),
            'detalles' => $detalles,
        ];
    }

    public function test_registro_descuenta_inventario_y_obtiene_precio_del_producto(): void
    {
        $pedido = app(PedidoService::class)->guardar($this->datos([
            ['id_producto' => $this->producto->getKey(), 'cantidad' => 4, 'precio_unitario' => 1],
        ]));

        $this->assertSame(11, $this->inventario->fresh()->existencia);
        $this->assertDatabaseHas('detalle_pedido', [
            'id_pedido' => $pedido->getKey(), 'cantidad' => 4, 'cantidad_descontada' => 4, 'precio_unitario' => 80,
        ]);
    }

    public function test_inventario_insuficiente_revierte_toda_la_operacion(): void
    {
        $otro = Producto::create(['nombre_producto' => 'Agua', 'precio' => 25]);
        Inventario::create(['id_producto' => $otro->getKey(), 'existencia' => 2]);

        try {
            app(PedidoService::class)->guardar($this->datos([
                ['id_producto' => $this->producto->getKey(), 'cantidad' => 3],
                ['id_producto' => $otro->getKey(), 'cantidad' => 1000],
            ]));
            $this->fail('El pedido excedía la existencia.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Inventario insuficiente', $exception->validator->errors()->first());
        }

        $this->assertSame(15, $this->inventario->fresh()->existencia);
        $this->assertDatabaseCount('pedido', 0);
        $this->assertDatabaseCount('detalle_pedido', 0);
    }

    public function test_editar_ajusta_solo_diferencias_y_eliminar_devuelve_stock(): void
    {
        $service = app(PedidoService::class);
        $pedido = $service->guardar($this->datos([
            ['id_producto' => $this->producto->getKey(), 'cantidad' => 5],
        ]));
        $detalle = $pedido->detalles()->firstOrFail();
        $this->producto->update(['precio' => 95]);

        $pedido = $service->guardar($this->datos([[
            'id_detalle_pedido' => $detalle->getKey(), 'id_producto' => $this->producto->getKey(), 'cantidad' => 8,
        ]]), $pedido);
        $this->assertSame(7, $this->inventario->fresh()->existencia);
        $this->assertSame(80, $detalle->fresh()->precio_unitario);

        $pedido = $service->guardar($this->datos([[
            'id_detalle_pedido' => $detalle->getKey(), 'id_producto' => $this->producto->getKey(), 'cantidad' => 2,
        ]]), $pedido);
        $this->assertSame(13, $this->inventario->fresh()->existencia);

        $this->assertTrue($service->eliminar($pedido));
        $this->assertSame(15, $this->inventario->fresh()->existencia);
        $this->assertDatabaseCount('detalle_pedido', 0);
        $this->assertDatabaseCount('pedido', 0);
    }

    public function test_eliminar_un_pedido_anterior_no_devuelve_stock_no_descontado(): void
    {
        $pedido = Pedido::create(collect($this->datos([]))->except('detalles')->all());
        $pedido->detalles()->create([
            'id_producto' => $this->producto->getKey(), 'cantidad' => 100, 'precio_unitario' => 80,
        ]);

        app(PedidoService::class)->eliminar($pedido);
        $this->assertSame(15, $this->inventario->fresh()->existencia);
    }

    public function test_no_se_elimina_producto_con_pedido_asociado(): void
    {
        app(PedidoService::class)->guardar($this->datos([
            ['id_producto' => $this->producto->getKey(), 'cantidad' => 1],
        ]));

        $this->assertFalse($this->producto->delete());
        $this->assertDatabaseHas('producto', ['id_producto' => $this->producto->getKey()]);
        $this->assertDatabaseHas('inventario', ['id_inventario' => $this->inventario->getKey(), 'existencia' => 14]);
    }

    public function test_producto_sin_pedido_se_puede_eliminar_junto_con_su_inventario(): void
    {
        $this->assertTrue($this->producto->delete());
        $this->assertDatabaseCount('producto', 0);
        $this->assertDatabaseCount('inventario', 0);
    }

    public function test_precio_decimal_no_es_valido(): void
    {
        $this->expectException(ValidationException::class);

        $this->producto->update(['precio' => 80.50]);
    }

    public function test_no_permite_numeros_en_nombre_del_producto_al_crear_o_editar(): void
    {
        foreach (['1212', 'Café 2'] as $nombre) {
            try {
                Producto::create(['nombre_producto' => $nombre, 'precio' => 30]);
                $this->fail('El nombre con números no debía guardarse.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('nombre_producto', $exception->errors());
            }
        }

        try {
            $this->producto->update(['nombre_producto' => 'Ensalada 2']);
            $this->fail('El nombre con números no debía actualizarse.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('nombre_producto', $exception->errors());
        }

        $this->assertSame('Ensalada', $this->producto->fresh()->nombre_producto);
        $this->assertDatabaseCount('producto', 1);
    }

    public function test_no_permite_numeros_en_estado_del_pedido_al_crear_o_editar(): void
    {
        foreach (['11', 'Etapa 2'] as $tipo) {
            try {
                EstadoPedido::create(['tipo' => $tipo]);
                $this->fail('El estado con números no debía guardarse.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('tipo', $exception->errors());
            }
        }

        try {
            $this->estado->update(['tipo' => 'Listo 2']);
            $this->fail('El estado con números no debía actualizarse.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('tipo', $exception->errors());
        }

        $this->assertSame('recibido', $this->estado->fresh()->tipo);
        $this->assertDatabaseCount('estado_pedido', 1);
    }

    public function test_cambiar_estado_desde_tabla_no_modifica_inventario_ni_detalles(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create());

        $pedido = app(PedidoService::class)->guardar($this->datos([
            ['id_producto' => $this->producto->getKey(), 'cantidad' => 4],
        ]));
        $nuevoEstado = EstadoPedido::create(['tipo' => 'en preparación']);

        Livewire::test(ListPedidos::class)
            ->call('updateTableColumnState', 'id_estado_pedido', (string) $pedido->getKey(), (string) $nuevoEstado->getKey())
            ->assertNotified('Estado del pedido actualizado correctamente');

        $this->assertEquals($nuevoEstado->getKey(), $pedido->fresh()->id_estado_pedido);
        $this->assertSame(11, $this->inventario->fresh()->existencia);
        $this->assertDatabaseHas('detalle_pedido', [
            'id_pedido' => $pedido->getKey(), 'cantidad' => 4, 'cantidad_descontada' => 4,
        ]);
    }

    public function test_usuarios_reciben_codigos_distintos(): void
    {
        $usuarios = User::factory()->count(2)->create();

        $this->assertStringStartsWith('USR-', $usuarios[0]->codigo_usuario);
        $this->assertNotSame($usuarios[0]->codigo_usuario, $usuarios[1]->codigo_usuario);
    }
}
