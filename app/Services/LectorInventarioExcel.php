<?php

namespace App\Services;

use App\Models\UnidadMedida;
use App\Support\AtributosExcel;
use App\Support\CantidadComercial;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use ZipArchive;

final class LectorInventarioExcel
{
    public const CAMPOS = ['nombre','descripcion','categoria','marca','unidad_medida','precio_compra','precio_venta','stock_actual','stock_minimo','ubicacion_estante','atributos'];
    public const MAX_FILAS = 5000;
    private const MAX_FILAS_HOJA = 10000;
    private const MAX_COLUMNAS = 32;

    public function leer(string $ruta): array
    {
        $this->validarArchivo($ruta);
        $lector = new Xlsx();
        $lector->setReadDataOnly(true);
        $lector->setReadEmptyCells(false);
        if (!$lector->canRead($ruta)) {
            throw new InvalidArgumentException('El archivo no es un libro XLSX válido.');
        }
        $info = $lector->listWorksheetInfo($ruta);
        if (count($info) > 32 || count($info) === 0) {
            throw new InvalidArgumentException('Se admiten entre 1 y 32 hojas.');
        }
        foreach ($info as $hoja) {
            if ($hoja['totalRows'] > self::MAX_FILAS_HOJA || $hoja['totalColumns'] > self::MAX_COLUMNAS) {
                throw new InvalidArgumentException('La hoja '.$hoja['worksheetName'].' supera el límite de filas o columnas de la vista previa.');
            }
        }

        $libro = $lector->load($ruta);
        try {
            $filas = [];
            $hojas = [];
            $codigos = [];
            foreach ($libro->getWorksheetIterator() as $hoja) {
                $nombre = $hoja->getTitle();
                $columnas = Coordinate::columnIndexFromString($hoja->getHighestDataColumn());
                $ultimaFila = $hoja->getHighestDataRow();
                if ($columnas > self::MAX_COLUMNAS || $ultimaFila > self::MAX_FILAS_HOJA) {
                    throw new InvalidArgumentException('La hoja '.$nombre.' supera los límites de lectura.');
                }
                try {
                    $mapa = $this->encabezados($hoja,$columnas);
                } catch (InvalidArgumentException $e) {
                    $hojas[] = ['nombre'=>$nombre,'filas'=>0,'con_codigo'=>false,'errores'=>[$e->getMessage()]];
                    continue;
                }

                $cantidad = 0;
                for ($n=2; $n<=$ultimaFila; $n++) {
                    $datos = array_fill_keys(array_merge(self::CAMPOS,['codigo']),null);
                    $errores = [];
                    $tieneDatos = false;
                    for ($col=1; $col<=$columnas; $col++) {
                        $coord = Coordinate::stringFromColumnIndex($col).$n;
                        try {
                            $valor = $this->valor($hoja,$coord);
                        } catch (InvalidArgumentException $e) {
                            $errores[] = $coord.': '.$e->getMessage();
                            $tieneDatos = true;
                            continue;
                        }
                        if ($valor === null) continue;
                        $tieneDatos = true;
                        if (!isset($mapa[$col])) {
                            $errores[] = $coord.': dato sin encabezado reconocido.';
                            continue;
                        }
                        $datos[$mapa[$col]] = $valor;
                    }
                    if (!$tieneDatos) continue;
                    if (count($filas) >= self::MAX_FILAS) {
                        throw new InvalidArgumentException('El libro supera 5000 filas con datos. Divide el inventario en archivos más pequeños.');
                    }
                    [$validacion,$pendientes] = $this->revisar($datos);
                    $errores = array_merge($errores,$validacion);
                    $indice = count($filas);
                    $normalizados = null;
                    try { $normalizados = AtributosExcel::normalizar($datos['atributos']); }
                    catch (InvalidArgumentException $e) { /* Ya consta en errores de fila. */ }
                    $filas[] = ['hoja'=>$nombre,'fila'=>$n,'datos'=>$datos,'atributos_normalizados'=>$normalizados,'errores'=>$errores,'pendientes'=>$pendientes];
                    if ($datos['codigo'] !== null) {
                        $clave = mb_strtoupper((string)$datos['codigo']);
                        $codigos[$clave][] = $indice;
                    }
                    $cantidad++;
                }
                $hojas[] = ['nombre'=>$nombre,'filas'=>$cantidad,'con_codigo'=>in_array('codigo',$mapa,true),'errores'=>[]];
            }
            foreach ($codigos as $indices) {
                if (count($indices) < 2) continue;
                foreach ($indices as $i) $filas[$i]['errores'][] = 'El código se repite en este archivo.';
            }
            $conErrores = count(array_filter($filas,fn($f)=>count($f['errores'])>0));
            $conPendientes = count(array_filter($filas,fn($f)=>!$f['errores'] && count($f['pendientes'])>0));
            return [
                'resumen'=>[
                    'hojas'=>count($hojas),
                    'filas'=>count($filas),
                    'hojas_con_errores'=>count(array_filter($hojas,fn($h)=>count($h['errores'])>0)),
                    'filas_con_errores'=>$conErrores,
                    'filas_con_pendientes'=>$conPendientes,
                    'sin_observaciones'=>count($filas)-$conErrores-$conPendientes,
                ],
                'hojas'=>$hojas,
                'filas'=>$filas,
            ];
        } finally {
            $libro->disconnectWorksheets();
        }
    }

