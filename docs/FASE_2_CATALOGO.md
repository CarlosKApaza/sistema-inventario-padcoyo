# Fase funcional 2 — Catálogo, primera iteración

Fecha: 28/12/2026. Base: d40032a. Rama: modernizacion/padcoyo-fase-1.

## Punto de partida
El usuario confirmó que las 10 migraciones anteriores aparecen Ran en su terminal, incluida la corrección de cotizacion_detalles (lote 5). Los datos actuales son ejemplos de desarrollo, no operaciones comerciales definitivas. Se mantienen por utilidad visual y de regresión. Falta comprobar las FK reales y ejecutar las pruebas automatizadas anteriores; no declarar cerrada la validación de instalación limpia.

## Implementación 2.1 — Familias
- Tabla familias (id, nombre único y timestamps).
- categorias.familia_id nullable, FK con RESTRICT ON DELETE. Las categorías existentes mantienen ID, nombre y productos, sin asignar familia automáticamente.
- Modelos Familia y Categoria con relaciones Eloquent; productos conserva categoria_id y su API anterior.
- FamiliaSeeder incorpora las 11 familias acordadas; se ejecuta explícitamente y es repetible sin duplicar nombres. No se llama DatabaseSeeder ni InventarioSeeder.
- Se conserva por ahora la restricción histórica UNIQUE(categorias.nombre). Revisar antes del importador si se necesita permitir el mismo nombre dentro de diferentes familias y migrar a unicidad por familia sin duplicar categorías legadas.
- No hay cambios de stock, precios, unidades, rutas, frontend, cotizaciones, depósitos ni main.

## Validación local
1. Verificar conexión con SELECT DATABASE() y las FK actuales de cotizacion_detalles.
2. Ejecutar php artisan test --filter=MigracionesInventarioTest (conexión SQLite en memoria).
3. Aplicar las dos migraciones nuevas: php artisan migrate.
4. Ejecutar php artisan db:seed --class=FamiliaSeeder dos veces; comprobar 11 familias y categorías anteriores intactas.
5. Ejecutar php artisan test --filter=FamiliasInventarioTest. Pruebas nuevas usan SQLite en memoria; no se han ejecutado desde el asistente. Confirmar también comportamiento en MariaDB y POS local.
6. Siguiente iteración: normalización de unidades y política de fraccionamiento, atributos, precios desconocidos, catálogo de depósitos. Después importador incremental. No convertir stock cero legado a NULL ni asignar ubicaciones sin reglas acordadas.

## Producción
Conservar tablas Laravel existentes. Antes de uso comercial: autenticación y permisos, validación de servidor, ventas y caja transaccionales, inventario por ubicación, respaldos verificados, entorno de pruebas separado, despliegue seguro y regresiones. No hay fecha de salida comprometida.


## Validación local 2.1 confirmada por el usuario
Migraciones de familias en lote 6 ejecutadas en MariaDB. FamiliaSeeder ejecutado. MigracionesInventarioTest: 3 pruebas, 10 aserciones. FamiliasInventarioTest: 3 pruebas, 9 aserciones. Ambas suites SQLite en memoria. No se comprobó todavía el conteo de familias directamente ni una instalación limpia completa en MariaDB.

## Implementación 2.2 — Unidades de medida
- Catálogo unidades_medida: codigo único, nombre, decimales. productos.unidad_medida_id nullable con FK restrict; se conserva unidad_medida como texto para compatibilidad.
- UnidadMedidaSeeder registra 11 unidades de Excel/formulario y vincula productos sin asignación por códigos conocidos. Alias legados: Unidad/PZA -> PZA, ML/M -> M (metro lineal según formulario), ROLLO/RLL -> RLL. No modificar texto legado, stocks, precios ni asignaciones existentes. Desconocidos quedan sin FK.
- Producto::saving sincroniza la FK al crear o cambiar texto mediante Eloquent (incluido controlador existente). Escrituras directas por query builder/importador futuro deberán resolver unidad explícitamente. Todavía no hay edición por FK ni catálogo en interfaz.
- Precisión propuesta: 3 decimales KG, M, M3; 0 PZA, PAR, BL, BR, RLL, CJ, JGO, GI (galón tratado como presentación completa, pendiente validar). No habilitar ventas fraccionarias hasta adaptar esquema, validación, POS y cotizaciones conjuntamente. No convertir cajas a m² en esta iteración.
- Validación local: php artisan migrate; php artisan db:seed --class=UnidadMedidaSeeder; php artisan test --filter=UnidadesInventarioTest; php artisan migrate:status. Revisar productos sin FK y el POS. No ejecutar DatabaseSeeder. Pruebas nuevas pendientes de ejecución; confirmar en MariaDB. El seeder requiere migraciones 2.2 previas.
- Siguiente: adaptar cantidades y precios pendientes de extremo a extremo. No desplegar el código nuevo con esquema anterior.

