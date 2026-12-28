<?php

namespace Tests\Feature;

use App\Models\Deposito;
use App\Models\Existencia;
use App\Models\Producto;
use Database\Seeders\DepositoSeeder;
use Database\Seeders\UnidadMedidaSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ExistenciasInventarioTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conexionOriginal = DB::getDefaultConnection();
        config(['database.connections.existencias_pruebas' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        DB::purge('existencias_pruebas');
        DB::setDefaultConnection('existencias_pruebas');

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
        ] as $archivo) {
            (require database_path('migrations/'.$archivo))->up();
        }

        $this->seed(UnidadMedidaSeeder::class);
        $this->seed(DepositoSeeder::class);
        $this->producto('M');
        (require database_path('migrations/2026_12_28_210008_create_existencias_table.php'))->up();
        (require database_path('migrations/2026_12_28_210009_create_historial_precios_table.php'))->up();
    }

    protected function tearDown(): void
    {
        if (isset($this->conexionOriginal)) {
            DB::purge('existencias_pruebas');
            DB::setDefaultConnection($this->conexionOriginal);
        }
        parent::tearDown();
    }

    private function producto(string $unidad): Producto
    {
        return Producto::create([
            'codigo' => 'PRUEBA-'.$unidad, 'nombre' => 'Producto '.$unidad,
            'unidad_medida' => $unidad, 'stock_actual' => 30,
            'ubicacion_estante' => 'Estante legado',
        ]);
    }

    private function ubicacion(string $codigo = 'DEP-LIBERTADORES'): Deposito
    {
        return Deposito::where('codigo', $codigo)->firstOrFail();
    }

    public function test_no_asigna_ni_modifica_stock_legado_al_crear_tabla(): void
    {
        $p = Producto::where('codigo', 'PRUEBA-M')->firstOrFail();
        $this->assertSame(0, Existencia::count());
        $this->assertEquals(30, $p->stock_actual);
        $this->assertSame('Estante legado', $p->ubicacion_estante);
    }

    public function test_multiples_depositos_y_distincion_de_cero_null_y_ausencia(): void
    {
        $p = Producto::where('codigo', 'PRUEBA-M')->firstOrFail();
        $lib = $this->ubicacion();
        $fer = $this->ubicacion('FER-PRINCIPAL');
        $tienda = $this->ubicacion('TDA-PRINCIPAL');

        $e = $p->existencias()->create([
            'deposito_id' => $lib->id, 'cantidad' => '3.375', 'ubicacion_estante' => 'Sector A',
        ]);
        $p->existencias()->create(['deposito_id' => $fer->id, 'cantidad' => 0]);
        $p->existencias()->create(['deposito_id' => $tienda->id, 'cantidad' => null]);

        $this->assertSame(3, $p->existencias()->count());
        $this->assertSame('3.375', $e->fresh()->cantidad);
        $this->assertSame($lib->id, $e->deposito->id);
        $this->assertSame($p->id, $lib->existencias()->firstOrFail()->producto->id);
        $this->assertSame('Sector A', $e->fresh()->ubicacion_estante);
        $this->assertSame('0.000', $p->existencias()->where('deposito_id', $fer->id)->firstOrFail()->cantidad);
        $this->assertNull($p->existencias()->where('deposito_id', $tienda->id)->firstOrFail()->cantidad);
        $this->assertFalse($p->existencias()->where('deposito_id', $this->ubicacion('DEP-IZQUIERDA')->id)->exists());
        $this->assertEquals(30, $p->fresh()->stock_actual);
    }

    public function test_impide_duplicar_producto_en_mismo_deposito(): void
    {
        $p = Producto::where('codigo', 'PRUEBA-M')->firstOrFail();
        $datos = ['deposito_id' => $this->ubicacion()->id, 'cantidad' => 1];
        $p->existencias()->create($datos);
        $this->expectException(QueryException::class);
        $p->existencias()->create($datos);
    }

    public function test_rechaza_cantidades_negativas_o_incompatibles_sin_redondearlas(): void
    {
        $pieza = $this->producto('PZA');
        $metro = Producto::where('codigo', 'PRUEBA-M')->firstOrFail();
        foreach ([[$pieza, '1.5'], [$metro, '-1'], [$metro, '0.0001']] as [$p, $cantidad]) {
            try {
                $p->existencias()->create(['deposito_id' => $this->ubicacion()->id, 'cantidad' => $cantidad]);
                $this->fail('La cantidad inválida debe rechazarse.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('cantidad', $e->errors());
            }
        }
        $this->assertSame(0, Existencia::count());
    }

    public function test_fk_protege_producto_y_deposito_con_existencias(): void
    {
        $p = Producto::where('codigo', 'PRUEBA-M')->firstOrFail();
        $d = $this->ubicacion();
        $p->existencias()->create(['deposito_id' => $d->id, 'cantidad' => 0]);
        foreach ([$p, $d] as $modelo) {
            try {
                $modelo->delete();
                $this->fail('No debe eliminar referencias con existencias.');
            } catch (QueryException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
        $this->assertSame(1, Existencia::count());
        $this->assertNotNull($p->fresh());
        $this->assertNotNull($d->fresh());
    }

    public function test_api_no_elimina_producto_ni_imagen_si_tiene_existencias(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('productos/prueba.jpg', 'prueba');
        $p = Producto::where('codigo', 'PRUEBA-M')->firstOrFail();
        $p->update(['imagen' => 'productos/prueba.jpg']);
        $p->existencias()->create(['deposito_id' => $this->ubicacion()->id, 'cantidad' => null]);
        $this->deleteJson('/api/productos/'.$p->id)->assertStatus(409);
        Storage::disk('public')->assertExists('productos/prueba.jpg');
        $this->assertNotNull($p->fresh());
    }
}
