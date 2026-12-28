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
        'unidad_medida',
        'descripcion',
        'atributos',
        'precio_compra',
        'precio_venta',
        'stock_actual',
        'stock_minimo',
        'ubicacion_estante',
        'imagen',
        'categoria_id',
        'marca_id'
    ];

    protected $casts = ['atributos' => 'array'];

    // Compatibilidad transitoria: los formularios antiguos siguen escribiendo texto.
    // No inferir unidades desconocidas ni modificar el valor histórico mostrado.
    protected static function booted(): void
    {
        static::saving(function (Producto $producto) {
            if (!$producto->exists || $producto->isDirty('unidad_medida')) {
                $codigo = UnidadMedida::codigoDesdeTexto($producto->unidad_medida ?? 'Unidad');
                $producto->unidad_medida_id = $codigo === null
                    ? null
                    : UnidadMedida::where('codigo', $codigo)->value('id');
            }
        });
    }

    public function historialPrecios(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(HistorialPrecio::class);
    }

    public function existencias(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Existencia::class);
    }

    public function unidadNormalizada()
    {
        return $this->belongsTo(UnidadMedida::class, 'unidad_medida_id');
    }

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