## Validación local 2.2
El usuario aplicó las 14 migraciones y UnidadMedidaSeeder. UnidadesInventarioTest: 4 pruebas, 35 aserciones; acumulado 10 pruebas y 54 aserciones (SQLite). Conteos reales aún no consultados.

## Implementación 2.3 — Cantidades fraccionarias
- DECIMAL(13,3) para stock_actual, stock_minimo y cantidad en cotizaciones; mantiene valores existentes. Rollback bloqueado para evitar truncamiento. No cambia precios ni convierte ceros a NULL todavía.
- CantidadComercial usa milésimas enteras, valida precisión por unidad y calcula centavos con redondeo por línea. POS utiliza precisión expuesta por API, mantiene clic rápido de una unidad (o saldo fraccionario menor), controles +/- de una unidad y entrada decimal manual. Sin cambios de diseño.
- Inventario valida stocks por unidad en servidor y ajusta paso del formulario; desconocidos conservan comportamiento entero. Las cotizaciones verifican producto, stock, cantidad y precio vigente; recalculan snapshots y total; no reservan ni descuentan existencias. Folio con sufijo aleatorio para evitar colisiones. Descuento en cotizaciones, vencimiento discrepante, autorización y edición local de impresión quedan pendientes. No habilita cobros.
- Pruebas nuevas: CantidadComercialTest, CantidadesInventarioTest (SQLite), tests/js/cantidades-pos.test.cjs (Node). Pendientes de ejecución y pruebas visuales/MariaDB. Ejecutar migración antes de abrir el sistema. Probar con clavos KG de ejemplo y una bolsa indivisible. No subir datos privados.


## Validación local 2.3
Usuario confirma 15 migraciones Ran en MariaDB (lote 8), CantidadComercialTest 2/2 (19 aserciones), CantidadesInventarioTest 3/3 (15), Node 2/2. Acumulado suites PHP seleccionadas: 15 pruebas y 88 aserciones; pendientes pruebas visuales. Negocio confirma mangueras por fracciones de metro (3,3/3,5 m); clavos usualmente bolsas selladas de 1 kg o cajas, también ocasional venta por peso. Mantener unidades BL/CJ y KG; conversiones entre presentaciones con existencias compartidas quedan fuera de esta iteración.

## Implementación 2.4 — Datos comerciales pendientes
- Cuatro campos DECIMAL de productos pasan a nullable y default NULL. No se transforman ceros ni otros valores previos, ni se modifica cotización histórica.
- Alta acepta omisión/vacío/NULL; cero se conserva explícitamente. Edición: omisión conserva valor previo; vacío explícito lo deja pendiente; validar cantidades restantes incluso si cambia la unidad. No se aplica esta semántica automáticamente a celdas vacías de reimportación: importador deberá preservar valores previos por defecto.
- Formulario de inventario admite campos vacíos; tabla muestra Por confirmar / Por inventariar; stock mínimo desconocido no dispara alerta de bajo stock. POS conserva bloqueo de cantidades con stock desconocido/agotado y precio desconocido/cero. CotizacionController ya verifica ambos en servidor.
- Se guarda descripcion si se envía en API; falta campo en interfaz. Se mejora edición parcial sin afectar los demás campos. Validación integral de productos, permisos y gestión de imágenes siguen pendientes.
- Pruebas nuevas DatosComercialesPendientesTest (SQLite) y datos-pendientes.test.cjs (Node) pendientes de ejecución. Aplicar php artisan migrate, php artisan test --filter=DatosComercialesPendientesTest, node --test tests/js/datos-pendientes.test.cjs. No ejecutar seeder ni modificar Excel real.
- Decisión comercial: por ahora no cotizar productos con stock desconocido ni precio cero, costo desconocido no impide cotizar con stock y precio de venta válidos. Revisar si negocio requiere cotizaciones sin disponibilidad más adelante. Rollback automático de nullable bloqueado para evitar inventar valores.


## Validación local 2.4
Usuario confirma 16 migraciones Ran (lote 9), DatosComercialesPendientesTest 4/4 (44 aserciones), datos-pendientes JS 2/2. Acumulado suites seleccionadas: 19 PHP, 132 aserciones y 4 JS. Pruebas visuales y reinstalación limpia MariaDB pendientes.

