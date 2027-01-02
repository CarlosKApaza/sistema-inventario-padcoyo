<?php

namespace Tests\Feature;

use App\Models\Producto;
use Database\Seeders\UnidadMedidaSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatosComercialesPendientesTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conexionOriginal = DB::getDefaultConnection();
        config(['database.connections.pendientes_pruebas' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        DB::purge('pendientes_pruebas');
        DB::setDefaultConnection('pendientes_pruebas');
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
        ] as $archivo) {
            (require database_path('migrations/'.$archivo))->up();
        }
        $this->seed(UnidadMedidaSeeder::class);
        Producto::create([
            'codigo' => 'LEGADO', 'nombre' => 'Ejemplo existente', 'unidad_medida' => 'KG',
            'precio_compra' => 0, 'precio_venta' => 12.50, 'stock_actual' => 0, 'stock_minimo' => 5,
        ]);
        (require database_path('migrations/2026_12_28_210005_permitir_datos_comerciales_pendientes.php'))->up();
        (require database_path('migrations/2026_12_28_210007_create_depositos_table.php'))->up();
        (require database_path('migrations/2026_12_28_210008_create_existencias_table.php'))->up();
        (require database_path('migrations/2026_12_28_210009_create_historial_precios_table.php'))->up();
    }

    protected function tearDown(): void
    {
        if (isset($this->conexionOriginal)) {
            DB::purge('pendientes_pruebas');
            DB::setDefaultConnection($this->conexionOriginal);
        }
        parent::tearDown();
    }

    private function datos(array $extras = []): array
    {
        return array_replace([
            'codigo' => 'NUEVO', 'nombre' => 'Manguera', 'unidad_medida' => 'M',
        ], $extras);
    }

    public function test_registra_datos_pendientes_y_preserva_ceros_legados(): void
    {
        $legado = Producto::where('codigo', 'LEGADO')->firstOrFail();
        $this->assertEquals(0, $legado->precio_compra);
        $this->assertNotNull($legado->precio_compra);
        $this->assertEquals(0, $legado->stock_actual);
        $this->assertNotNull($legado->stock_actual);
        $this->assertEquals(12.5, $legado->precio_venta);
        $this->assertEquals(5, $legado->stock_minimo);

        $this->postJson('/api/productos', $this->datos([
            'descripcion' => 'Por metro',
            'precio_compra' => '', 'precio_venta' => '12.50',
        ]))->assertOk()->assertJsonPath('status', 'ok');
        $producto = Producto::where('codigo', 'NUEVO')->firstOrFail();
        $this->assertNull($producto->precio_compra);
        $this->assertNull($producto->stock_actual);
        $this->assertNull($producto->stock_minimo);
        $this->assertEquals(12.5, $producto->precio_venta);
        $this->assertSame('Por metro', $producto->descripcion);
        $this->getJson('/api/productos/'.$producto->id)->assertOk()
            ->assertJsonPath('stock_actual', null)->assertJsonPath('precio_compra', null);

        $directo = Producto::create($this->datos(['codigo' => 'DIRECTO']));
        foreach (['precio_compra', 'precio_venta', 'stock_actual', 'stock_minimo'] as $campo) {
            $this->assertNull($directo->fresh()->{$campo});
        }
    }

    public function test_edicion_distingue_omision_vacio_y_cero(): void
    {
        $producto = Producto::where('codigo', 'LEGADO')->firstOrFail();
        $url = '/api/productos/'.$producto->id;
        $this->patchJson($url, ['nombre' => 'Otro nombre'])->assertOk();
        $this->assertEquals(12.5, $producto->fresh()->precio_venta);
        $this->assertEquals(5, $producto->fresh()->stock_minimo);
        $this->patchJson($url, ['precio_venta' => null, 'stock_actual' => ''])->assertOk();
        $this->assertNull($producto->fresh()->precio_venta);
        $this->assertNull($producto->fresh()->stock_actual);
        $this->patchJson($url, ['stock_actual' => 0, 'precio_venta' => '0.00'])->assertOk();
        $this->assertNotNull($producto->fresh()->stock_actual);
        $this->assertEquals(0, $producto->fresh()->stock_actual);
        $this->assertNotNull($producto->fresh()->precio_venta);
        $this->assertEquals(0, $producto->fresh()->precio_venta);
    }

    public function test_rechaza_valores_comerciales_invalidos(): void
    {
        foreach ([
            ['precio_venta' => -1], ['precio_compra' => '1.001'],
            ['stock_actual' => -1], ['stock_minimo' => '0.0001'],
            ['unidad_medida' => 'PZA', 'stock_actual' => 1.5],
        ] as $mal) {
            $this->postJson('/api/productos', $this->datos($mal))->assertStatus(422);
        }
        $this->assertSame(1, Producto::count());
    }

    public function test_cotizacion_exige_precio_positivo_y_stock_conocido(): void
    {
        $p = Producto::create($this->datos(['precio_venta' => 12.5]));
        $cotizar = fn () => $this->postJson('/modulo/ventas/guardar-cotizacion', [
            'nombre_cliente' => 'Prueba',
            'carrito' => [['id' => $p->id, 'cantidad' => 1, 'precio' => 12.5]],
        ]);
        $cotizar()->assertStatus(422);
        $p->update(['stock_actual' => 0]);
        $cotizar()->assertStatus(422);
        $p->update(['stock_actual' => 10, 'precio_venta' => null]);
        $cotizar()->assertStatus(422);
        $p->update(['precio_venta' => 0]);
        $cotizar()->assertStatus(422);
        $this->assertSame(0, DB::table('cotizacions')->count());
        $p->update(['precio_venta' => 12.5]);
        $cotizar()->assertOk();
        $this->assertSame(1, DB::table('cotizacions')->count());
    }
    public function test_cotizacion_informativa_sin_reserva_y_documento_historico(): void
    {
        // En Bolivia todavía es 1 de enero, aunque en UTC ya es día 2.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-02 00:45:35','UTC'));
        $p=Producto::create($this->datos(['precio_venta'=>12.5]));
        $datos=['nombre_cliente'=>'Cliente <prueba>','contacto_cliente'=>'123',
            'sin_reserva'=>true,'vigencia_dias'=>2,
            'carrito'=>[['id'=>$p->id,'cantidad'=>5,'precio'=>12.5]]];
        $r=$this->postJson('/modulo/ventas/guardar-cotizacion',$datos)->assertOk()->assertJsonPath('success',true)->json();
        $this->assertNull($p->fresh()->stock_actual);
        $this->assertSame('2027-01-01',DB::table('cotizacions')->value('fecha_emision'));
        $this->assertSame('2027-01-03',DB::table('cotizacions')->value('fecha_vencimiento'));
        $this->assertStringStartsWith('COT-20270101-204535-',$r['numero_cotizacion']);
        $p->update(['precio_venta'=>20]);
        $this->get('/modulo/cotizacion/documento/'.$r['id'])->assertOk()
            ->assertSee('Cliente <prueba>')->assertSee('62.50')->assertSee('No reserva existencias')
            ->assertSee('01/01/2027')->assertSee('03/01/2027');
        $this->postJson('/modulo/ventas/guardar-cotizacion',$datos)->assertStatus(422);
        $this->assertSame(1,DB::table('cotizacions')->count());
    }
}
