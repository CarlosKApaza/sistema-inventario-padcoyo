<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historial_precios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('tipo', 10);
            $table->decimal('precio_anterior', 10, 2)->nullable();
            $table->decimal('precio_nuevo', 10, 2)->nullable();
            $table->string('unidad_anterior')->nullable();
            $table->string('unidad_nueva');
            $table->string('origen', 30);
            $table->timestamp('fecha')->useCurrent();
            $table->index(['producto_id', 'fecha', 'id']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('No eliminar el historial comercial mediante rollback automático.');
    }
};
