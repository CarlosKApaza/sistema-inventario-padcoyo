<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Producto extends Model
{
    use HasFactory;

    protected $fillable = [
        'codigo',
        'nombre',
        // 🔥 AGREGA ESTA LÍNEA EN TU ARRAY FILLABLE:
        'unidad_medida',
        'descripcion',
        'precio_compra',
        'precio_venta',
        'stock_actual',
        'stock_minimo',
        'ubicacion_estante',
        'imagen',
        'categoria_id',
        'marca_id'
    ];

    // Relación: Un producto pertenece a una Categoría
    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    // Relación: Un producto pertenece a una Marca
    public function marca()
    {
        return $this->belongsTo(Marca::class);
    }
}
