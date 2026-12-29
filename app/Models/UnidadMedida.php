<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnidadMedida extends Model
{
    protected $table = 'unidades_medida';

    protected $fillable = ['codigo', 'nombre', 'decimales'];

    protected $casts = ['decimales' => 'integer', 'activo' => 'boolean'];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'unidad_medida_id');
    }

    // Los alias históricos tienen prioridad; las nuevas unidades se resuelven
    // por su código registrado, sin necesidad de modificar el código fuente.
    public static function resolver(?string $texto): ?self
    {
        if ($texto === null || trim($texto) === '') {
            return null;
        }

        $codigo = self::codigoDesdeTexto($texto) ?? strtoupper(trim($texto));
        return self::where('codigo', $codigo)->first();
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
