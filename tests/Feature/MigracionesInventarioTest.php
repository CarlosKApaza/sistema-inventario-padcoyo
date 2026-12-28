<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigracionesInventarioTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();
        // Conexión independiente y efímera: jamás usar la BD del negocio.
        $this->conexionOriginal = DB::getDefaultConnection();
        config(['database.connections.padcoyo_auditoria' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        DB::purge('padcoyo_auditoria');
        DB::setDefaultConnection('padcoyo_auditoria');

        foreach ([
            '2026_07_01_230436_create_categorias_table.php',
            '2026_07_01_230515_create_marcas_table.php',
            '2026_07_01_230608_create_productos_table.php',
            '2026_07_06_214041_add_unidad_medida_to_productos_table.php',
            '2026_07_10_210054_create_cotizacions_table.php',
        ] as $archivo) {
            (require database_path('migrations/'.$archivo))->up();
        }
    }

    protected function tearDown(): void
    {
        if (isset($this->conexionOriginal)) {
            DB::purge('padcoyo_auditoria');
            DB::setDefaultConnection($this->conexionOriginal);
        }
        parent::tearDown();
    }

    private function migracionDetalles()
    {
        return require database_path('migrations/2026_07_10_210103_create_cotizacion_detalles_table.php');
    }

    private function crearTablaLegada(): void
    {
        Schema::create('cotizacion_detalles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cotizacion_id');
            $table->unsignedBigInteger('producto_id')->nullable();
            $table->string('codigo_producto');
            $table->string('nombre_producto');
            $table->integer('cantidad');
            $table->decimal('precio_unitario', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();
        });
    }

    private function insertarCabeceraYProducto(): void
    {
        DB::table('productos')->insert([
            'id' => 1, 'codigo' => 'PRUEBA-1', 'nombre' => 'Producto de prueba',
            'precio_compra' => 10, 'precio_venta' => 20,
        ]);
        DB::table('cotizacions')->insert([
            'id' => 1, 'numero_cotizacion' => 'COT-PRUEBA-1',
            'nombre_cliente' => 'Prueba', 'total_neto' => 40,
            'fecha_emision' => '2026-12-28', 'fecha_vencimiento' => '2027-01-12',
        ]);
    }

    private function insertarDetalle(int $cotizacion = 1): void
    {
        DB::table('cotizacion_detalles')->insert([
            'id' => 1, 'cotizacion_id' => $cotizacion, 'producto_id' => 1,
            'codigo_producto' => 'PRUEBA-1', 'nombre_producto' => 'Producto de prueba',
            'cantidad' => 2, 'precio_unitario' => 20, 'subtotal' => 40,
        ]);
    }

    public function test_esquema_nuevo_tiene_unidad_y_relaciones_correctas(): void
    {
        $this->migracionDetalles()->up();
        $this->assertTrue(Schema::hasColumn('productos', 'unidad_medida'));
        $claves = collect(Schema::getForeignKeys('cotizacion_detalles'))->keyBy(fn ($fk) => $fk['columns'][0]);
        $this->assertSame('cotizacions', $claves['cotizacion_id']['foreign_table']);
        $this->assertSame('productos', $claves['producto_id']['foreign_table']);
    }

    public function test_adopta_tabla_legada_sin_perder_datos_y_permite_reintento(): void
    {
        $this->crearTablaLegada();
        $this->insertarCabeceraYProducto();
        $this->insertarDetalle();
        $antes = (array) DB::table('cotizacion_detalles')->first();
        $this->migracionDetalles()->up();
        $this->migracionDetalles()->up();
        $this->assertSame($antes, (array) DB::table('cotizacion_detalles')->first());
        $this->assertCount(2, Schema::getForeignKeys('cotizacion_detalles'));
        DB::table('productos')->where('id', 1)->delete();
        $this->assertNull(DB::table('cotizacion_detalles')->value('producto_id'));
        DB::table('cotizacions')->where('id', 1)->delete();
        $this->assertSame(0, DB::table('cotizacion_detalles')->count());
    }

    public function test_rechaza_huerfanos_sin_modificar_tabla(): void
    {
        $this->crearTablaLegada();
        $this->insertarCabeceraYProducto();
        $this->insertarDetalle(999);
        try {
            $this->migracionDetalles()->up();
            $this->fail('Debió rechazar referencias huérfanas.');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('huérfanas', $error->getMessage());
        }
        $this->assertSame(1, DB::table('cotizacion_detalles')->count());
        $this->assertCount(0, Schema::getForeignKeys('cotizacion_detalles'));
    }
}
