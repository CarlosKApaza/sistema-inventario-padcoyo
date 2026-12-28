<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Familia;
use Database\Seeders\FamiliaSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FamiliasInventarioTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conexionOriginal = DB::getDefaultConnection();
        config(['database.connections.familias_pruebas' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        DB::purge('familias_pruebas');
        DB::setDefaultConnection('familias_pruebas');

        foreach ([
            '2026_07_01_230436_create_categorias_table.php',
            '2026_07_01_230515_create_marcas_table.php',
            '2026_07_01_230608_create_productos_table.php',
            '2026_07_06_214041_add_unidad_medida_to_productos_table.php',
        ] as $archivo) {
            (require database_path('migrations/'.$archivo))->up();
        }

        Categoria::create(['nombre' => 'Categoría legada']);
        DB::table('productos')->insert([
            'codigo' => 'PRUEBA-1',
            'nombre' => 'Producto de prueba',
            'precio_compra' => 10,
            'precio_venta' => 20,
            'categoria_id' => 1,
        ]);

        foreach ([
            '2026_12_28_210000_create_familias_table.php',
            '2026_12_28_210001_add_familia_id_to_categorias_table.php',
        ] as $archivo) {
            (require database_path('migrations/'.$archivo))->up();
        }
    }

    protected function tearDown(): void
    {
        if (isset($this->conexionOriginal)) {
            DB::purge('familias_pruebas');
            DB::setDefaultConnection($this->conexionOriginal);
        }
        parent::tearDown();
    }

    public function test_conserva_categorias_y_productos_legados(): void
    {
        $categoria = Categoria::findOrFail(1);
        $this->assertSame('Categoría legada', $categoria->nombre);
        $this->assertNull($categoria->familia_id);
        $this->assertSame('PRUEBA-1', $categoria->productos()->firstOrFail()->codigo);
        $this->assertTrue(Schema::hasColumn('productos', 'unidad_medida'));
    }

    public function test_seeder_repetible_y_relaciones(): void
    {
        $this->seed(FamiliaSeeder::class);
        $this->seed(FamiliaSeeder::class);
        $this->assertSame(11, Familia::count());
        $familia = Familia::where('nombre', 'Ferretería')->firstOrFail();
        $categoria = Categoria::findOrFail(1);
        $categoria->familia()->associate($familia)->save();
        $this->assertTrue($categoria->fresh()->familia->is($familia));
        $this->assertSame(1, $familia->categorias()->count());
        $this->assertSame(1, $categoria->productos()->count());
    }

    public function test_no_permite_borrar_familia_con_categorias(): void
    {
        $familia = Familia::create(['nombre' => 'Familia de prueba']);
        Categoria::findOrFail(1)->update(['familia_id' => $familia->id]);
        $this->expectException(QueryException::class);
        $familia->delete();
    }
}