## Implementación 2.5 — Atributos dinámicos
- productos.atributos JSON nullable, cast Eloquent array. AtributosProducto normaliza texto clave=valor separado por punto y coma o un objeto de valores textuales. Conserva medidas literales, unidades y cero. Claves ASCII minúsculas, hasta 60 caracteres, con números/guiones bajos; 40 atributos máximo, 200 caracteres por valor. Rechaza claves duplicadas tras normalización, valores vacíos, objetos anidados y separadores dentro del valor. No convierte medidas comerciales.
- API: omisión conserva atributos, vacío explícito limpia; formato inválido devuelve 422 antes de procesar imágenes. El futuro importador deberá distinguir celda vacía (preservar) de borrado explícito. Sin datos precargados, sin cambios en precios/stock/cotizaciones.
- Formulario actual incorpora descripción y textarea provisional de atributos; edición recupera valores. Búsqueda POS/inventario incluye claves y valores; detalle POS muestra características con textContent, sin agregar texto a tarjetas. No implica filtros estructurados ni cálculo de cobertura cerámica.
- Pruebas AtributosProductoTest y AtributosInventarioTest pendientes de ejecutar. Migración antes de uso. Rollback bloqueado para evitar perder atributos.
- Formulario objetivo aprobado por el usuario: nombre, código automático estable (no editable), familia y categoría dependientes, marca opcional, unidad, botón + para alta rápida de familia/categoría/marca/unidad sin perder formulario, nombre/código/precisión para unidad, descripción, atributos dinámicos, precios y stock opcionales, ubicación física y estante, fotografía. Gestión separada de catálogos para edición/desactivación con permisos; no borrar referencias. Aún no implementado el formulario objetivo: no confundir con textarea provisional.
- La administración de nuevas unidades exige dejar de limitar códigos a alias hardcodeados y leer precisión real del catálogo tanto en formulario como servidor. Revisar antes de habilitar CRUD. También revisar unicidad de categorías por familia. Siguiente: depósitos/ubicaciones y luego administración e integración de catálogo.


## Validación local 2.5
Usuario confirma migración de atributos lote 10 en MariaDB, 17 migraciones Ran. AtributosProductoTest 2/2 (14 aserciones) y AtributosInventarioTest 3/3 (16 aserciones). Acumulado suites seleccionadas: 24 PHP, 162 aserciones y 4 JS. El usuario aprobó el prototipo de atributos por filas clave/valor, con alta y eliminación de filas; implementación definitiva pendiente. Convertir etiquetas amigables a claves válidas sin perder valores y detectar duplicados.

## Implementación 2.6 — Catálogo de ubicaciones físicas
- Tabla depositos: id, codigo único estable, nombre único, tipo, activo, timestamps. Representa tiendas y depósitos. Tipos iniciales tienda/deposito; no implican permisos, despacho ni cajas. Códigos técnicos propuestos: TDA-PRINCIPAL, FER-PRINCIPAL, DEP-LIBERTADORES, DEP-25-MAYO, DEP-IZQUIERDA.
- DepositoSeeder incorpora las cinco ubicaciones acordadas, de manera repetible por codigo; conserva ediciones de nombre/tipo/activo. No asigna productos, no copia stock y no interpreta ubicacion_estante como depósito.
- Modelo Deposito con filtro activos. No hay nuevas rutas ni cambios al formulario/POS en esta iteración. Administrar ubicaciones desde sistema con permisos será parte de la integración.
- Siguiente 2.7: existencias por combinación única producto_id + deposito_id, cantidades exactas y desconocidas distinguibles, referencias restrictivas, ubicación interna por depósito si procede. No agregar deposito_id directamente a productos: relación de muchos a muchos. Stock legado sigue operativo durante transición. No sumar saldo legado y saldo por ubicación, ni asumir que falta de fila equivale a cero en un inventario no conciliado. Definir conciliación explícita y cambios auditados antes de convertir existencias en fuente de verdad.
- Cerámicas: su ubicación física habitual es Depósito Barrio Libertadores según usuario; no asignar existencias automáticamente por familia.
- Validación local: php artisan migrate; php artisan db:seed --class=DepositoSeeder; php artisan test --filter=DepositosInventarioTest; php artisan migrate:status. Verificar 5 ubicaciones en MariaDB. Pruebas nuevas aún no ejecutadas. No ejecutar DatabaseSeeder. Rollback automático bloqueado para proteger el catálogo registrado.


## Validación local 2.6
Usuario confirma 18 migraciones Ran (lote 11), DepositoSeeder ejecutado y DepositosInventarioTest 4/4 (14 aserciones). Acumulado suites seleccionadas: 28 PHP, 176 aserciones, 4 JS. Conteo directo y verificación visual en MariaDB pendientes.

