<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnidadMedida extends Model
{
    protected $table = 'unidades_medida';

    protected $fillable = ['codigo', 'nombre', 'decimales'];

    protected $casts = ['decimales' => 'integer'];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'unidad_medida_id');
    }

    // ML significa metro lineal en el formulario legado de PADCOYO.
    // No usar esta equivalencia para interpretar mililitros de otras fuentes.
    public static function codigoDesdeTexto(?string $texto): ?string
    {
        if ($texto === null || trim($texto) === '') {
            return null;
        }

        return match (strtoupper(trim($texto))) {
            'UNIDAD', 'PZA' => 'PZA',
            'ML', 'M' => 'M',
            'ROLLO', 'RLL' => 'RLL',
            'PAR', 'BL', 'BR', 'KG', 'CJ', 'JGO', 'M3', 'GI' => strtoupper(trim($texto)),
            default => null,
        };
    }
}