    private function validarArchivo(string $ruta): void
    {
        $zip = new ZipArchive();
        if ($zip->open($ruta,ZipArchive::RDONLY) !== true) {
            throw new InvalidArgumentException('El archivo no es un XLSX válido o está dañado.');
        }
        try {
            $total = 0;
            if ($zip->numFiles > 2000 || $zip->locateName('xl/workbook.xml') === false) {
                throw new InvalidArgumentException('El archivo no cumple la estructura XLSX admitida.');
            }
            for ($i=0; $i<$zip->numFiles; $i++) {
                $entrada = $zip->statIndex($i);
                if ($entrada === false) throw new InvalidArgumentException('No se pudo inspeccionar el archivo.');
                $total += $entrada['size'];
                if ($total > 64*1024*1024) {
                    throw new InvalidArgumentException('El contenido descomprimido supera el límite de 64 MB.');
                }
                if (str_starts_with(strtolower($entrada['name']),'xl/externallinks/') || str_ends_with(strtolower($entrada['name']),'vbaproject.bin')) {
                    throw new InvalidArgumentException('No se admiten libros con vínculos externos o macros.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function valor(Worksheet $hoja,string $coord): string|int|float|null
    {
        if (!$hoja->cellExists($coord)) return null;
        $celda = $hoja->getCell($coord);
        if (in_array($celda->getDataType(),[DataType::TYPE_FORMULA,DataType::TYPE_ERROR],true)) {
            throw new InvalidArgumentException('Usa valores directos, no fórmulas ni errores de Excel.');
        }
        $valor = $celda->getValue();
        if ($valor instanceof RichText) $valor = $valor->getPlainText();
        if (is_string($valor)) {
            $valor = trim($valor);
            if ($valor === '') return null;
            if (mb_strlen($valor)>12000) throw new InvalidArgumentException('El contenido supera 12000 caracteres.');
            return $valor;
        }
        if ($valor === null || is_int($valor) || (is_float($valor) && is_finite($valor))) return $valor;
        throw new InvalidArgumentException('Tipo de dato no admitido.');
    }

    private function encabezados(Worksheet $hoja,int $columnas): array
    {
        $mapa = [];
        $permitidos = array_merge(self::CAMPOS,['codigo']);
        for ($col=1; $col<=$columnas; $col++) {
            $valor = $this->valor($hoja,Coordinate::stringFromColumnIndex($col).'1');
            if ($valor === null) continue;
            $campo = mb_strtolower((string)$valor);
            if (!in_array($campo,$permitidos,true)) {
                throw new InvalidArgumentException('Encabezado no reconocido: '.$campo.'.');
            }
            if (in_array($campo,$mapa,true)) throw new InvalidArgumentException('Encabezado duplicado: '.$campo.'.');
            $mapa[$col] = $campo;
        }
        $faltan = array_diff(self::CAMPOS,$mapa);
        if ($faltan) throw new InvalidArgumentException('Faltan columnas: '.implode(', ',$faltan).'.');
        return $mapa;
    }

    private function revisar(array $datos): array
    {
        $errores = [];
        $pendientes = [];
        if ($datos['nombre'] === null) $errores[] = 'Falta el nombre del producto.';
        foreach (['nombre'=>150,'descripcion'=>10000,'categoria'=>100,'marca'=>100,'unidad_medida'=>255,'ubicacion_estante'=>1000,'codigo'=>50] as $campo=>$maximo) {
            if ($datos[$campo] !== null && (!is_string($datos[$campo]) || mb_strlen($datos[$campo])>$maximo)) {
                $errores[] = $campo.': requiere texto de hasta '.$maximo.' caracteres.';
            }
        }
        foreach (['precio_compra','precio_venta'] as $campo) {
            if ($datos[$campo] !== null && CantidadComercial::centavos($datos[$campo]) === null) {
                $errores[] = $campo.': importe no negativo de hasta dos decimales.';
            }
        }
        // La precisión específica depende de la unidad vigente en el catálogo.
        foreach (['stock_actual','stock_minimo'] as $campo) {
            if ($datos[$campo] !== null && CantidadComercial::milesimas($datos[$campo],3) === null) {
                $errores[] = $campo.': cantidad no negativa de hasta tres decimales.';
            }
        }
        if ($datos['atributos'] !== null) {
            try { AtributosExcel::normalizar($datos['atributos']); }
            catch (InvalidArgumentException $e) { $errores[] = 'atributos: '.$e->getMessage(); }
        }
        foreach (['categoria','marca','unidad_medida','precio_compra','precio_venta','stock_actual','stock_minimo','ubicacion_estante'] as $campo) {
            if ($datos[$campo] === null) $pendientes[] = $campo.' pendiente';
        }
        if (is_string($datos['unidad_medida']) && UnidadMedida::codigoDesdeTexto($datos['unidad_medida']) === null) {
            $pendientes[] = 'Unidad no base: verificar '.$datos['unidad_medida'].' en el catálogo.';
        }
        return [$errores,$pendientes];
    }
}
