# Fase 3 — Importación de inventario PADCOYO

## 3.1 Preparación validada — 29/12/2026

Evidencia de terminal proporcionada por el usuario:
- PHP 8.2.12, PhpSpreadsheet 5.14.0 instalado; composer check-platform-reqs satisfactorio.
- Actualización controlada: Laravel 12.78.0, Symfony HTTP Foundation 7.4.27; composer audit pasa de 121 avisos a ninguno en ese momento. Dependencias verificadas en commit 8105173.
- PHP: 63 pruebas aprobadas, 434 aserciones. JS: 17 pruebas aprobadas, ningún fallo. Con ello se completa la validación automatizada pendiente de fase 2.
- Nueva base MariaDB independiente padcoyo_2027: conexión comprobada, migrate desde cero ejecutado con éxito, 22 migraciones Ran en lote 1. FamiliaSeeder, UnidadMedidaSeeder y DepositoSeeder ejecutados sin errores. Pendiente confirmar conteos reales de registros y revisión en navegador.
- Variable temporal DB_DATABASE retirada; archivo .env no modificado. Conservar bases sistema_ferreteria_padcoyo y padcoyo_pruebas; no borrar ni ejecutar migrate:fresh sobre ellas.
- No se ha importado ningún producto real todavía. No exponer aplicación sin autenticación a LAN/Internet.

## 3.2–3.6 Próximos pasos

Contrato acordado en docs/README_28-12-2026-CONTINUIDAD_PADCOYO.md: XLSX con hojas por familia y 11 columnas nombre, descripcion, categoria, marca, unidad_medida, precio_compra, precio_venta, stock_actual, stock_minimo, ubicacion_estante, atributos. La versión actual del archivo todavía debe recibirse y comprobarse.

1. Lectura y diagnóstico sin escrituras, incluyendo filas ocultas por filtros e ignorando filas realmente vacías. No evaluar fórmulas externas ni subir archivos privados al repositorio.
2. Validar y normalizar por hoja/fila. No sustituir datos pendientes por cero ni inventar correspondencias de ubicaciones/unidades.
3. Vista previa de altas, coincidencias, conflictos, errores y catálogos a crear. No fusionar productos ambiguos; el código permanente no se deriva de la fila.
4. Confirmación e importación transaccional con historial de precios y protección contra duplicados. No eliminar registros ausentes ni sobrescribir stock existente por reimportación.
5. Verificar conteos, precios y ubicaciones en Inventario y POS; permitir consulta aunque stock esté pendiente, sin habilitar cobro definitivo. Mantener el archivo original y respaldos fuera del repositorio.

Los retoques visuales pendientes permanecen en docs/FASE_2_CATALOGO.md y no bloquean el importador.

## 3.2 Lector de Excel — primer incremento
- Usuario entregó un XLSX con 11 hojas y 75 filas de producto; conserva plantilla original con 11 encabezados. Se acuerda codigo opcional en columna L (o por encabezado), vacío para altas nuevas. El sistema no modifica el archivo del usuario al analizar; tras importar se exportará con códigos permanentes.
- Inventario mantiene Importar, Exportar y futuro Modo edición en el mismo módulo; no crear entradas nuevas de navegación para estas acciones.
- POST /api/inventario/excel/leer solo local/testing y loopback, XLSX máx. 5 MB, 5000 filas con datos, límites de dimensiones/ZIP, sin macros/vínculos externos ni cálculo de fórmulas. Lectura sin escritura en BD. Encabezados obligatorios por nombre, codigo opcional, filas ocultas incluidas, filas vacías omitidas, ceros preservados. Diagnóstico por hoja/fila con importes, cantidades, atributos, campos pendientes y códigos repetidos dentro del libro. La validación de catálogos, identidad en BD, reimportación y confirmación de escritura corresponden a siguientes incrementos.
- Importar abre modal de diagnóstico con filtros de hoja/observaciones y 25 filas por página. Exportar sigue pendiente; aún no existe botón de confirmar importación. Pruebas PHP nuevas pendientes de ejecución local. No se incluye ningún Excel comercial en Git.

