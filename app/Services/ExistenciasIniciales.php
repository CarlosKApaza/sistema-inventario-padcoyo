<?php

namespace App\Services;

use App\Models\Deposito;
use App\Models\UnidadMedida;
use App\Support\CantidadComercial;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class ExistenciasIniciales
{
    // Se llama dentro de la transacción del alta; no modifica productos existentes.
    public function preparar(mixed $filas, mixed $completo, string $unidad): array
    {
        $datos = Validator::make(['existencias' => $filas, 'conteo_completo' => $completo], [
            'existencias' => ['required', 'array', 'min:1', 'max:100'],
            'existencias.*' => ['required', 'array:deposito_id,cantidad,ubicacion_estante'],
            'existencias.*.deposito_id' => ['required', 'integer', 'distinct'],
            'existencias.*.cantidad' => ['nullable'],
            'existencias.*.ubicacion_estante' => ['nullable', 'string', 'max:100'],
            'conteo_completo' => ['required', 'boolean'],
        ])->validate();
        $precision = UnidadMedida::resolver($unidad)?->decimales ?? 0;
        $total = 0;
        $registros = [];
        $pendientes = false;
        foreach ($datos['existencias'] as $fila) {
            $deposito = Deposito::activos()->lockForUpdate()->find($fila['deposito_id']);
            if (!$deposito) {
                throw ValidationException::withMessages(['existencias' => 'Selecciona un establecimiento activo.']);
            }
            $cantidad = $fila['cantidad'] ?? null;
            if ($cantidad === null || $cantidad === '') {
                $cantidad = null;
                $pendientes = true;
            } else {
                $m = CantidadComercial::milesimas($cantidad, $precision);
                if ($m === null) {
                    throw ValidationException::withMessages(['existencias' => 'Cantidad no válida para la unidad seleccionada.']);
                }
                $total += $m;
                if ($total > 9999999999999) {
                    throw ValidationException::withMessages(['existencias' => 'El total supera el máximo permitido.']);
                }
            }
            $registros[] = ['deposito_id' => $deposito->id, 'cantidad' => $cantidad,
                'ubicacion_estante' => $fila['ubicacion_estante'] ?? null];
        }
        if ($completo && $pendientes) {
            throw ValidationException::withMessages(['existencias' => 'Completa todas las cantidades antes de confirmar el conteo.']);
        }
        return ['filas' => $registros, 'stock' => $completo
            ? intdiv($total, 1000).'.'.str_pad((string) ($total % 1000), 3, '0', STR_PAD_LEFT)
            : null];
    }
}
