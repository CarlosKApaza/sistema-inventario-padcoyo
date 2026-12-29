<?php

namespace Tests\Feature;

use App\Models\Producto;
use Database\Seeders\UnidadMedidaSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CantidadesInventarioTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conexionOriginal = DB::getDefaultConnection();
        config(['database.connections.cantidades_pruebas' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        DB::purge('cantidades_pruebas');
        DB::setDefaultConnection('cantidades_pruebas');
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
        // Evita sesiones en BD al probar rutas web aisladas.
        config(['session.driver' => 'array']);
        (require database_path('migrations/2026_12_28_210007_create_depositos_table.php'))->up();
        (require database_path('migrations/2026_12_28_210008_create_existencias_table.php'))->up();
        (require database_path('migrations/2026_12_28_210009_create_historial_precios_table.php'))->up();
    }

    protected function tearDown(): void
    {
        if (isset($this->conexionOriginal)) {
            DB::purge('cantidades_pruebas');
            DB::setDefaultConnection($this->conexionOriginal);
        }
        parent::tearDown();
    }

    private function producto(string $unidad): Producto
    {
        return Producto::create([
            'codigo' => 'TEST-'.$unidad, 'nombre' => 'Prueba '.$unidad,
            'unidad_medida' => $unidad, 'precio_compra' => 5, 'precio_venta' => 12.50,
            'stock_actual' => $unidad === 'KG' ? 25.5 : 10, 'stock_minimo' => 1,
        ]);
    }

    private function cotizar(Producto $p, float $cantidad, float $precio = 12.50)
    {
        return $this->postJson('/modulo/ventas/guardar-cotizacion', [
            'nombre_cliente' => 'Prueba',
            'total_neto' => 999,
            'carrito' => [['id' => $p->id, 'cantidad' => $cantidad, 'precio' => $precio,
                'nombre' => 'No confiar', 'codigo' => 'No confiar']],
        ]);
    }

    public function test_cotizacion_decimal_recalcula_totales_y_conserva_stock(): void
    {
        $p = $this->producto('KG');
        $this->cotizar($p, 0.75)->assertOk()->assertJson(['success' => true]);
        $detalle = DB::table('cotizacion_detalles')->first();
        $this->assertEquals(0.75, $detalle->cantidad);
        $this->assertEquals(9.38, $detalle->subtotal);
        $this->assertSame($p->codigo, $detalle->codigo_producto);
        $this->assertEquals(9.38, DB::table('cotizacions')->value('total_neto'));
        $this->assertEquals(25.5, $p->fresh()->stock_actual);
    }

    public function test_rechaza_fracciones_indivisibles_exceso_stock_y_precio_alterado(): void
    {
        $pieza = $this->producto('PZA');
        $kg = $this->producto('KG');
        $this->cotizar($pieza, 1.5)->assertStatus(422);
        $this->cotizar($kg, 26)->assertStatus(422);
        $this->cotizar($kg, 0.0001)->assertStatus(422);
        $this->cotizar($kg, 1, 1)->assertStatus(422);
        $this->assertSame(0, DB::table('cotizacions')->count());
    }

    public function test_api_rechaza_stock_fraccionario_en_piezas_y_expone_unidad(): void
    {
        $p = $this->producto('KG');
        $this->getJson('/api/productos/'.$p->id)->assertOk()->assertJsonPath('unidad_normalizada.decimales', 3);
        $this->postJson('/api/productos', [
            'unidad_medida' => 'PZA', 'stock_actual' => 1.5, 'stock_minimo' => 0,
        ])->assertStatus(422);
    }
}
