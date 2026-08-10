<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cotizacions', function (Blueprint $table) {
            $table->id();
            $table->string('numero_cotizacion')->unique(); // Ej: COT-2026-1542
            $table->string('nombre_cliente');
            $table->string('contacto_cliente')->nullable(); // Teléfono o correo, opcional
            $table->decimal('total_neto', 10, 2); // 10 dígitos, 2 decimales. ¡Clave para filtrar precios!
            $table->date('fecha_emision');
            $table->date('fecha_vencimiento');
            $table->timestamps(); // Crea automáticamente created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cotizacions');
    }
};