## Implementación 2.7 — Existencias por ubicación
- Tabla existencias, producto_id y deposito_id con FK restrict, combinación única, cantidad DECIMAL(13,3) nullable y ubicación de estante opcional por depósito. Modelo Existencia y relaciones HasMany en Producto/Deposito.
- Validación de cantidades en escrituras Eloquent del modelo: no negativas y precisión según unidad vigente, sin redondeo previo. La base impone unicidad y FK; escrituras directas SQL/bulk no pasan por el validador y no deben usarse para operar inventario.
- No hay seeder de saldos, no se asignan productos existentes, no se toca stock_actual ni ubicacion_estante legado. No se publican rutas de escritura ni lectura de existencias todavía. Falta servicio transaccional de movimientos y conciliación explícita, reglas de cambio de unidad con existencias, permisos y desactivación de depósitos con saldos. Antes de habilitar operaciones reales, bloquear cambios de unidad incompatibles y escrituras directas de stock legado. No sumar stock legado y existencias; ausencias y NULL no son cero. No calcular un total definitivo a partir de registros parciales.
- API de borrado de productos devuelve 409 si existen registros por ubicación incluso con cero o NULL; el borrado de archivo se ejecuta después del borrado de BD para evitar perder imágenes cuando una FK impide eliminar.
- Pruebas ExistenciasInventarioTest (SQLite) pendientes. Ejecutar php artisan migrate, php artisan test --filter=ExistenciasInventarioTest, php artisan migrate:status. No seeder nuevo. No ejecutar rollback automático: preservación de saldos registrados.
- Siguiente: historial de precios e integración del catálogo; movimientos, transferencias y conciliación comercial siguen en fase funcional de control de existencias. No habilitar cobro real hasta completar esa fase.


## Validación local 2.7
Usuario confirma 19 migraciones Ran (lote 12), ExistenciasInventarioTest 6/6 (25 aserciones). Acumulado suites seleccionadas: 34 PHP, 201 aserciones, 4 JS. No hay conciliación ni pruebas visuales completas.

## Implementación 2.8 — Historial de precios
- Tabla historial_precios, FK restrict producto y usuario nullable (users), tipo compra/venta, anterior/nuevo DECIMAL(10,2) nullable, unidad anterior/nueva textual, origen y fecha. No reconstruye cambios anteriores a la migración. Alta por API registra precios conocidos; edición registra solo cambios monetarios reales (80 y 80.00 equivalen; cero y NULL no). Cambios solo de unidad no se registran en este historial monetario.
- RegistroPrecios centraliza alta y actualización transaccionales, actualización con lockForUpdate, comparación en centavos, validación y auditoría atómica. API usa usuario resuelto por autenticación si existe; ignora usuario_id de petición. Sin autenticación, queda NULL. No confundir con control de permisos.
- Integrar futuro importador/editor con el servicio; escrituras directas SQL/Eloquent no se auditan automáticamente. No se agregan endpoints de consulta ni UI de historial todavía. No modificar cotizaciones históricas. Borrado de productos con historial bloqueado mediante FK y API 409; futura desactivación pendiente.
- Reemplazo de imagen: conservar archivo anterior hasta confirmar DB, limpiar nuevo si falla la actualización; todavía falta validación integral de archivos y estrategia de recuperación.
- Pruebas nuevas HistorialPreciosTest 6 casos; adaptar esquemas aislados de pruebas de API anteriores para incluir users e historial. Pendiente correr nuevas y regresiones completas. Aplicar php artisan migrate antes de abrir sistema, php artisan test --filter=HistorialPreciosTest, php artisan test, php artisan migrate:status. Sin seeder nuevo. Rollback bloqueado para proteger auditoría.
- Siguiente: integración y compatibilidad del catálogo (formularios aprobados, códigos estables, catálogos administrables, validación, UI y pruebas MariaDB); importador Excel después de cerrar esas dependencias. No declarar listo para producción.

## Validación local 2.8
Usuario confirma 20 migraciones Ran (lote 13), HistorialPreciosTest 6/6 (32 aserciones) y suite PHP completa 42/42 (235 aserciones), incluye dos pruebas Example. JS anterior 4/4. Pendiente verificación visual y regresión MariaDB limpia.

