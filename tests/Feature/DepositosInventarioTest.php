<?php

namespace Tests\Feature;

use App\Models\Deposito;
use Database\Seeders\DepositoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DepositosInventarioTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conexionOriginal = DB::getDefaultConnection();
        config(['database.connections.depositos_pruebas' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        DB::purge('depositos_pruebas');
        DB::setDefaultConnection('depositos_pruebas');
        foreach ([
            '2026_07_01_230436_create_categorias_table.php',
            '2026_07_01_230515_create_marcas_table.php',
            '2026_07_01_230608_create_productos_table.php',
            '2026_07_06_214041_add_unidad_medida_to_productos_table.php',
        ] as $archivo) {
            (require database_path('migrations/'.$archivo))->up();
        }

        DB::table('productos')->insert([
            'codigo' => 'LEGADO',
            'nombre' => 'Producto anterior',
            'precio_compra' => 10,
            'precio_venta' => 12,
            'stock_actual' => 25,
            'ubicacion_estante' => 'Pasillo 1',
        ]);
        (require database_path('migrations/2026_12_28_210007_create_depositos_table.php'))->up();
    }

    protected function tearDown(): void
    {
        if (isset($this->conexionOriginal)) {
            DB::purge('depositos_pruebas');
            DB::setDefaultConnection($this->conexionOriginal);
        }
        parent::tearDown();
    }

    public function test_registra_cinco_ubicaciones_sin_duplicarlas_ni_modificar_productos(): void
    {
        $antes = (array) DB::table('productos')->first();
        $this->seed(DepositoSeeder::class);
        $this->seed(DepositoSeeder::class);

        $this->assertSame(5, Deposito::count());
        $this->assertSame(5, Deposito::activos()->count());
        $this->assertSame(2, Deposito::where('tipo', Deposito::TIPO_TIENDA)->count());
        $this->assertSame(3, Deposito::where('tipo', Deposito::TIPO_DEPOSITO)->count());
        $this->assertSame('Depósito Barrio Libertadores',
            Deposito::where('codigo', 'DEP-LIBERTADORES')->firstOrFail()->nombre);
        $this->assertSame(1, DB::table('productos')->count());
        $this->assertSame($antes, (array) DB::table('productos')->first());
    }

    public function test_repetir_seeder_preserva_ediciones_y_desactivaciones(): void
    {
        $this->seed(DepositoSeeder::class);
        $deposito = Deposito::where('codigo', 'DEP-IZQUIERDA')->firstOrFail();
        $deposito->update(['nombre' => 'Depósito Izquierda revisado', 'activo' => false]);

        $this->seed(DepositoSeeder::class);
        $this->assertSame(5, Deposito::count());
        $this->assertSame(4, Deposito::activos()->count());
        $this->assertFalse($deposito->fresh()->activo);
        $this->assertSame('Depósito Izquierda revisado', $deposito->fresh()->nombre);
        $this->assertSame('DEP-IZQUIERDA', $deposito->fresh()->codigo);
    }

    public function test_codigo_de_ubicacion_es_unico(): void
    {
        $this->seed(DepositoSeeder::class);
        $this->expectException(QueryException::class);
        Deposito::create([
            'codigo' => 'DEP-LIBERTADORES',
            'nombre' => 'Duplicado de prueba',
            'tipo' => Deposito::TIPO_DEPOSITO,
        ]);
    }

    public function test_nombre_de_ubicacion_es_unico(): void
    {
        $this->seed(DepositoSeeder::class);
        $this->expectException(QueryException::class);
        Deposito::create([
            'codigo' => 'DUPLICADO',
            'nombre' => 'Depósito Barrio Libertadores',
            'tipo' => Deposito::TIPO_DEPOSITO,
        ]);
    }
}
