<?php

namespace Tests\Unit;

use App\Support\AtributosProducto;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AtributosProductoTest extends TestCase
{
    public function test_normaliza_el_formato_del_excel_sin_inventar_conversiones(): void
    {
        $this->assertSame([
            'numero' => '6', 'diametro' => '6 mm', 'medida_comercial' => '1/4"',
        ], AtributosProducto::normalizar(' Numero=6; diametro=6 mm; medida_comercial=1/4"; '));
        $this->assertSame(['color' => 'Azul', 'codigo' => 'A=B', 'nivel' => '0'],
            AtributosProducto::normalizar(['Color' => ' Azul ', 'codigo' => 'A=B', 'nivel' => '0']));
        $this->assertNull(AtributosProducto::normalizar(null));
        $this->assertNull(AtributosProducto::normalizar(' ; '));
    }

    public function test_rechaza_formatos_invalidos(): void
    {
        foreach ([
            'diametro', 'diametro=', 'diámetro=6 mm', 'a=1; A=2',
            ['color' => ['azul']], ['color' => 5], ['color' => 'a;b'],
            ['color' => "a\nb"], ['a' => str_repeat('x', 201)], ['a', 'b'],
        ] as $entrada) {
            try {
                AtributosProducto::normalizar($entrada);
                $this->fail('Debió rechazar atributos inválidos.');
            } catch (InvalidArgumentException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }
}
