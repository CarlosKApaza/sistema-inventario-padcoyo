# Auditoría de backend — inventario PADCOYO 2027

Fecha: 28/12/2026. Base auditada: 1254dfa. Rama: modernizacion/padcoyo-fase-1.
Alcance: revisión estática del repositorio remoto; no se ha inspeccionado la instancia MySQL local, ejecutado migraciones ni pruebas de integración.

## Hallazgos

| ID | Prioridad | Evidencia | Consecuencia |
|---|---|---|---|
| A01 | Bloqueante | Migraciones 2026_07_01_230608 y 2026_07_06_214041 agregan unidad_medida | Instalación limpia puede fallar por columna duplicada |
| A02 | Bloqueante | 2026_07_10_210054 crea cotizacions; 2026_07_10_210103 referencia cotizaciones; modelo Cotizacion usa cotizacions | Esquema inconsistente; confirmar tabla y FK reales antes de reconciliar |
| A03 | Alta | productos: precios DECIMAL(10,2) no nulos; stock_actual entero default 0; stock_minimo entero default 5 | Excel admite datos pendientes y kg fraccionarios; no convertir desconocidos a cero |
| A04 | Alta | ProductoController store/update sin validación explícita; descripcion omitida; codigo editable; eliminación física de imagen antes de confirmar cambios | Integridad, pérdida de información y archivos; validar y preservar códigos |
| A05 | Alta | CotizacionController guarda total_neto, precio, código, nombre y cantidad del request sin validación ni recálculo de cabecera | Totales inconsistentes o manipulables; conservar snapshots históricos y recalcular en servidor |
| A06 | Alta | routes/api.php expone recursos de productos, categorías y marcas sin auth explícita; routes/web.php cotizaciones sin auth explícita | Implementar autenticación y permisos antes de uso comercial o exposición de red |
| A07 | Alta | cotizacion_detalles.cantidad es entero; carrito.js valida Number.isSafeInteger; productos.js aplica Math.floor al stock; modal e inventario usan cantidades enteras | Adaptar de extremo a extremo según unidad, no solo cambiar tipo SQL |
| A08 | Media | CategoriaController y MarcaController contienen métodos vacíos; ModuloController carga catálogos directamente | CRUD de catálogos no está implementado pese a rutas registradas |
| A09 | Media | ProductoController index devuelve todo con relaciones; POS e inventario consumen /api/productos | Mantener contrato actual durante transición, diseñar búsqueda y paginación compatible |
| A10 | Media | CotizacionController genera número por segundo; impresión inicial JS usa 2 días y backend 15 | Colisiones posibles y vencimientos distintos |
| A11 | Media | InventarioSeeder crea registros de ejemplo con códigos y nombres únicos; DatabaseSeeder lo invoca | No ejecutar seeder en BD comercial; no es un importador incremental |
| A12 | Alta | tests/Feature/ExampleTest y tests/Unit/ExampleTest son ejemplos; phpunit.xml apunta a SQLite en memoria | No hay cobertura de negocio; verificar conexión efectiva y añadir pruebas MySQL aisladas |
| A13 | Alta | No existen migraciones/modelos de familias, unidades normalizadas, atributos, depósitos, existencias por ubicación, historial de precios, clientes, ventas ni importaciones | Implementar por etapas, sin declarar funcionalidades completas |

## Contrato y decisiones de transición
- Conservar id y codigo únicos de productos; el Excel de 11 columnas no tiene código, por lo que las coincidencias iniciales ambiguas requieren confirmación y posteriores exportaciones con identificador estable.
- Mantener campos/relaciones consumidos por POS e inventario hasta migrar consumidores. No truncar cantidades fraccionarias. Propuesta: DECIMAL(15,3) para cantidades, precisión a validar por unidad; dinero en centavos o DECIMAL con redondeo explícito.
- Propuesta: familias -> categorias -> productos; unidades normalizadas con regla de fraccionamiento, atributos JSON iniciales validados, ubicaciones y stock por ubicación, historial de precios, movimientos e importaciones auditadas.
- No asignar automáticamente stock legado a un depósito sin evidencia. No modificar stock por importación ordinaria de precios. Diferenciar NULL y cero sin reinterpretar valores existentes.
- Cerámicas: cajas completas por cobertura, sin margen adicional de desperdicio. Precio por caja/m² y snapshots de venta deberán acordarse antes de implementar.
- Seguridad y regresiones: validar entradas, precios, archivos, autorización y transacciones. No cambiar las cotizaciones históricas para usar precios nuevos.

