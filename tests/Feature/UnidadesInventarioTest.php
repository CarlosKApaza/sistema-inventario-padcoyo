<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\UnidadMedida;
use Database\Seeders\UnidadMedidaSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UnidadesInventarioTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conexionOriginal = DB::getDefaultConnection();
        config(['database.connections.unidades_pruebas' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        DB::purge('unidades_pruebas');
        DB::setDefaultConnection('unidades_pruebas');

        foreach ([
            '2026_07_01_230436_create_categorias_table.php',
            '2026_07_01_230515_create_marcas_table.php',
            '2026_07_01_230608_create_productos_table.php',
            '2026_07_06_214041_add_unidad_medida_to_productos_table.php',
        ] as $archivo) {
            (require database_path('migrations/'.$archivo))->up();
        }

        foreach (['Unidad', 'ML', 'ROLLO', 'KG', 'Desconocida'] as $i => $unidad) {
            DB::table('productos')->insert([
                'codigo' => 'LEG-'.$i, 'nombre' => 'Producto '.$i,
                'unidad_medida' => $unidad, 'precio_compra' => 5,
                'precio_venta' => 10, 'stock_actual' => 20,
            ]);
        }

        foreach ([
            '2026_12_28_210002_create_unidades_medida_table.php',
            '2026_12_28_210003_add_unidad_medida_id_to_productos_table.php',
        ] as $archivo) {
            (require database_path('migrations/'.$archivo))->up();
        }

        $this->seed(UnidadMedidaSeeder::class);
    }

    protected function tearDown(): void
    {
        if (isset($this->conexionOriginal)) {
            DB::purge('unidades_pruebas');
            DB::setDefaultConnection($this->conexionOriginal);
        }
        parent::tearDown();
    }

    public function test_seeder_normaliza_sin_cambiar_texto_ni_datos_legados(): void
    {
        $this->seed(UnidadMedidaSeeder::class);
        $this->assertSame(11, UnidadMedida::count());
        $this->assertSame(5, Producto::count());

        foreach (['PZA', 'M', 'RLL', 'KG', null] as $i => $codigo) {
            $p = Producto::where('codigo', 'LEG-'.$i)->firstOrFail();
            $this->assertSame($codigo, $p->unidadNormalizada?->codigo);
            $this->assertSame(['Unidad', 'ML', 'ROLLO', 'KG', 'Desconocida'][$i], $p->unidad_medida);
            $this->assertSame(20, (int) $p->stock_actual);
            $this->assertSame(10.0, (float) $p->precio_venta);
        }
    }

    public function test_nuevos_productos_y_ediciones_sincronizan_unidad(): void
    {
        $p = Producto::create([
            'codigo' => 'NUEVO', 'nombre' => 'Clavo',
            'unidad_medida' => 'KG', 'precio_compra' => 5, 'precio_venta' => 10,
        ]);
        $this->assertSame('KG', $p->fresh()->unidadNormalizada->codigo);
        $p->update(['unidad_medida' => 'ML']);
        $this->assertSame('M', $p->fresh()->unidadNormalizada->codigo);
        $p->update(['unidad_medida' => 'No reconocida']);
        $this->assertNull($p->fresh()->unidad_medida_id);

        $default = Producto::create([
            'codigo' => 'DEFAULT', 'nombre' => 'Prueba',
            'precio_compra' => 5, 'precio_venta' => 10,
        ]);
        $this->assertSame('PZA', $default->fresh()->unidadNormalizada->codigo);
        $this->assertSame('Unidad', $default->fresh()->unidad_medida);
    }

    public function test_precision_propuesta_y_restriccion_de_borrado(): void
    {
        $kg = UnidadMedida::where('codigo', 'KG')->firstOrFail();
        $this->assertSame(3, $kg->decimales);
        $this->assertSame(0, UnidadMedida::where('codigo', 'CJ')->firstOrFail()->decimales);
        $this->expectException(QueryException::class);
        $kg->delete();
    }

    public function test_aliases_y_valores_desconocidos(): void
    {
        $this->assertSame('KG', UnidadMedida::codigoDesdeTexto(' kg '));
        $this->assertSame('M', UnidadMedida::codigoDesdeTexto('ML'));
        $this->assertNull(UnidadMedida::codigoDesdeTexto(''));
        $this->assertNull(UnidadMedida::codigoDesdeTexto(null));
        $this->assertNull(UnidadMedida::codigoDesdeTexto('mL líquido'));
    }
}