## Implementación 2.9a — Integración del formulario
- Formulario real carga familias y unidades desde MariaDB, filtra categorías por familia (las legadas sin familia permanecen accesibles), conserva unidad textual previa al editar y lee precisión de cada opción. No cambia asignaciones previas ni crea catálogos ficticios.
- UnidadMedida::resolver reconoce alias existentes y códigos nuevos del catálogo; API valida unidades nuevas y conserva textos legados sin modificación. Bloquea cambio a distinta unidad si hay existencias. No se habilita aún administración de catálogos.
- RegistroPrecios genera código permanente PROD-ULID cuando no se envía uno; formato técnico propuesto de 31 caracteres, único protegido por BD. Se admiten códigos explícitos en alta por API para compatibilidad, no se permite modificar el código existente. Formulario muestra código automático, no lo envía. No se cambia código legado.
- Formulario de atributos aprobado por el usuario ahora usa filas clave/valor con alta y eliminación, normaliza etiquetas con tildes/espacios, rechaza duplicados y valores inválidos; serializa al contrato existente. Modal responsive, sin modificar las tarjetas del POS. Validación básica de identidad, referencias e imágenes en API.
- Pendiente: alta rápida con botones + y CRUD de catálogos protegidos por permisos, unicidad de categorías por familia, selección de ubicación y conciliación, historial visible, controles de seguridad y pruebas visuales. No desplegar en producción todavía. Sin migraciones ni seeders nuevos. Pruebas IntegracionCatalogoTest (migración limpia SQLite aislada) y atributos-formulario.test.cjs pendientes. Ejecutar suite completa PHP y JS.


## Implementación 2.9b — Alta rápida y densidad visual
Usuario verifica visualmente edición de atributos y bloqueo de carrito con stock desconocido; aprueba alta rápida y diseño compacto. No hay aún reporte terminal de pruebas 2.9a. Se usa última referencia solo para densidad, miniaturas y acciones, sin sidebar de filtros.
- Formulario de 960px máximo, CSS propio inventario.css, labels en tamaño reducido, controles sin sombras, vista previa usa fallback POS. Alta rápida familia/categoría/marca/unidad en panel dentro del formulario sin perder otros campos. Categoría requerida si se elige familia. Categorías legadas solo se vinculan con confirmación explícita del impacto; unicidad global de nombres sigue vigente. No se inventan categorías ni se reasignan automáticamente.
- Ruta POST /api/catalogos/{tipo} limitada temporalmente a entorno local/testing y loopback, con throttle; todavía no es autorización por roles. Alias reservados ML, UNIDAD y ROLLO no se permiten como nuevos códigos. No hay CRUD de edición/desactivación ni acceso de escritura rápida desde LAN.
- Nuevos códigos automáticos P-000001 a partir de ID autoincremental, transacción con código provisional y sufijo si coincide con código legado. No modifica códigos existentes (incluidos ULID), restricción única de BD protege concurrencia; API explícita sigue admitida. No truncar código almacenado.
- Inventario: eliminar título/icono/descripción, toolbar compacta, imagen 32px junto al nombre/código, tabla sin HTML interpolado de datos, código largo elidido visualmente con title. Sin métricas inventadas. Filtros POS, paginación y panel de detalle inventario se abordarán después; no se implementan existencias por depósito aún. No hay migraciones nuevas. Ejecutar pruebas completas PHP/JS y comprobar navegador.

## Validación local 2.9b
Usuario confirma IntegracionCatalogoTest 8/8 (54 aserciones), suite PHP 50/50 (289 aserciones), Node 6/6. Capturas confirman alta rápida, fotografía, código corto P-000032, tabla compacta y detalle POS. El usuario aprueba la propuesta D de formulario en dos columnas, no el asistente por pasos.

## Implementación 2.9c — Formulario D
- Modal único, máximo 1040px: fotografía seleccionable desde el panel izquierdo, atributos debajo con filas dinámicas; derecha datos básicos, catálogos y alta rápida, descripción e información comercial. Etiquetas compactas, cuerpo desplazable solo si hace falta, pie fijo y adaptación a una columna en pantallas estrechas. Sin asistente por pasos ni cambios a las API de guardado.
- Vista previa con formatos y límite de 5 MB, nombre del archivo, deshacer selección conserva foto original; no equivale a eliminar la foto guardada. Reiniciar scroll y preview al abrir. Prueba estructural del formulario y prueba JS de validación de archivos pendientes de ejecutar.
- No cambia stock legado, ni incorpora aún selector real de depósitos o existencias: siguiente integración requiere conciliación y servicio transaccional; no simular asignaciones. Pendientes filtros POS/inventario, administración segura de catálogos (edición, desactivación y borrado si no tienen referencias), historial visible. No migraciones ni seeders. Ejecutar suite PHP y JS y validar visualmente escritorio/móvil.

