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
        $this->seed(\Database\Seeders\DepositoSeeder::class);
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
            ->assertSee('data-decimales="2"', false)
            ->assertSee('inv-form-layout')->assertSee('inv-form-media')
            ->assertSee('Subir fotografía')->assertSee('Deshacer selección')
            ->assertSeeInOrder(['id="imagen"', 'id="filas-atributos-producto"', 'id="nombre"', 'id="precio_venta"'], false);
    }

    public function test_codigo_automatico_unico_y_permanente(): void
    {
        $datos = ['nombre' => 'Manguera', 'unidad_medida' => 'M'];
        $this->postJson('/api/productos', $datos)->assertOk();
        $this->postJson('/api/productos', $datos)->assertOk();
        $productos = Producto::orderBy('id')->get();
        $this->assertCount(2, $productos);
        $p = $productos[0];
        $this->assertMatchesRegularExpression('/^P-[0-9]{6,}$/', $p->codigo);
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

    public function test_alta_rapida_crea_y_selecciona_catalogos_sin_duplicar(): void
    {
        $f = $this->postJson('/api/catalogos/familia', ['nombre' => 'Prueba'])->assertOk()->json('registro.id');
        $datos = ['nombre' => 'Categoría prueba', 'familia_id' => $f];
        $c = $this->postJson('/api/catalogos/categoria', $datos)->assertOk()->json('registro.id');
        $this->postJson('/api/catalogos/categoria', $datos)->assertOk()->assertJsonPath('registro.id', $c);
        $m = $this->postJson('/api/catalogos/marca', ['nombre' => 'Marca prueba'])->assertOk()->json('registro.id');
        $this->postJson('/api/catalogos/unidad', ['nombre'=>'Litro','codigo'=>'L','decimales'=>2])->assertOk();
        $this->postJson('/api/productos', [
            'nombre'=>'Producto prueba','unidad_medida'=>'L','categoria_id'=>$c,'marca_id'=>$m,'stock_actual'=>1.25,
        ])->assertOk();
        $this->assertEquals($f, Producto::sole()->categoria->familia_id);
        $this->assertEquals(2, Producto::sole()->unidadNormalizada->decimales);
    }

    public function test_categoria_legada_requiere_confirmacion_y_no_se_mueve_entre_familias(): void
    {
        $cat = Categoria::create(['nombre'=>'Fierros']);
        $f = Familia::firstOrFail();
        $datos = ['nombre'=>'Fierros','familia_id'=>$f->id];
        $this->postJson('/api/catalogos/categoria', $datos)->assertStatus(409)->assertJsonPath('categoria_legada', true);
        $this->assertNull($cat->fresh()->familia_id);
        $this->postJson('/api/catalogos/categoria', $datos + ['vincular_legada'=>true])->assertOk();
        $this->assertEquals($f->id, $cat->fresh()->familia_id);
        $otra = Familia::where('id','!=',$f->id)->firstOrFail();
        $nueva = $this->postJson('/api/catalogos/categoria', ['nombre'=>'Fierros','familia_id'=>$otra->id])->assertOk()->json('registro.id');
        $this->assertNotEquals($cat->id, $nueva);
        $this->assertEquals($f->id, $cat->fresh()->familia_id);
        $this->assertEquals(2, Categoria::where('nombre','Fierros')->count());
    }

    public function test_rechaza_alias_reservados_y_alta_desde_lan(): void
    {
        $this->postJson('/api/catalogos/unidad', ['nombre'=>'Mililitro','codigo'=>'ML','decimales'=>0])->assertStatus(422);
        $this->withServerVariables(['REMOTE_ADDR'=>'192.168.1.50'])
            ->postJson('/api/catalogos/marca', ['nombre'=>'No permitida'])->assertStatus(403);
    }

    public function test_codigo_corto_no_reutiliza_codigo_legado(): void
    {
        Producto::create(['codigo'=>'P-000002','nombre'=>'Legado','unidad_medida'=>'PZA']);
        $this->postJson('/api/productos',['nombre'=>'Nuevo','unidad_medida'=>'PZA'])->assertOk();
        $this->assertSame('P-000002', Producto::findOrFail(1)->codigo);
        $this->assertSame('P-000002-1', Producto::findOrFail(2)->codigo);
    }

    public function test_pos_muestra_tres_grupos_de_filtros_reales(): void
    {
        $familia = Familia::where('nombre', 'Plomería')->firstOrFail();
        $categoria = Categoria::create(['nombre'=>'Mangueras prueba', 'familia_id'=>$familia->id]);
        $marca = \App\Models\Marca::create(['nombre'=>'Marca filtro']);
        $this->get('/modulo/pos')->assertOk()
            ->assertSee('id="pos-modal-filtros"', false)
            ->assertSee('data-pos-filter="familia"', false)
            ->assertSee('data-pos-filter="categoria"', false)
            ->assertSee('data-pos-filter="marca"', false)
            ->assertSee('Mangueras prueba')->assertSee('Marca filtro')
            ->assertDontSee('id="pos-panel-filtros"', false);
        $this->postJson('/api/productos', ['nombre'=>'Manguera','unidad_medida'=>'M',
            'categoria_id'=>$categoria->id,'marca_id'=>$marca->id])->assertOk();
        $this->getJson('/api/productos')->assertOk()
            ->assertJsonPath('0.categoria.familia_id', $familia->id);
    }

    public function test_alta_con_ubicaciones_y_conteo_confirmado(): void
    {
        $ids = \App\Models\Deposito::orderBy('id')->pluck('id');
        $this->get('/modulo/inventario')->assertOk()->assertSee('Depósito Barrio Libertadores')->assertSee('Ferretería Principal');
        $this->postJson('/api/productos', ['nombre'=>'Manguera nueva','unidad_medida'=>'M','precio_venta'=>12,
            'existencias'=>[
                ['deposito_id'=>$ids[0],'cantidad'=>'3.375','ubicacion_estante'=>'A'],
                ['deposito_id'=>$ids[1],'cantidad'=>'2.125'],
            ], 'conteo_completo'=>true])->assertOk();
        $p = Producto::sole();
        $this->assertEquals(5.5, $p->stock_actual);
        $this->assertSame(2, $p->existencias()->count());
        $this->assertSame(1, $p->historialPrecios()->count());
        $this->patchJson('/api/productos/'.$p->id, ['stock_actual'=>10])->assertStatus(422);
        $this->patchJson('/api/productos/'.$p->id, ['nombre'=>'Editado'])->assertOk();
        $this->getJson('/api/productos/'.$p->id)->assertOk()->assertJsonCount(2,'existencias');
        $this->assertEquals(5.5, $p->fresh()->stock_actual);
    }

    public function test_conteo_parcial_no_habilita_stock_y_rechaza_confirmacion_incompleta(): void
    {
        $id = \App\Models\Deposito::firstOrFail()->id;
        $datos = ['nombre'=>'Pendiente','unidad_medida'=>'PZA','precio_venta'=>10,
            'existencias'=>[['deposito_id'=>$id,'cantidad'=>null]]];
        $this->postJson('/api/productos', $datos + ['conteo_completo'=>true])->assertStatus(422);
        $this->assertSame(0, Producto::count());
        $this->postJson('/api/productos', $datos)->assertOk();
        $p = Producto::sole();
        $this->assertNull($p->stock_actual);
        $this->assertNull($p->existencias()->sole()->cantidad);
    }

    public function test_no_mezcla_saldos_ni_admite_filas_duplicadas_o_fracciones_invalidas(): void
    {
        $id = \App\Models\Deposito::firstOrFail()->id;
        $base = ['nombre'=>'Prueba','unidad_medida'=>'PZA'];
        foreach ([
            ['existencias'=>[['deposito_id'=>$id,'cantidad'=>1]],'stock_actual'=>10],
            ['existencias'=>[['deposito_id'=>$id,'cantidad'=>1],['deposito_id'=>$id,'cantidad'=>2]]],
            ['existencias'=>[['deposito_id'=>$id,'cantidad'=>'1.5']]],
        ] as $extra) {
            $this->postJson('/api/productos', $base + $extra)->assertStatus(422);
        }
        $this->assertSame(0, Producto::count());
    }

    public function test_inventario_muestra_filtros_y_depositos_reales(): void
    {
        $familia = Familia::where('nombre','Plomería')->firstOrFail();
        Categoria::create(['nombre'=>'Mangueras filtro','familia_id'=>$familia->id]);
        $marca = \App\Models\Marca::create(['nombre'=>'Marca inventario']);
        $this->get('/modulo/inventario')->assertOk()
            ->assertSee('id="inv-sidebar"', false)
            ->assertSee('id="inv-total-productos"', false)
            ->assertSee('id="inv-total-pendiente"', false)
            ->assertSee('id="inv-conteo-completo" disabled', false)
            ->assertDontSee('id="inv-modal-filtros"', false)
            ->assertSee('id="inv-tamano-pagina"', false)
            ->assertSee('<option value="25" selected>25</option>', false)
            ->assertSee('id="inv-paginas"', false)
            ->assertSee('data-inv-filter="familia"', false)
            ->assertSee('data-inv-filter="categoria"', false)
            ->assertSee('data-inv-filter="marca"', false)
            ->assertSee('data-inv-filter="ubicacion"', false)
            ->assertSee('data-inv-filter="stock"', false)
            ->assertSee('Mangueras filtro')->assertSee($marca->nombre)
            ->assertSee('Depósito Barrio Libertadores')
            ->assertSee('Sin depósito registrado')->assertSee('Por inventariar');
    }

    public function test_bd_impide_duplicados_en_misma_familia(): void
    {
        $familia = Familia::firstOrFail();
        Categoria::create(['nombre'=>'Accesorios','familia_id'=>$familia->id]);
        $this->expectException(\Illuminate\Database\QueryException::class);
        Categoria::create(['nombre'=>'Accesorios','familia_id'=>$familia->id]);
    }

    public function test_bd_impide_duplicados_legados_sin_familia(): void
    {
        Categoria::create(['nombre'=>'Legada']);
        $this->expectException(\Illuminate\Database\QueryException::class);
        Categoria::create(['nombre'=>'Legada']);
    }

    public function test_administrador_protege_referencias_y_desactiva_marca(): void
    {
        $m = $this->postJson('/api/catalogos/marca',['nombre'=>'Marca prueba'])->assertOk()->json('registro.id');
        $this->postJson('/api/productos',['nombre'=>'Producto','unidad_medida'=>'PZA','marca_id'=>$m])->assertOk();
        $p = Producto::sole();
        $this->deleteJson('/api/catalogos/marca/'.$m)->assertStatus(409);
        $this->patchJson('/api/catalogos/marca/'.$m,['nombre'=>'Renombrada','activo'=>false])->assertOk();
        $this->postJson('/api/productos',['nombre'=>'Otro','unidad_medida'=>'PZA','marca_id'=>$m])->assertStatus(422);
        $this->patchJson('/api/productos/'.$p->id,['nombre'=>'Editado','marca_id'=>$m])->assertOk();
        $this->assertEquals($m,$p->fresh()->marca_id);
        $this->getJson('/api/catalogos/marca')->assertOk()->assertJsonPath('registros.0.referencias',1);
    }

    public function test_administrador_elimina_registro_libre_y_protege_unidades_base(): void
    {
        $m = $this->postJson('/api/catalogos/marca',['nombre'=>'Libre'])->assertOk()->json('registro.id');
        $this->deleteJson('/api/catalogos/marca/'.$m)->assertOk();
        $u = UnidadMedida::where('codigo','PZA')->firstOrFail();
        $this->deleteJson('/api/catalogos/unidad/'.$u->id)->assertStatus(409);
        $this->get('/modulo/configuracion')->assertOk()->assertSee('id="cat-workspace"',false);
        $this->withServerVariables(['REMOTE_ADDR'=>'192.168.1.50'])->deleteJson('/api/catalogos/unidad/'.$u->id)->assertStatus(403);
    }

    public function test_ruta_historial_registrada(): void
    {
        $ruta = app('router')->getRoutes()->getByName('productos.historial-precios');
        $this->assertNotNull($ruta);
        $this->assertSame('api/productos/{id}/historial-precios', $ruta->uri());
        $this->assertContains('GET', $ruta->methods());
        $this->assertSame(\App\Http\Controllers\ConsultaHistorialPrecioController::class.'@index', $ruta->getActionName());
    }

    public function test_consulta_detalle_y_historial_real_sin_inventar_registros(): void
    {
        $this->postJson('/api/productos',['nombre'=>'Precio prueba','unidad_medida'=>'PZA','precio_venta'=>80])->assertOk();
        $p=Producto::sole();
        $this->patchJson('/api/productos/'.$p->id,['precio_venta'=>90])->assertOk();
        $this->getJson('/api/productos/'.$p->id)->assertOk()->assertJsonPath('nombre','Precio prueba');
        $this->getJson('/api/productos/'.$p->id.'/historial-precios?tipo=venta')->assertOk()
            ->assertJsonPath('total',2)->assertJsonPath('data.0.precio_anterior','80.00')->assertJsonPath('data.0.precio_nuevo','90.00');
        $this->getJson('/api/productos/'.$p->id.'/historial-precios?tipo=compra')->assertOk()->assertJsonPath('total',0);
        $vista = $this->get('/modulo/inventario')->assertOk();
        foreach ([
            'inv-detalle-producto',
            'inv-detalle-titulo',
            'inv-historial-tipo',
            'inv-detalle-estado',
            'inv-detalle-contenido',
            'inv-detalle-editar',
            'inv-detalle-img',
            'inv-detalle-nombre',
            'inv-detalle-codigo',
            'inv-detalle-stock',
            'inv-detalle-clasificacion',
            'inv-detalle-precios',
            'inv-detalle-ubicaciones',
            'inv-detalle-descripcion',
            'inv-detalle-atributos',
            'inv-detalle-extra',
            'inv-historial-estado',
            'inv-historial-filas',
            'inv-historial-pagina',
            'inv-historial-anterior',
            'inv-historial-siguiente',
        ] as $idHtml) {
            $vista->assertSee('id="'.$idHtml.'"', false);
        }
        $this->withServerVariables(['REMOTE_ADDR'=>'192.168.1.50'])->getJson('/api/productos/'.$p->id.'/historial-precios')->assertStatus(403);
    }

    public function test_configuracion_separa_catalogos_y_establecimientos(): void
    {
        $this->get('/modulo/configuracion')->assertOk()
            ->assertSee('id="ajustes-inicio"',false)
            ->assertSee('data-ajuste="catalogos"',false)
            ->assertSee('data-ajuste="establecimientos"',false)
            ->assertSee('id="cat-workspace" hidden',false)
            ->assertSee('id="cat-volver"',false)
            ->assertSee('Copias de seguridad')
            ->assertDontSee('data-ajuste="respaldos"',false)
            ->assertSee('id="cat-tipo-nota"',false);
    }

    public function test_tipo_de_ubicacion_editable_solo_sin_existencias(): void
    {
        $d = \App\Models\Deposito::where('codigo','DEP-LIBERTADORES')->firstOrFail();
        $url = '/api/catalogos/deposito/'.$d->id;
        $datos = ['nombre'=>$d->nombre,'activo'=>true,'tipo'=>'tienda'];
        $this->patchJson($url,$datos+['codigo'=>'OTRO'])->assertOk()->assertJsonPath('registro.tipo','tienda');
        $this->assertSame('DEP-LIBERTADORES',$d->fresh()->codigo);
        $this->patchJson($url,array_replace($datos,['tipo'=>'otro']))->assertStatus(422);
        $this->postJson('/api/productos',['nombre'=>'Prueba ubicación','unidad_medida'=>'PZA'])->assertOk();
        $producto = Producto::sole();
        $producto->existencias()->create(['deposito_id'=>$d->id,'cantidad'=>0]);
        $this->patchJson($url,array_replace($datos,['tipo'=>'deposito']))->assertStatus(409);
        $this->assertSame('tienda',$d->fresh()->tipo);
        $this->patchJson($url,array_replace($datos,['nombre'=>'Nombre corregido']))->assertOk();
        $this->assertSame('Nombre corregido',$d->fresh()->nombre);
        $this->assertSame(1,$d->existencias()->count());
    }
}
