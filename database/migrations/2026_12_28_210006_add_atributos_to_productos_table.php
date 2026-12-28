<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->json('atributos')->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('No eliminar atributos registrados mediante rollback automático.');
    }
};
