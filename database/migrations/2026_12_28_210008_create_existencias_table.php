<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('existencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->foreignId('deposito_id')->constrained('depositos')->restrictOnDelete();
            $table->decimal('cantidad', 13, 3)->nullable()->default(null);
            $table->string('ubicacion_estante', 100)->nullable();
            $table->timestamps();
            $table->unique(['producto_id', 'deposito_id']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('No eliminar existencias registradas mediante rollback automático.');
    }
};
