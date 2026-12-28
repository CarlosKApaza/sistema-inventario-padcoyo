<?php

namespace Tests\Unit;

use App\Support\CantidadComercial as Cantidad;
use PHPUnit\Framework\TestCase;

class CantidadComercialTest extends TestCase
{
    public function test_precision_y_limites(): void
    {
        $this->assertSame(25500, Cantidad::milesimas('25.500', 3));
        $this->assertSame(750, Cantidad::milesimas(0.75, 3));
        $this->assertSame(2000, Cantidad::milesimas('2.000', 0));
        $this->assertSame(0, Cantidad::milesimas('0', 0));
        foreach (['0.001', '1.5', '-1', '1e2', '1.0001', null, true] as $valor) {
            $this->assertNull(Cantidad::milesimas($valor, 0));
        }
        $this->assertNull(Cantidad::milesimas('1.0001', 3));
        $this->assertNull(Cantidad::milesimas('10000000000', 3));
    }

    public function test_importes_en_centavos_y_redondeo_por_linea(): void
    {
        $this->assertSame(1250, Cantidad::centavos('12.50'));
        $this->assertSame(313, Cantidad::subtotalCentavos(1250, 250));
        $this->assertSame(938, Cantidad::subtotalCentavos(1250, 750));
        $this->assertSame(1, Cantidad::subtotalCentavos(1, 500));
        $this->assertNull(Cantidad::subtotalCentavos(Cantidad::MAX_CENTAVOS, 2000));
        $this->assertNull(Cantidad::centavos('1.001'));
    }
}