## Implementación 2.9d — Filtros POS
Usuario verifica formulario D, fotografía, atributos y categoría de cerámicas creada. Familias sin categorías asociadas siguen vacías; no se reasignan automáticamente. Stock/estante legado sigue pendiente de conciliación. No se recibió salida de pruebas del commit D.
- Buscador alineado a izquierda, ancho preferido 440px; botón Filtros con contador. Modal independiente de 400px, pestañas Familia/Categoría/Marca, opciones reales de BD, búsqueda de opciones y selección múltiple. Aplicación inmediata, X/Escape conservan selecciones; limpiar filtros conserva búsqueda de productos. OR dentro de grupo, AND entre grupos, familia derivada de categoria.familia_id. Los chips rápidos de categoría reemplazan la selección de categorías; Todos limpia los tres grupos sin borrar texto de búsqueda. No modifica carrito ni stock. Legados sin familia visibles cuando no se filtra por familia. No se agregan migraciones ni seeders. Pruebas PHP/JS nuevas pendientes de ejecución local. Pendientes filtros inventario, gestión catálogos y ubicaciones reales.


## Implementación 2.9e — Ubicaciones en el alta de productos
Usuario aprueba visualmente modal de filtros POS; no se recibió salida de pruebas de D/filtros.
- Formulario D: selector real de depósitos activos, filas iniciales opcionales, cantidad y estante por ubicación. Los productos nuevos no usan stock/estante legado desde formulario. Confirmación explícita de conteo completo (incluye todas las ubicaciones con producto); solo entonces se suma en milésimas y se refleja en stock_actual para compatibilidad POS. Conteo parcial conserva stock NULL. No asignar automáticamente existencias anteriores. Validación de depósito, duplicados, precisión, límites, total y exclusión mutua con stock legado.
- Alta en transacción conjunta con historial de precios y existencias; imágenes se limpian si falla. Nuevas escrituras por depósito limitadas a local/testing loopback hasta permisos. API permite altas anteriores sin ubicaciones para compatibilidad.
- Edición existente: registros por depósito visibles en solo lectura; API bloquea modificación de stock/estante legado si existen filas. Productos legados mantienen campos anteriores hasta conciliación explícita. POS detalle e inventario muestran ubicaciones registradas. No registrar movimientos ni transferencias todavía, ni habilitar cobro. No sustituye futura auditoría de saldos.
- Sin migración ni seeder nuevos. Tres pruebas PHP de integración añadidas; fixtures de pruebas antiguas incorporan tablas de depósitos/existencias. Pendiente suite completa y prueba visual. Filtros inventario y administración de catálogos siguen pendientes.


## Implementación 2.9f — Filtros de inventario
Usuario muestra selector con cinco establecimientos; validación de guardado real y suites desde los commits D/POS/ubicaciones aún sin salida de terminal.
- Modal de filtros reutiliza estilos POS, grupos familia, categoría, marca, ubicación y stock; selección múltiple, búsqueda de opciones, X conserva elecciones, limpieza conserva búsqueda principal. Combina OR dentro del grupo y AND entre grupos. Contador de filtros y número de resultados reales.
- Ubicación por FK de existencias (incluye cantidad cero o NULL; depósitos inactivos consultables); opción sin depósito registrado identifica también legados textuales. No deducir FK a partir de texto. Stock filtro global, no saldo del depósito seleccionado; distingue desconocido, agotado, bajo (positivo <= mínimo registrado) y disponible (positivo sin umbral o superior al umbral). La búsqueda general también encuentra texto de estante legado, depósitos, atributos.
- Catálogos creados en alta rápida aparecen en filtros durante la misma visita, y se recarga catálogo de productos al vincular categorías. Sin modificación de base de datos, carrito, POS ni main. No agrega paginación ni importación. Una prueba PHP y tres JS pendientes de ejecución local.

## Implementación 2.9g — Inventario con filtros laterales y paginación
Usuario rectifica diseño: POS conserva modal de filtros; inventario usa panel izquierdo compacto sin encabezados redundantes, tabla central más pequeña, buscador con fondo/borde permanente y paginación. Panel plegable; en móviles se coloca encima de la tabla y comienza cerrado. Filtros mantienen selección múltiple en listas plegables por grupo y búsqueda de opciones. Estado de stock global; ubicación por FK, no texto legado. Miniaturas 26px, columnas existentes conservadas con texto elidido y title; scroll horizontal si el ancho no alcanza. Paginación cliente 10 por defecto, 25/50 opcionales, navegación primera/anterior/siguiente/última y páginas numeradas; filtra todo el catálogo antes de paginar, reinicia al cambiar filtros/búsqueda y ajusta límites al borrar. API aún devuelve catálogo completo: paginación de servidor pendiente para grandes volúmenes. No cambios a POS, formulario D, datos ni esquema. Pruebas PHP estructural y JS de paginación pendientes de ejecución local.
Excel: usuario confirma catálogo real por hojas y columna categoría. En fase 3 previsualizar creación/reutilización de familias/categorías/marcas según Excel, resolver conflictos, validar unidades y ubicaciones. Antes de importar, resolver unicidad por familia y revisar alias/errores (p. ej. RB frente a BR); no asignar automáticamente categorías antiguas ni crear categorías inventadas. No se importa ningún archivo en esta iteración.

