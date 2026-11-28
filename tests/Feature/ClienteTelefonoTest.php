<?php

namespace Tests\Feature;

use App\Filament\Resources\Clientes\Pages\CreateCliente;
use App\Filament\Resources\Clientes\Pages\EditCliente;
use App\Models\Cliente;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ClienteTelefonoTest extends TestCase
{
    use RefreshDatabase;

    private function datos(array $cambios = []): array
    {
        return array_replace([
            'nombre' => 'Ana',
            'primer_apellido' => 'López',
            'segundo_apellido' => 'García',
            'telefono' => '0000000001',
        ], $cambios);
    }

    public function test_rechaza_registro_duplicado_incluso_con_mayusculas(): void
    {
        Cliente::create($this->datos());

        try {
            Cliente::create($this->datos(['nombre' => ' ANA ', 'primer_apellido' => 'LÓPEZ']));
            $this->fail('El cliente duplicado no debía guardarse.');
        } catch (ValidationException $exception) {
            $this->assertSame(Cliente::MENSAJE_DUPLICADO, $exception->errors()['telefono'][0]);
        }

        $this->assertDatabaseCount('cliente', 1);
    }

    public function test_permite_mismo_telefono_con_nombre_distinto_y_mismo_nombre_con_telefono_distinto(): void
    {
        Cliente::create($this->datos());
        Cliente::create($this->datos(['nombre' => 'Luis']));
        Cliente::create($this->datos(['telefono' => '0000000002']));

        $this->assertDatabaseCount('cliente', 3);
    }

    public function test_editar_sin_cambiar_identidad_no_es_un_duplicado(): void
    {
        $cliente = Cliente::create($this->datos());

        $this->assertTrue($cliente->update($this->datos()));
        $this->assertDatabaseCount('cliente', 1);
    }

    public function test_rechaza_telefono_invalido(): void
    {
        $this->expectException(ValidationException::class);

        Cliente::create($this->datos(['telefono' => '12345']));
    }

    public function test_el_formulario_notifica_que_el_cliente_ya_esta_registrado(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create());
        Cliente::create($this->datos());

        Livewire::test(CreateCliente::class)
            ->fillForm($this->datos())
            ->call('create')
            ->assertHasFormErrors(['telefono'])
            ->assertNotified(Cliente::MENSAJE_DUPLICADO);

        $this->assertDatabaseCount('cliente', 1);
    }

    public function test_el_formulario_de_edicion_notifica_si_coincide_con_otro_cliente(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create());
        Cliente::create($this->datos());
        $otro = Cliente::create($this->datos(['telefono' => '0000000002']));

        Livewire::test(EditCliente::class, ['record' => $otro->getKey()])
            ->fillForm($this->datos())
            ->call('save')
            ->assertHasFormErrors(['telefono'])
            ->assertNotified(Cliente::MENSAJE_DUPLICADO);

        $this->assertSame('0000000002', $otro->fresh()->telefono);
    }

    public function test_migraciones_no_fallan_si_las_columnas_e_indices_ya_existen(): void
    {
        $cliente = Cliente::create($this->datos());
        $usuario = User::factory()->create();

        $inventario = require database_path('migrations/2026_11_28_000000_agregar_codigos_y_control_de_inventario.php');
        $telefono = require database_path('migrations/2026_11_28_000001_agregar_telefono_a_clientes.php');

        $inventario->up();
        $telefono->up();

        $this->assertTrue(Schema::hasIndex('cliente', 'cliente_registro_unico'));
        $this->assertSame($cliente->telefono, $cliente->fresh()->telefono);
        $this->assertSame($usuario->codigo_usuario, $usuario->fresh()->codigo_usuario);
    }
}
