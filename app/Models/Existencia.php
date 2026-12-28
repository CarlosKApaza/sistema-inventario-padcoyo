<?php

namespace App\Models;

use App\Support\CantidadComercial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class Existencia extends Model
{
    protected $table = 'existencias';

    protected $fillable = ['producto_id', 'deposito_id', 'cantidad', 'ubicacion_estante'];

    protected $casts = ['cantidad' => 'decimal:3'];

    protected static function booted(): void
    {
        static::saving(function (Existencia $existencia) {
            // Consultar la unidad vigente, sin usar una relación previamente cacheada.
            $producto = $existencia->producto()->with('unidadNormalizada')->firstOrFail();
            $decimales = $producto->unidadNormalizada?->decimales ?? 0;
            // Validar el valor original, no el valor redondeado por el cast decimal.
            $cantidad = $existencia->getAttributes()['cantidad'] ?? null;
            if ($cantidad !== null && CantidadComercial::milesimas($cantidad, $decimales) === null) {
                throw ValidationException::withMessages([
                    'cantidad' => 'La existencia debe ser no negativa y compatible con la unidad del producto.',
                ]);
            }
        });
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function deposito(): BelongsTo
    {
        return $this->belongsTo(Deposito::class);
    }
}
