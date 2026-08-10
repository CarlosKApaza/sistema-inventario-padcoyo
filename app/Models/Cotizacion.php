<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cotizacion extends Model
{
    use HasFactory;

    // Tu tabla apuntando correctamente a la de MySQL
    protected $table = 'cotizacions'; 

    // 🔥 LA MAGIA: Le decimos a Laravel que una cotización tiene MUCHOS detalles
    public function detalles()
    {
        return $this->hasMany(CotizacionDetalle::class, 'cotizacion_id', 'id');
    }
}
