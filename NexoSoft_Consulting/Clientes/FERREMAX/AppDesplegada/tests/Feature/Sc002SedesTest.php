<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\Sede;
use App\Models\StockSede;
use App\Models\Venta;
use App\Services\InventarioService;
use App\Support\SedeActiva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SC-002: inicio de sesión por sede y operación multisede (stock, ventas, consultas).
class Sc002SedesTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $usuario, int $sedeId, string $password = 'admin123')
    {
        return $this->post('/login', ['nombre_usuario' => $usuario, 'password' => $password, 'sede_id' => $sedeId]);
    }

    public function test_el_login_muestra_las_sedes_activas_y_exige_elegir_una(): void
    {
        $norte = $this->sede('Sede Norte');
        $sur = $this->sede('Sede Sur');
        $sur->update(['activo' => false]);
        $this->usuario();

        $this->get('/login')->assertOk()->assertSee('Sede Principal')->assertSee('Sede Norte')->assertDontSee('Sede Sur');
        $this->post('/login', ['nombre_usuario' => 'admin', 'password' => 'admin123'])->assertSessionHasErrors('sede_id');
        $this->login('admin', $sur->id)->assertSessionHasErrors('sede_id');
        $this->assertGuest();
        $this->login('admin', $norte->id)->assertRedirect('/');
        $this->assertSame($norte->id, session(SedeActiva::CLAVE));
    }

    public function test_vendedor_solo_entra_a_su_sede_sin_consumir_intentos(): void
    {
        $norte = $this->sede('Sede Norte');
        $this->usuario('vendedor', 'vendedor1');

        for ($i = 0; $i < 4; $i++) {
            $this->login('vendedor1', $norte->id)->assertSessionHasErrors(['sede_id' => 'Tu usuario no está asignado a la sede seleccionada.']);
        }
        $this->assertGuest();
        // Elegir mal la sede no cuenta como intento fallido de contraseña.
        $this->login('vendedor1', $this->sede()->id)->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertSame($this->sede()->id, session(SedeActiva::CLAVE));
        $this->get('/')->assertOk()->assertSee('Sede Principal');
    }

    public function test_administrador_puede_entrar_y_cambiar_a_cualquier_sede(): void
    {
        $norte = $this->sede('Sede Norte');
        $admin = $this->usuario();
        $vendedor = $this->usuario('vendedor', 'vendedor1');

        $this->login('admin', $this->sede()->id)->assertRedirect('/');
        $this->from('/productos')->post('/sede-activa', ['sede_id' => $norte->id])->assertRedirect('/productos')->assertSessionHas('success');
        $this->assertSame($norte->id, session(SedeActiva::CLAVE));
        $this->get('/')->assertOk()->assertSee('Sede: <strong>Sede Norte</strong>', false);

        $this->actingAs($vendedor)->post('/sede-activa', ['sede_id' => $norte->id])->assertForbidden();
    }

    public function test_vendedor_de_sede_desactivada_pierde_el_acceso(): void
    {
        $norte = $this->sede('Sede Norte');
        $vendedor = $this->usuario('vendedor', 'vendedor1', $norte);
        $this->actingAs($vendedor)->get('/')->assertOk();

        $norte->update(['activo' => false]);
        $this->get('/')->assertRedirect('/login')->assertSessionHasErrors('sede_id');
        $this->assertGuest();
    }

    public function test_el_stock_es_independiente_por_sede(): void
    {
        $norte = $this->sede('Sede Norte');
        $p = $this->producto(['cantidad_stock' => 5]);
        $vendedorNorte = $this->usuario('vendedor', 'norte', $norte);
        $vendedorPrincipal = $this->usuario('vendedor', 'principal');

        // En Sede Norte el producto existe pero sin stock: no aparece en el catálogo ni se puede vender.
        $this->assertSame(0, $this->stock($p, $norte));
        $this->actingAs($vendedorNorte)->get('/ventas/create')->assertOk()->assertSee('No hay productos con stock disponible en esta sede.');
        $this->post('/ventas', ['items' => [['producto_id' => $p->id, 'cantidad' => 1]]])->assertSessionHas('error');
        $this->assertDatabaseCount('ventas', 0);

        // La venta en la sede principal descuenta solo allí y queda registrada con su sede.
        $this->actingAs($vendedorPrincipal)->post('/ventas', ['items' => [['producto_id' => $p->id, 'cantidad' => 2]]])->assertRedirect();
        $this->assertSame(3, $this->stock($p));
        $this->assertSame(0, $this->stock($p, $norte));
        $this->assertDatabaseHas('ventas', ['usuario_id' => $vendedorPrincipal->id, 'sede_id' => $this->sede()->id]);
        $this->assertDatabaseHas('movimiento_stocks', ['tipo' => 'salida', 'motivo' => 'venta', 'sede_id' => $this->sede()->id]);
        $this->get('/ventas/'.Venta::value('id'))->assertOk()->assertSee('Sede Principal');
    }

    public function test_los_movimientos_y_altas_afectan_la_sede_activa(): void
    {
        $norte = $this->sede('Sede Norte');
        $admin = $this->usuario();
        $p = $this->producto(['cantidad_stock' => 5]);

        $this->actingAs($admin)->withSession([SedeActiva::CLAVE => $norte->id]);
        $this->post("/productos/{$p->id}/stock", ['tipo' => 'entrada', 'cantidad' => 7, 'motivo' => 'compra'])->assertSessionHas('success');
        $this->post("/productos/{$p->id}/stock", ['tipo' => 'salida', 'cantidad' => 8, 'motivo' => 'ajuste'])->assertSessionHas('error');
        $this->assertSame(7, $this->stock($p, $norte));
        $this->assertSame(5, $this->stock($p));
        $this->assertDatabaseHas('movimiento_stocks', ['producto_id' => $p->id, 'sede_id' => $norte->id, 'cantidad' => 7]);

        $this->post('/productos', ['nombre' => 'Taladro', 'proveedor' => 'Bosch', 'categoria' => 'Herramientas', 'precio_unitario' => '50.00', 'precio_costo' => '30.00', 'cantidad_stock' => 4, 'stock_minimo' => 2, 'activo' => 'on'])->assertSessionHasNoErrors();
        $taladro = Producto::where('nombre', 'Taladro')->firstOrFail();
        $this->assertSame(4, $this->stock($taladro, $norte));
        $this->assertSame(0, $this->stock($taladro));

        $this->get('/productos')->assertOk()->assertSee('Stock de <strong>Sede Norte</strong>', false);
        $this->get("/productos/{$p->id}/edit")->assertOk()->assertSee('Stock por sede')->assertSee('Registrar movimiento de stock en Sede Norte');
    }

    public function test_cada_par_producto_sede_tiene_su_fila_de_stock(): void
    {
        $p = $this->producto();
        $norte = $this->sede('Sede Norte');
        $this->assertDatabaseHas('stock_sedes', ['producto_id' => $p->id, 'sede_id' => $norte->id, 'cantidad_stock' => 0]);
        $otro = $this->producto(['nombre' => 'Otro']);
        $this->assertSame(2, StockSede::where('producto_id', $otro->id)->count());
    }

    public function test_aviso_de_stock_minimo_usa_la_sede_activa(): void
    {
        $norte = $this->sede('Sede Norte');
        $admin = $this->usuario();
        $p = $this->producto(['nombre' => 'Tornillo', 'cantidad_stock' => 50, 'stock_minimo' => 5]);

        $this->actingAs($admin)->get('/')->assertOk()->assertDontSee('Tornillo');
        $this->withSession([SedeActiva::CLAVE => $norte->id])->get('/')->assertOk()->assertSee('Tornillo');
        app(InventarioService::class)->mover($p->id, 'entrada', 10, 'compra', $admin->id, $norte->id);
        $this->get('/')->assertOk()->assertDontSee('Tornillo');
    }

    public function test_historial_reportes_y_movimientos_filtran_por_sede(): void
    {
        $norte = $this->sede('Sede Norte');
        $admin = $this->usuario();
        $p = $this->producto(['cantidad_stock' => 10]);
        app(InventarioService::class)->mover($p->id, 'entrada', 10, 'compra', $admin->id, $norte->id);
        $this->vender($admin, $p, 1);           // FACT-000001, sede principal
        $this->vender($admin, $p, 2, $norte);   // FACT-000002, Sede Norte

        // Por defecto, solo la sede activa (el admin sin sede entra a la principal).
        $this->actingAs($admin)->get('/ventas')->assertOk()->assertSee('FACT-000001')->assertDontSee('FACT-000002');
        $this->get('/ventas?sede_id='.$norte->id)->assertOk()->assertSee('FACT-000002')->assertDontSee('FACT-000001');
        $this->get('/ventas?sede_id=todas')->assertOk()->assertSee('FACT-000001')->assertSee('FACT-000002');

        $this->assertSame(1, $this->get('/reportes')->viewData('resumen')['numero_ventas']);
        $this->assertSame(2, $this->get('/reportes?sede_id=todas')->assertSee('Todas las sedes')->viewData('resumen')['numero_ventas']);
        $resumen = $this->get('/reportes?sede_id='.$norte->id)->assertOk()->assertSee('Sede Norte')->viewData('resumen');
        $this->assertSame(1, $resumen['numero_ventas']);
        $this->assertSame(61.34, $resumen['ingresos']);

        // Sede Norte: entrada + salida por venta. Principal: entrada inicial no registrada por el helper + venta.
        $this->get('/movimientos?sede_id='.$norte->id)->assertOk()->assertSee('de 2 movimiento(s)', false);
        $this->get('/movimientos')->assertOk()->assertSee('de 1 movimiento(s)', false);
        $this->get('/movimientos?sede_id=todas')->assertOk()->assertSee('de 3 movimiento(s)', false);
        $this->get('/ventas?sede_id=999')->assertSessionHasErrors('sede_id');
    }

    public function test_vendedor_solo_ve_ventas_y_facturas_de_su_sede_activa(): void
    {
        $norte = $this->sede('Sede Norte');
        $p = $this->producto(['cantidad_stock' => 10]);
        $vendedor = $this->usuario('vendedor', 'vendedor1');
        $venta = $this->vender($vendedor, $p);   // FACT-000001 en la sede principal

        // No puede pedir "todas" ni otra sede: siempre se le aplica su sede activa.
        $this->actingAs($vendedor)->get('/ventas?sede_id=todas')->assertOk()->assertSee('FACT-000001');
        $this->get("/ventas/{$venta->id}")->assertOk();

        // Si lo reasignan a otra sede, deja de ver las ventas y facturas de la anterior.
        $vendedor->update(['sede_id' => $norte->id]);
        $this->get('/ventas?sede_id=todas')->assertOk()->assertDontSee('FACT-000001');
        $this->get("/ventas/{$venta->id}")->assertForbidden();
    }

    public function test_gestion_de_sedes_y_asignacion_de_vendedores(): void
    {
        $admin = $this->usuario();
        $this->actingAs($admin);

        $this->get('/sedes')->assertOk()->assertSee('Sede Principal');
        $this->post('/sedes', ['nombre' => 'Sede Norte', 'direccion' => 'Av. Norte 1', 'activo' => 'on'])->assertRedirect('/sedes');
        $this->post('/sedes', ['nombre' => 'Sede Norte', 'activo' => 'on'])->assertSessionHasErrors('nombre');
        $norte = Sede::where('nombre', 'Sede Norte')->firstOrFail();
        $this->get("/sedes/{$norte->id}/edit")->assertOk()->assertSee('Av. Norte 1');

        // El vendedor necesita una sede activa; el administrador no.
        $base = ['rol' => 'vendedor', 'activo' => 'on', 'password' => 'seguro123', 'password_confirmation' => 'seguro123'];
        $this->post('/usuarios', $base + ['nombre_usuario' => 'sin_sede'])->assertSessionHasErrors('sede_id');
        $this->post('/usuarios', $base + ['nombre_usuario' => 'norte1', 'sede_id' => $norte->id])->assertSessionHasNoErrors();
        $this->post('/usuarios', array_merge($base, ['rol' => 'admin', 'nombre_usuario' => 'admin2']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['nombre_usuario' => 'norte1', 'sede_id' => $norte->id]);
        $this->assertDatabaseHas('users', ['nombre_usuario' => 'admin2', 'sede_id' => null]);

        $this->delete("/sedes/{$norte->id}")->assertSessionHas('success');
        $this->assertFalse($norte->fresh()->activo);
        $this->post('/usuarios', $base + ['nombre_usuario' => 'norte2', 'sede_id' => $norte->id])->assertSessionHasErrors('sede_id');

        // No se puede desactivar la última sede activa, ni por el botón ni por el formulario.
        $principal = $this->sede();
        $this->delete("/sedes/{$principal->id}")->assertSessionHas('error');
        $this->put("/sedes/{$principal->id}", ['nombre' => 'Sede Principal'])->assertSessionHas('error');
        $this->assertTrue($principal->fresh()->activo);
    }

    public function test_vendedor_no_gestiona_sedes(): void
    {
        $this->actingAs($this->usuario('vendedor', 'vendedor1'))->get('/sedes')->assertForbidden();
    }
}
