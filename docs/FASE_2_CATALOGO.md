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
