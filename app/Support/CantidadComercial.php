<?php

namespace App\Support;

final class CantidadComercial
{
    public const MAX_CENTAVOS = 9999999999;

    // DECIMAL(13,3), en milésimas enteras. Acepta ceros finales sin perder precisión.
    public static function milesimas(mixed $valor, int $decimales): ?int
    {
        if ((!is_string($valor) && !is_int($valor) && !is_float($valor))
            || $decimales < 0 || $decimales > 3
            || !preg_match('/^([0-9]{1,10})(?:\.([0-9]+))?$/D', (string) $valor, $partes)) {
            return null;
        }
        $fraccion = rtrim($partes[2] ?? '', '0');
        if (strlen($fraccion) > $decimales) {
            return null;
        }
        return (int) $partes[1] * 1000 + (int) str_pad($fraccion, 3, '0');
    }

    public static function centavos(mixed $valor): ?int
    {
        $milesimas = self::milesimas($valor, 2);
        if ($milesimas === null || $milesimas > self::MAX_CENTAVOS * 10) {
            return null;
        }
        return intdiv($milesimas, 10);
    }

    // Redondeo comercial por línea, sin multiplicaciones de coma flotante.
    public static function subtotalCentavos(int $precio, int $cantidad): ?int
    {
        if ($precio <= 0 || $cantidad <= 0
            || $cantidad > intdiv(self::MAX_CENTAVOS * 1000 + 499, $precio)) {
            return null;
        }
        return intdiv($precio * $cantidad + 500, 1000);
    }
}