## Implementación 2.9h — Resumen superior y confirmación de conteo
Usuario muestra filtros laterales, buscador y paginación funcionando visualmente con 25 productos de prueba. Se incorpora franja compacta sin título redundante, cinco indicadores: cantidad de productos, ubicaciones activas (BD), stock bajo, sin stock y por inventariar. Contadores de catálogo global, no página ni filtros, calculados desde la lista existente; valores no cargados se muestran como raya. No se inventan indicadores de movimientos. Se acorta confirmación a Inventario completo, deshabilitada si no hay unidad, ubicación válida y cantidad conocida en todas las filas; cero es válido, duplicados y cantidades incompatibles bloquean, modificar filas/cantidades/unidad desmarca confirmación. Guardado parcial sigue disponible. No modifica esquema ni POS, ni permite editar saldos existentes. Dos pruebas JS nuevas y comprobaciones estructurales PHP, pendientes de ejecución local.

## Ajuste visual 2.9h — Altura del panel lateral
Usuario aprueba visualmente resumen de inventario (25 productos de prueba, 5 ubicaciones activas, 1 stock bajo, 13 sin stock, 3 por inventariar). Observa espacio debajo del panel cerrado y expansión vertical al abrir un grupo. En escritorio/tablet desde 768px, la altura del panel lateral sigue la fila de la tabla y su paginación mediante stretch y contención de tamaño; opciones tienen desplazamiento interno y Limpiar filtros permanece abajo. Altura mínima moderada de columna principal (hasta 500px o 62dvh) conserva espacio de trabajo con pocos resultados; no se inventan filas. En móvil se conserva panel natural plegable encima de tabla. Cambio exclusivo CSS y documentación; pendiente comprobación visual local y suite acumulada. Próximo bloque: administración segura de catálogos, resolver unicidad de categoría por familia, detalle e historial de precios y validación final antes de importador Excel.

## Iteración 2.10a — Paginación predeterminada y unicidad de categorías
Usuario solicita 25 por página por defecto; se mantiene selección manual 10/25/50, valor de respaldo 25. Se sustituye unicidad global de nombre por índice único de nombre y clave de familia generada COALESCE(familia_id,0), incluyendo legados NULL. Primero crea nueva restricción y después elimina anterior; conserva IDs, FK y productos. Alta rápida reutiliza por familia; si no existe y hay legado del mismo nombre pide confirmación para vincular. Permite mismo nombre en otra familia. Rollback rechaza nombres globalmente duplicados. Pendiente aplicar migración real MariaDB y suite SQLite; no se reasignan datos.

## Iteración 2.10b — Administrador de catálogos
Configuración habilitada: familias, categorías, marcas, unidades y ubicaciones, búsqueda, alta, edición, estado y borrado con referencias comprobadas. Unidad base no se borra/desactiva por compatibilidad; códigos y precisión de unidades, códigos y tipo de ubicación permanentes. Familias con categorías activas no se desactivan; depósito con cantidades no cero o pendientes no se desactiva. Categoría con productos exige confirmación de reclasificación. Nuevas asignaciones de catálogos inactivos bloqueadas en alta rápida y API de productos; opciones históricas conservadas en edición y filtros. Acceso temporal local hasta roles; no se eliminan registros del usuario. Nuevos estados default true, migración requerida; pruebas pendientes. Los catálogos no sustituyen conciliación ni movimientos.

## Corrección 2.10d — Ruta de historial
Validación local del usuario: migraciones 210010 y 210011 aplicadas en MariaDB; suite PHP 59 aprobadas, 1 fallida (380 aserciones), HTTP 404 en consulta de historial. Inspección de 1c7a350 confirma que el controlador existía pero faltaba registrar GET /api/productos/{id}/historial-precios. Se añade ruta nombrada y prueba de registro, manteniendo restricción de acceso del controlador y prueba funcional original. No requiere migraciones ni altera datos. Pendiente repetir pruebas PHP y JS y validación visual.

