<?php

namespace App\Support;

use InvalidArgumentException;

final class AtributosProducto
{
    // Contrato compartido por formulario, API e importador futuro.
    // Valores textuales preservan medidas comerciales, ceros y unidades.
    public static function normalizar(mixed $entrada): ?array
    {
        if ($entrada === null || $entrada === '') {
            return null;
        }

        $pares = [];
        if (is_string($entrada)) {
            if (mb_strlen($entrada) > 12000) {
                throw new InvalidArgumentException('Los atributos superan la longitud permitida.');
            }

            foreach (explode(';', $entrada) as $parte) {
                if (trim($parte) === '') {
                    continue;
                }
                if (!str_contains($parte, '=')) {
                    throw new InvalidArgumentException('Cada atributo debe tener el formato clave=valor.');
                }
                $pares[] = explode('=', $parte, 2);
            }
        } elseif (is_array($entrada)) {
            foreach ($entrada as $clave => $valor) {
                $pares[] = [$clave, $valor];
            }
        } else {
            throw new InvalidArgumentException('Los atributos deben ser texto clave=valor o un objeto de valores textuales.');
        }

        if (count($pares) > 40) {
            throw new InvalidArgumentException('Se permiten hasta 40 atributos por producto.');
        }

        $atributos = [];
        foreach ($pares as [$clave, $valor]) {
            if (!is_string($clave) || !is_string($valor)) {
                throw new InvalidArgumentException('Las claves y valores de atributos deben ser texto.');
            }
            $clave = strtolower(trim($clave));
            $valor = trim($valor);

            if (!preg_match('/^[a-z][a-z0-9_]{0,59}$/D', $clave)) {
                throw new InvalidArgumentException('Clave de atributo inválida: usa letras sin tildes, números y guiones bajos.');
            }
            if ($valor === '' || mb_strlen($valor) > 200 || preg_match('/[;\x00-\x1F\x7F]/u', $valor) !== 0) {
                throw new InvalidArgumentException('Cada atributo requiere un valor de hasta 200 caracteres, sin punto y coma ni saltos de línea.');
            }
            if (array_key_exists($clave, $atributos)) {
                throw new InvalidArgumentException('Atributo duplicado: '.$clave.'.');
            }
            $atributos[$clave] = $valor;
        }

        return $atributos === [] ? null : $atributos;
    }
}