## 3.3a — Normalización de atributos Excel
Usuario confirma lector real 11 hojas/75 productos y 3 pruebas (15 aserciones) aprobadas. Corrige claves con ñ y tildes mediante normalizador exclusivo de Excel (tamaño → tamano), conserva valores y detecta colisiones. No cambia parser estricto del CRUD. Resumen de hojas plegable, etiquetas legibles, singular/plural y ubicación múltiple hasta 1000 caracteres en lector. Una prueba adicional pendiente de ejecución. Sin escrituras en BD. Comparación con inventario en siguiente incremento.

## 3.3b — Comparación con inventario
POST /api/inventario/excel/validar relee el XLSX y compara con la base activa (nombre visible). Propone catálogos nuevos, reconoce ubicaciones múltiples, valida unidades y precisión, detecta códigos desconocidos y coincidencias por nombre/marca compatibles. Coincidencia sin código requiere revisión. Código existente propone actualización, no escritura. Importar muestra el botón Validar con inventario y catálogos propuestos. Pendientes: soporte persistente para unidad/categoría ausente conservando familia, conciliación de saldos, confirmación transaccional y exportación. No confundir propuestas con importaciones realizadas.

## 3.4a — Retroalimentación visual de validación
Capturas del usuario confirman lectura de 75 filas sin errores y validación contra padcoyo_2027: 74 altas propuestas, 0 actualizaciones, 1 por revisar, 0 hojas con errores. Se mejora confirmación persistente, aviso temporal, estado de carga, botón Revalidar, filtros combinados por hoja/revisión/acción y apertura de filas a revisar. Contraste de tablas y panel de filtros según paleta existente. Sin cambios de reglas ni escrituras. Falta confirmar pruebas PHP completas y JS nuevas, resolver fila observada y habilitar persistencia segura.

## 3.5 — Confirmación transaccional del catálogo
Usuario confirma 75 altas propuestas y 0 por revisar en padcoyo_2027 tras corregir RB por BR. Se incorpora migración de clasificación pendiente (familia independiente solo si falta categoría; unidad y unidad de historial nullable). Importación local restringida a padcoyo_2027, relectura y firma del archivo/plan/estado de BD, bloqueo de importaciones simultáneas y transacción integral. Altas con SKU permanente y origen de historial importacion_excel; ubicaciones con cantidades NULL, nunca cero inventado. Códigos existentes permiten actualizar datos no vacíos, conservan fotografías, saldos y ubicaciones. Atributos se combinan; stock_actual informado bloquea importación hasta conciliación. No se modifica el archivo original. Exportación sigue pendiente. Verificar migración, pruebas y navegador antes de guardar datos reales.

## 3.6 — Exportación y reimportación
Primera importación real confirmada por el usuario el 01/01/2027: 75 productos, cinco ubicaciones activas y todos los saldos pendientes. Pruebas previas: 75 PHP (520 aserciones), 20 JS; migración 23 aplicada tras recuperar conexión MariaDB. Exportación XLSX del catálogo activo con las familias, encabezados originales y códigos permanentes; el stock_actual queda deliberadamente vacío para evitar cambios de cantidades por Excel. Si hay productos sin familia activa o ubicación legada, se bloquea la exportación en vez de omitirlos silenciosamente. Coincidencias únicas e íntegras sin código se omiten, nunca se actualizan por nombre; diferencias requieren código. Confirmación interna sustituye confirm nativo. Probar reimportación de archivo original y exportado antes de actualizar precios reales.

## Continuidad solicitada el 01/01/2027
Cotizaciones: modo explícito informativo sin reservar stock, vigencia coherente entre BD y documento (2 días por defecto, configurable 1–30), historial con filtros y documento persistido de solo lectura en pestaña nueva. No habilita cobros, no admite descuentos todavía y no edita documentos emitidos. Próximo: editor masivo de precios, editor de catálogo, conteo por establecimiento, movimientos automáticos de existencias, entregas vinculadas a ventas (ubicación, dirección, contacto, despacho y recepción), transferencias solo para traslados internos reales. Las entregas a clientes no son transferencias de depósito.
