<?php

namespace App\Services;

use App\Models\Producto;
use App\Support\CantidadComercial;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class RegistroPrecios
{
    public function crear(array $datos, ?int $usuarioId = null, string $origen = 'alta_producto'): Producto
    {
        return DB::transaction(function () use ($datos, $usuarioId, $origen) {
            $this->validarPrecios($datos);
            $automatico = !isset($datos['codigo']) || trim((string) $datos['codigo']) === '';
            if ($automatico) {
                // El código provisional nunca se publica fuera de la transacción.
                $datos['codigo'] = 'PROD-'.strtoupper((string) Str::ulid());
            }
            $producto = Producto::create($datos);
            if ($automatico) {
                $base = 'P-'.str_pad((string) $producto->id, 6, '0', STR_PAD_LEFT);
                $codigo = $base;
                $sufijo = 0;
                while (Producto::where('codigo', $codigo)->exists()) {
                    $codigo = $base.'-'.(++$sufijo);
                }
                $producto->codigo = $codigo;
                $producto->save();
            }
            $producto->refresh();
            $this->registrar($producto, [], $usuarioId, $origen);
            return $producto;
        });
    }

    // El futuro importador y editor deben usar este servicio, no actualizar precios por SQL.
    public function actualizar(
        int|string $id,
        array $datos,
        ?int $usuarioId = null,
        string $origen = 'edicion_producto',
        ?callable $validar = null
    ): Producto {
        return DB::transaction(function () use ($id, $datos, $usuarioId, $origen, $validar) {
            $producto = Producto::query()->lockForUpdate()->findOrFail($id);
            if ($validar !== null) {
                $validar($producto);
            }
            if (array_key_exists('codigo', $datos) && $datos['codigo'] !== $producto->codigo) {
                throw ValidationException::withMessages(['codigo' => 'El código del producto es permanente.']);
            }
            $this->validarPrecios($datos);
            $anteriores = $producto->getAttributes();
            $producto->fill($datos)->save();
            $producto->refresh();
            $this->registrar($producto, $anteriores, $usuarioId, $origen);
            return $producto;
        });
    }

    private function validarPrecios(array $datos): void
    {
        foreach (['precio_compra', 'precio_venta'] as $campo) {
            if (array_key_exists($campo, $datos) && $datos[$campo] !== null
                && CantidadComercial::centavos($datos[$campo]) === null) {
                throw ValidationException::withMessages([$campo => 'Importe inválido.']);
            }
        }
    }

    private function registrar(Producto $producto, array $anteriores, ?int $usuarioId, string $origen): void
    {
        foreach (['compra' => 'precio_compra', 'venta' => 'precio_venta'] as $tipo => $campo) {
            $anterior = $anteriores[$campo] ?? null;
            $nuevo = $producto->{$campo};
            // Comparar en centavos para no duplicar registros por formato: 80 = 80.00.
            $centavosAntes = CantidadComercial::centavos($anterior);
            $centavosAhora = CantidadComercial::centavos($nuevo);
            if ($anterior !== null && $centavosAntes === null) {
                throw ValidationException::withMessages([$campo => 'El precio legado requiere revisión antes de modificarlo.']);
            }
            if ($centavosAntes === $centavosAhora) {
                continue;
            }

            $producto->historialPrecios()->create([
                'tipo' => $tipo,
                'precio_anterior' => $anterior,
                'precio_nuevo' => $nuevo,
                'unidad_anterior' => $anteriores['unidad_medida'] ?? null,
                'unidad_nueva' => $producto->unidad_medida,
                'usuario_id' => $usuarioId,
                'origen' => $origen,
                'fecha' => now(),
            ]);
        }
    }
}