## Comprobación local pendiente (solo lectura)
Desde raíz del proyecto, MySQL iniciado en XAMPP:
```powershell
git branch --show-current
git status -sb
git fetch origin
git branch -vv
git --no-pager log --oneline -5
php artisan migrate:status
php artisan db:show
php artisan db:table productos
php artisan db:table cotizacions
php artisan db:table cotizacion_detalles
php artisan route:list --path=api -v
```
Si una tabla no existe, anotar el mensaje; inspeccionar también cotizaciones si db:show la lista. No compartir .env, contraseñas ni datos personales. Respaldar MySQL y archivos de storage antes de cualquier cambio de esquema. No ejecutar migrate:fresh, refresh, rollback, seed o pruebas con conexión comercial. La auditoría no se cierra hasta contrastar esquema y migraciones locales. No fusionar main todavía.

## Orden propuesto
1. Confirmar estado local, respaldo y entorno de pruebas.
2. Reconciliar migraciones A01/A02 de forma compatible con instalaciones existentes, probar instalación limpia en base aislada.
3. Diseñar y aprobar esquema catálogo y unidades, migraciones incrementales y validaciones, pruebas de regresión.
4. Importador incremental, editor de inventario, movimientos y cerámicas según README de continuidad.


## Contraste con respaldo SQL local (28/12/2026)
- MariaDB 10.4.32 / PHP 8.2.12; 15 tablas, 22 productos, 9 categorías, 7 marcas, 8 cotizaciones, 16 detalles. Nueve migraciones registradas, la de detalles pendiente aunque su tabla existe.
- El volcado tiene PK en detalles, pero ninguna FK de esa tabla. Comprobación offline: cero referencias huérfanas, cero discrepancias entre cantidad × precio y subtotal, cero discrepancias entre sumatoria de detalles y total de cabecera.
- 16 costos cero, 13 precios de venta cero y 13 stocks cero: no reinterpretar sin revisión. Unidades legado: Unidad, PZA, BL, BR, ML, KG, M3.
- Rutas locales confirman 16 endpoints API; solo /api/user tiene auth explícita.
- db:show falla al consultar performance_schema.session_status con conexión mysql; config/database.php ya define mariadb. Probar DB_CONNECTION=mariadb y config:clear sin modificar credenciales. db:table requiere intl en PHP CLI; php --ini, habilitar extension=intl en ini activo y verificar php -m. Alternativa: phpMyAdmin, SHOW CREATE TABLE.
- Se corrige A01 retirando unidad_medida de la creación inicial (la migración posterior la agrega; las instalaciones donde ambas figuran aplicadas no cambian).
- Se corrige A02 con creación limpia o adopción no destructiva de tabla existente, preflight de huérfanos, verificación de claves y adición de las faltantes. Mantiene cotizacions y datos históricos. down se bloquea intencionalmente para no eliminar una tabla adoptada. No se cambia manualmente el historial de migrations.
- Pruebas nuevas: MigracionesInventarioTest (SQLite en memoria independiente, instalación comercial mínima, adopción, reintento, huérfanos). Pendientes de ejecución; la prueba definitiva de DDL debe hacerse sobre copia restaurada en MariaDB.
- Mantener el SQL y storage/app/public fuera de GitHub (contienen datos privados). Antes de migrar en la BD original, restaurar el SQL en otra BD, comprobar nombre de conexión y conteos, ejecutar migración allí y comprobar las dos FK. No se ejecutó DDL en la BD real ni se validó la restauración aún.
