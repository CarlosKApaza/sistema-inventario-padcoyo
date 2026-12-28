<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ubicaciones físicas: tanto locales comerciales como depósitos.
        Schema::create('depositos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 150)->unique();
            $table->string('tipo', 20);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('No eliminar ubicaciones registradas mediante rollback automático.');
    }
};