## Corrección 2.10e — Vista del panel de detalle
Usuario ejecutó IntegracionCatalogoTest tras registrar ruta: 18 aprobadas, 1 fallida, 157 aserciones. Consulta de historial de compra/venta ya supera sus aserciones; falla presencia del panel en HTML de inventario. Se verifica en 17f759e que el JS/CSS y endpoint existen, pero no la estructura Blade. Se crea parcial de detalle e incluye junto a los modales existentes, sin alterar el formulario ni datos. Se comprueban estáticamente los identificadores requeridos por JS y se amplía la prueba funcional original para verificar todos esos IDs (no se elimina ninguna comprobación). Pendiente ejecutar suite PHP/JS y abrir detalle en navegador local.

## Iteración 2.10f — Inicio de configuración y establecimientos
Usuario aprueba administrador visible y solicita ajustes generales, no limitar Configuración al catálogo. Inicio con ocho secciones; Catálogos (cuatro pestañas) y Establecimientos funcionales; otras seis informativas y explícitamente pendientes, sin botones ficticios. Volver al inicio, alta con etiqueta según catálogo, columna Información solo cuando aplica, referencias singular/plural y campos bloqueados diferenciados. Tipo de ubicación editable cuando no tiene ninguna existencia registrada, inclusive saldo cero impide reclasificar; validación backend y frontend; código permanente. Todavía no existen tablas de movimientos/ventas por depósito; al implementarlas ampliar esta protección a sus referencias. No altera datos, no requiere migraciones. Dos pruebas PHP añadidas, pendientes de ejecución local junto con suite completa y detalle/historial. No se cambia main.

## Cierre de sesión — 29/12/2026 y prioridad de importación

### Evidencia de usuario
- Capturas del inventario: 25 productos por página, filtros laterales, indicadores y panel de detalle funcionando visualmente. El historial muestra alta y edición de precio de un producto de prueba (1000 a 95 Bs); no hay historial fabricado en productos antiguos. Usuario confirma que puede generar, imprimir y guardar cotizaciones. No hay confirmación aportada de la última suite PHP/JS completa tras e3b0d6d ni de instalación limpia MariaDB; no declarar validación integral concluida.
- Registros actuales de catálogo y cotizaciones son borradores de desarrollo según usuario, no datos comerciales reales. No eliminar ni sobrescribir automáticamente. Código publicado en rama modernizacion/padcoyo-fase-1; main no se modifica.

### Pendientes visuales y comerciales (no bloquean el importador)
- Detalle de inventario: panel lateral más compacto, con márgenes y altura limitada en escritorio; foto, nombre, SKU, precio, stock y ubicaciones prioritarios. Evitar repetir familia/categoría/marca/unidad ya visibles en tabla cuando no aporten información; conservarlos accesibles si se ocultan columnas o en móvil. Separar historial de precios en pestaña o sección con scroll propio y paginación (ya existe API paginada); no añadir historial indefinidamente al cuerpo del detalle. Mantener acciones visibles.
- POS: quitar contador entre paréntesis del título Carrito de Venta; evaluar contador discreto solo con productos y botón Vaciar compacto. Cliente, venta efectiva, QR real y cobro siguen pendientes; no presentarlos como operativos. Descuento actual es preliminar; comprobar soporte backend antes de habilitarlo para cobro/cotización. Usuario valida cotización existente.
- Inventario: distinguir panel de filtros y botón del fondo blanco con tonos suaves de la paleta vigente; no rediseñar módulos completos antes de importar.
- Seguridad: autenticación, roles y permisos antes de acceso comercial en LAN/Internet; evaluar sesión web Laravel con cookies/CSRF para Blade y API autenticada según necesidad, no adoptar JWT automáticamente. Datos reales solo en entorno local controlado hasta resolver accesos.

### Próximo objetivo: catálogo real de consulta
Priorizar fase 3 antes de retoques visuales. Recuperar la versión más reciente del Excel del usuario y revisar hojas (familias), categorías, marcas, unidades, precios, ubicación, atributos, duplicados y valores vacíos. Preparar base independiente para piloto con migraciones y seeders de catálogos necesarios, conservando intacta la base de borradores (respaldar también imágenes si corresponde); no ejecutar migrate:fresh contra la base actual. Crear importador con vista previa y validación por hoja/fila, creación de catálogos confirmada, códigos permanentes, coincidencias inequívocas, transacción, informe de errores y protección contra reimportaciones/duplicados. No convertir vacíos a cero, no inferir cantidades ni asignar existencias a depósitos sin evidencia. Permitir consulta de precios y ubicación aunque el stock sea desconocido, sin habilitar ventas con datos pendientes. Validar con muestra y luego archivo completo, reconciliar conteos y comprobar inventario/POS. La primera versión de uso será consulta local y alta progresiva de productos, no un sistema de cobro definitivo. No importar ventas históricas no proporcionadas ni confundir precio_venta con una venta registrada.
