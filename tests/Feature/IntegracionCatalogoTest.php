<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Familia;
use App\Models\Producto;
use App\Models\UnidadMedida;
use Database\Seeders\FamiliaSeeder;
use Database\Seeders\UnidadMedidaSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IntegracionCatalogoTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conexionOriginal = DB::getDefaultConnection();
        config([
            'database.connections.catalogo_pruebas' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'session.driver' => 'array',
        ]);
        DB::purge('catalogo_pruebas');
        DB::setDefaultConnection('catalogo_pruebas');
        $this->artisan('migrate', ['--database' => 'catalogo_pruebas', '--force' => true])->assertExitCode(0);
        $this->seed(FamiliaSeeder::class);
        $this->seed(UnidadMedidaSeeder::class);
    }

    protected function tearDown(): void
    {
        if (isset($this->conexionOriginal)) {
            DB::purge('catalogo_pruebas');
            DB::setDefaultConnection($this->conexionOriginal);
        }
        parent::tearDown();
    }

    public function test_formulario_carga_catalogos_reales(): void
    {
        $familia = Familia::where('nombre', 'Plomería')->firstOrFail();
        Categoria::create(['nombre' => 'Mangueras', 'familia_id' => $familia->id]);
        UnidadMedida::create(['codigo' => 'L', 'nombre' => 'Litro', 'decimales' => 2]);

        $this->get('/modulo/inventario')->assertOk()
            ->assertSee('Plomería')->assertSee('Mangueras')
            ->assertSee('Litro (L)')->assertSee('Añadir atributo')
            ->assertSee('data-familia="'.$familia->id.'"', false)
            ->assertSee('data-decimales="2"', false);
    }

    public function test_codigo_automatico_unico_y_permanente(): void
    {
        $datos = ['nombre' => 'Manguera', 'unidad_medida' => 'M'];
        $this->postJson('/api/productos', $datos)->assertOk();
        $this->postJson('/api/productos', $datos)->assertOk();
        $productos = Producto::orderBy('id')->get();
        $this->assertCount(2, $productos);
        $p = $productos[0];
        $this->assertStringStartsWith('PROD-', $p->codigo);
        $this->assertNotSame($p->codigo, $productos[1]->codigo);
        $this->patchJson('/api/productos/'.$p->id, ['codigo' => 'CAMBIADO'])->assertStatus(422);
        $this->assertSame($p->codigo, $p->fresh()->codigo);
        $this->patchJson('/api/productos/'.$p->id, ['nombre' => 'Otro nombre'])->assertOk();
        $this->assertSame($p->codigo, $p->fresh()->codigo);
    }

    public function test_nueva_unidad_utiliza_precision_del_catalogo(): void
    {
        $unidad = UnidadMedida::create(['codigo' => 'L', 'nombre' => 'Litro', 'decimales' => 2]);
        $datos = ['nombre' => 'Líquido', 'unidad_medida' => 'L', 'stock_actual' => 2.25];
        $this->postJson('/api/productos', $datos)->assertOk();
        $p = Producto::sole();
        $this->assertEquals($unidad->id, $p->unidad_medida_id);
        $this->assertEquals(2.25, $p->stock_actual);
        $this->patchJson('/api/productos/'.$p->id, ['stock_actual' => 2.251])->assertStatus(422);
        $this->postJson('/api/productos', array_replace($datos, ['unidad_medida' => 'X']))->assertStatus(422);
        $this->assertSame(1, Producto::count());
    }

    public function test_preserva_codigo_y_unidad_legados(): void
    {
        $p = Producto::create(['codigo' => 'ANTERIOR-1', 'nombre' => 'Anterior', 'unidad_medida' => 'ML']);
        $this->patchJson('/api/productos/'.$p->id, ['unidad_medida' => 'ML', 'nombre' => 'Actualizado'])->assertOk();
        $this->assertSame('ANTERIOR-1', $p->fresh()->codigo);
        $this->assertSame('ML', $p->fresh()->unidad_medida);
        $this->assertSame('M', $p->fresh()->unidadNormalizada->codigo);
    }
}
