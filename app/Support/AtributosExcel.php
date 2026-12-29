<?php

namespace App\Support;

use Illuminate\Support\Str;
use InvalidArgumentException;

final class AtributosExcel
{
    public static function normalizar(mixed $entrada): ?array
    {
        if ($entrada === null || $entrada === '') return null;
        if (!is_string($entrada) || mb_strlen($entrada)>12000) {
            throw new InvalidArgumentException('Los atributos de Excel deben ser texto de hasta 12000 caracteres.');
        }
        $partes = [];
        foreach (explode(';',$entrada) as $parte) {
            if (trim($parte)==='') continue;
            if (!str_contains($parte,'=')) throw new InvalidArgumentException('Cada atributo debe tener el formato clave=valor.');
            [$clave,$valor] = explode('=',$parte,2);
            $clave = trim($clave);
            if (!preg_match('/^[\p{L}][\p{L}\p{M}0-9_ ]*$/uD',$clave)) {
                throw new InvalidArgumentException('Clave inválida: usa letras, números, espacios o guiones bajos.');
            }
            $clave = preg_replace('/ +/','_',strtolower(Str::ascii($clave,'es')));
            $partes[] = $clave.'='.$valor;
        }
        // El parser común detecta también colisiones tras normalizar.
        return AtributosProducto::normalizar(implode(';',$partes));
    }
}
