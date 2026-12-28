<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\User;
use App\Services\RegistroPrecios;
use Database\Seeders\UnidadMedidaSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HistorialPreciosTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conexionOriginal = DB::getDefaultConnection();
        config(['database.connections.precios_pruebas' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        DB::purge('precios_pruebas');
        DB::setDefaultConnection('precios_pruebas');
        config(['session.driver' => 'array']);

        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_07_01_230436_create_categorias_table.php',
            '2026_07_01_230515_create_marcas_table.php',
            '2026_07_01_230608_create_productos_table.php',
            '2026_07_06_214041_add_unidad_medida_to_productos_table.php',
            '2026_07_10_210054_create_cotizacions_table.php',
            '2026_07_10_210103_create_cotizacion_detalles_table.php',
            '2026_12_28_210002_create_unidades_medida_table.php',
            '2026_12_28_210003_add_unidad_medida_id_to_productos_table.php',
            '2026_12_28_210004_permitir_cantidades_fraccionarias.php',
            '2026_12_28_210005_permitir_datos_comerciales_pendientes.php',
            '2026_12_28_210006_add_atributos_to_productos_table.php',
            '2026_12_28_210007_create_depositos_table.php',
            '2026_12_28_210008_create_existencias_table.php',
        ] as $archivo) {
            (require database_path('migrations/'.$archivo))->up();
        }
        $this->seed(UnidadMedidaSeeder::class);
        Producto::create([
            'codigo' => 'LEGADO', 'nombre' => 'Cemento', 'unidad_medida' => 'BL',
            'precio_compra' => 70, 'precio_venta' => 80, 'stock_actual' => 20,
        ]);
        (require database_path('migrations/2026_12_28_210009_create_historial_precios_table.php'))->up();
    }

    protected function tearDown(): void
    {
        if (isset($this->conexionOriginal)) {
            DB::purge('precios_pruebas');
            DB::setDefaultConnection($this->conexionOriginal);
        }
        parent::tearDown();
    }

    private function legado(): Producto
    {
        return Producto::where('codigo', 'LEGADO')->firstOrFail();
    }

    public function test_migracion_no_inventa_historial_anterior(): void
    {
        $p = $this->legado();
        $this->assertSame(0, $p->historialPrecios()->count());
        $this->assertEquals(80, $p->precio_venta);
    }

    public function test_alta_registra_solo_precios_conocidos(): void
    {
        $this->postJson('/api/productos', [
            'codigo' => 'NUEVO', 'nombre' => 'Manguera', 'unidad_medida' => 'M',
            'precio_compra' => null, 'precio_venta' => 12.5,
        ])->assertOk();
        $p = Producto::where('codigo', 'NUEVO')->firstOrFail();
        $h = $p->historialPrecios()->sole();
        $this->assertSame('venta', $h->tipo);
        $this->assertNull($h->precio_anterior);
        $this->assertSame('12.50', $h->precio_nuevo);
        $this->assertSame('alta_producto', $h->origen);
        $this->assertNull($h->usuario_id);
        $this->assertSame('M', $h->unidad_nueva);
    }

    public function test_ediciones_registran_cambios_reales_y_distinguen_null_de_cero(): void
    {
        $p = $this->legado();
        $url = '/api/productos/'.$p->id;
        $this->patchJson($url, ['precio_venta' => '80.00'])->assertOk();
        $this->patchJson($url, ['nombre' => 'Cemento nuevo'])->assertOk();
        $this->assertSame(0, $p->historialPrecios()->count());
        $this->patchJson($url, ['precio_compra' => 72, 'precio_venta' => 90])->assertOk();
        $this->patchJson($url, ['precio_venta' => null])->assertOk();
        $this->patchJson($url, ['precio_venta' => 0])->assertOk();

        $ventas = $p->historialPrecios()->where('tipo', 'venta')->orderBy('id')->get();
        $this->assertSame(['80.00', '90.00', null], $ventas->pluck('precio_anterior')->all());
        $this->assertSame(['90.00', null, '0.00'], $ventas->pluck('precio_nuevo')->all());
        $this->assertSame('72.00', $p->historialPrecios()->where('tipo', 'compra')->sole()->precio_nuevo);
        $this->assertSame(4, $p->historialPrecios()->count());
    }

    public function test_fallo_de_historial_revierte_precio_y_no_pierde_datos(): void
    {
        $p = $this->legado();
        try {
            app(RegistroPrecios::class)->actualizar($p->id, ['precio_venta' => 95], 999999);
            $this->fail('La FK de usuario debe rechazar el cambio.');
        } catch (QueryException $e) {
            $this->assertNotEmpty($e->getMessage());
        }
        $this->assertEquals(80, $p->fresh()->precio_venta);
        $this->assertSame(0, $p->historialPrecios()->count());
    }

    public function test_registra_usuario_real_y_protege_historial(): void
    {
        $p = $this->legado();
        $usuario = User::factory()->create();
        $this->actingAs($usuario);
        $this->patchJson('/api/productos/'.$p->id, [
            'precio_venta' => 85, 'usuario_id' => 999999,
        ])->assertOk();
        $h = $p->historialPrecios()->sole();
        $this->assertEquals($usuario->id, $h->usuario_id);
        $this->assertSame('edicion_producto', $h->origen);
        $this->deleteJson('/api/productos/'.$p->id)->assertStatus(409);
        $this->assertNotNull($p->fresh());
    }

    public function test_cotizacion_historica_conserva_precio_original(): void
    {
        $p = $this->legado();
        $this->postJson('/modulo/ventas/guardar-cotizacion', [
            'nombre_cliente' => 'Prueba',
            'carrito' => [['id' => $p->id, 'cantidad' => 2, 'precio' => 80]],
        ])->assertOk();
        $this->patchJson('/api/productos/'.$p->id, ['precio_venta' => 90])->assertOk();
        $this->assertEquals(80, DB::table('cotizacion_detalles')->value('precio_unitario'));
        $this->assertEquals(160, DB::table('cotizacions')->value('total_neto'));
        $this->assertEquals(90, $p->fresh()->precio_venta);
    }
}
