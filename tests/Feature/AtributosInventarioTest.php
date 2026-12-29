<?php

namespace Tests\Feature;

use App\Models\Producto;
use Database\Seeders\UnidadMedidaSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AtributosInventarioTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conexionOriginal = DB::getDefaultConnection();
        config(['database.connections.atributos_pruebas' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        DB::purge('atributos_pruebas');
        DB::setDefaultConnection('atributos_pruebas');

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
        ] as $archivo) {
            (require database_path('migrations/'.$archivo))->up();
        }
        $this->seed(UnidadMedidaSeeder::class);
        Producto::create(['codigo' => 'LEGADO', 'nombre' => 'Producto anterior', 'unidad_medida' => 'PZA']);
        (require database_path('migrations/2026_12_28_210006_add_atributos_to_productos_table.php'))->up();
        (require database_path('migrations/2026_12_28_210007_create_depositos_table.php'))->up();
        (require database_path('migrations/2026_12_28_210008_create_existencias_table.php'))->up();
        (require database_path('migrations/2026_12_28_210009_create_historial_precios_table.php'))->up();
    }

    protected function tearDown(): void
    {
        if (isset($this->conexionOriginal)) {
            DB::purge('atributos_pruebas');
            DB::setDefaultConnection($this->conexionOriginal);
        }
        parent::tearDown();
    }

    public function test_registra_y_expone_atributos_sin_modificar_productos_anteriores(): void
    {
        $this->assertNull(Producto::where('codigo', 'LEGADO')->firstOrFail()->atributos);
        $this->postJson('/api/productos', [
            'codigo' => 'FIERRO', 'nombre' => 'Fierro', 'unidad_medida' => 'BR',
            'atributos' => 'numero=6; diametro=6 mm; medida_comercial=1/4"',
        ])->assertOk()->assertJsonPath('producto.atributos.diametro', '6 mm');
        $p = Producto::where('codigo', 'FIERRO')->firstOrFail();
        $this->getJson('/api/productos/'.$p->id)->assertOk()
            ->assertJsonPath('atributos.medida_comercial', '1/4"');
        $this->assertSame('6', $p->atributos['numero']);
        $this->assertSame(2, Producto::count());
    }

    public function test_editar_preserva_omite_y_limpia_atributos_explicitos(): void
    {
        $p = Producto::where('codigo', 'LEGADO')->firstOrFail();
        $url = '/api/productos/'.$p->id;
        $this->patchJson($url, ['atributos' => ['color' => 'Azul']])->assertOk();
        $this->patchJson($url, ['nombre' => 'Nuevo nombre'])->assertOk();
        $this->assertSame(['color' => 'Azul'], $p->fresh()->atributos);
        $this->patchJson($url, ['atributos' => 'color=Rojo; color=Verde'])->assertStatus(422);
        $this->assertSame(['color' => 'Azul'], $p->fresh()->atributos);
        $this->patchJson($url, ['atributos' => ''])->assertOk();
        $this->assertNull($p->fresh()->atributos);
    }

    public function test_alta_invalida_no_crea_producto(): void
    {
        $this->postJson('/api/productos', [
            'codigo' => 'MAL', 'nombre' => 'Inválido', 'unidad_medida' => 'PZA',
            'atributos' => ['color' => ['Rojo']],
        ])->assertStatus(422);
        $this->assertSame(1, Producto::count());
    }
}
