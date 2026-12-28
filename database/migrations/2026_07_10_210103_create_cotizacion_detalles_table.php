<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cotizacion_detalles')) {
            Schema::create('cotizacion_detalles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cotizacion_id')->constrained('cotizacions')->cascadeOnDelete();
                $table->foreignId('producto_id')->nullable()->constrained('productos')->nullOnDelete();
                $table->string('codigo_producto');
                $table->string('nombre_producto');
                $table->integer('cantidad');
                $table->decimal('precio_unitario', 10, 2);
                $table->decimal('subtotal', 10, 2);
                $table->timestamps();
            });

            return;
        }

        // Una ejecución histórica fallida pudo dejar la tabla y sus datos
        // sin registrar la migración. Adoptarla sin recrearla ni borrar filas.
        if (!Schema::hasColumns('cotizacion_detalles', [
            'id', 'cotizacion_id', 'producto_id', 'codigo_producto',
            'nombre_producto', 'cantidad', 'precio_unitario', 'subtotal',
            'created_at', 'updated_at',
        ]) || !Schema::hasTable('cotizacions') || !Schema::hasTable('productos')) {
            throw new RuntimeException('Esquema de cotizaciones inesperado. Revisar antes de migrar.');
        }

        $cotizacionesHuerfanas = DB::table('cotizacion_detalles as d')
            ->leftJoin('cotizacions as c', 'd.cotizacion_id', '=', 'c.id')
            ->whereNull('c.id')->exists();

        $productosHuerfanos = DB::table('cotizacion_detalles as d')
            ->leftJoin('productos as p', 'd.producto_id', '=', 'p.id')
            ->whereNotNull('d.producto_id')->whereNull('p.id')->exists();

        if ($cotizacionesHuerfanas || $productosHuerfanos) {
            throw new RuntimeException('Existen referencias huérfanas en cotizaciones. No se modificaron filas.');
        }

        // Revisar ambas relaciones antes de aplicar DDL. Permite reintentar
        // si MariaDB confirmó una restricción antes de un error posterior.
        $claves = Schema::getForeignKeys('cotizacion_detalles');
        $esperadas = [
            'cotizacion_id' => ['tabla' => 'cotizacions', 'borrado' => 'cascade'],
            'producto_id' => ['tabla' => 'productos', 'borrado' => 'set null'],
        ];
        $faltantes = [];

        foreach ($esperadas as $columna => $esperada) {
            $encontradas = array_values(array_filter($claves,
                fn ($clave) => in_array($columna, $clave['columns'], true)));

            if (count($encontradas) === 0) {
                $faltantes[$columna] = $esperada;
                continue;
            }

            $clave = $encontradas[0];
            if (count($encontradas) !== 1
                || $clave['columns'] !== [$columna]
                || $clave['foreign_table'] !== $esperada['tabla']
                || $clave['foreign_columns'] !== ['id']
                || strtolower($clave['on_delete']) !== $esperada['borrado']) {
                throw new RuntimeException('Restricción inesperada en cotizacion_detalles: '.$columna);
            }
        }

        if ($faltantes !== []) {
            Schema::table('cotizacion_detalles', function (Blueprint $table) use ($faltantes) {
                foreach ($faltantes as $columna => $esperada) {
                    $table->foreign($columna)->references('id')
                        ->on($esperada['tabla'])->onDelete($esperada['borrado']);
                }
            });
        }
    }

    public function down(): void
    {
        // La misma migración puede adoptar una tabla anterior con datos.
        // No eliminarla automáticamente durante un rollback.
        throw new RuntimeException('Migración de adopción no reversible automáticamente. Usar respaldo verificado y recuperación controlada.');
    }
};
