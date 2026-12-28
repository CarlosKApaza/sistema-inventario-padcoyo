# PADCOYO — Continuidad del desarrollo

**Fecha de planificación:** 28/12/2026  
**Rama de trabajo observada:** `modernizacion/padcoyo-fase-1`  
**Estado:** propuesta acordada; implementación y pruebas pendientes. No confundir esta planificación con funcionalidades terminadas.

## 1. Objetivo de la próxima sesión

Auditar el backend actual de Laravel y preparar una evolución compatible con el catálogo real de productos. La prioridad es importar el inventario de Excel de forma segura, sin romper el carrito, las cotizaciones ni los datos existentes.

Antes de cambiar código, ejecutar desde la raíz del proyecto:

```bash
git status
git branch --show-current
git log -5 --oneline
php artisan migrate:status
```

Revisar los cambios locales y comparar con la rama remota. Confirmar el motor y esquema de base de datos reales, respaldar la base de datos y ensayar migraciones en una copia de prueba. No ejecutar `migrate:fresh`, `migrate:refresh` ni eliminar registros de producción.

## 2. Auditoría técnica pendiente

En la rama remota revisada se encontró Laravel 12, los modelos Producto, Categoria, Marca, Cotizacion y CotizacionDetalle, y sus controladores/rutas. Verificar nuevamente contra la versión local antes de implementar.

- Revisar `app/Models/Producto.php`, `Categoria.php`, `Marca.php`, `CotizacionDetalle.php` y los controladores correspondientes.
- Revisar migraciones: dos migraciones de la rama consultada parecen definir `unidad_medida`. Resolver la instalación limpia sin alterar indebidamente el historial aplicado.
- Revisar los precios obligatorios y el stock entero: distinguir datos desconocidos de cero, admitir cantidades fraccionarias donde corresponda y evitar ventas con precio desconocido.
- Revisar validaciones de cantidades en JS del carrito y en servidor; conservar cantidades enteras para unidades indivisibles (cajas, piezas, barras completas, etc.).
- Revisar persistencia de descripción, atributos, categorías, ubicaciones y compatibilidad de cotizaciones históricas.
- Confirmar si existe un importador en los cambios locales y evaluar una biblioteca XLSX compatible con Laravel/PHP y sus extensiones.

## 3. Contrato del Excel actual

Cada hoja representa una familia de productos. Las categorías son comerciales y amplias; evitar divisiones innecesarias. Mantener las once columnas, en este orden:

| Columna | Campo |
|---|---|
| A | nombre |
| B | descripcion |
| C | categoria |
| D | marca |
| E | unidad_medida |
| F | precio_compra |
| G | precio_venta |
| H | stock_actual |
| I | stock_minimo |
| J | ubicacion_estante |
| K | atributos |

Familias acordadas: Materiales de construcción, Ferretería, Pinturas, Seguridad y protección, Limpieza, Plomería, Embalaje y almacenamiento, Alimentos, Cerámicas, Hogar y cocina, Sanitarios y baños.

Ubicaciones reales:

- Tienda Principal
- Ferretería Principal
- Depósito Barrio Libertadores
- Depósito Barrio 25 de Mayo
- Depósito de la Izquierda

Los atributos son opcionales y siguen el formato `clave=valor; clave=valor`. No repetir características del nombre salvo que sirvan como filtro independiente. Ejemplo: `numero=6; diametro=6 mm; medida_comercial=1/4"` (denominación comercial, no equivalencia exacta).

Unidades de venta acordadas incluyen PZA, PAR, BL, BR (barra), KG, M, RLL, CJ y JGO. Validar unidades reales antes de importar.

## 4. Evolución del modelo de datos

Diseñar primero, confirmar el esquema actual y aplicar migraciones incrementales. Propuesta inicial:

- Familias y categorías relacionadas; mantener identificadores existentes y resolver categorías antiguas mediante mapeo explícito.
- Productos con código único estable, marca, unidad, atributos JSON inicialmente y precios que admitan datos pendientes según reglas de negocio.
- Ubicaciones/depósitos, existencias por producto y ubicación, movimientos de inventario e historial de precios.
- Mantener el stock legado durante la transición hasta verificar su conciliación; no duplicar fuentes de verdad de manera permanente.
- Conservar identificadores y datos históricos de cotizaciones y ventas; no recalcular operaciones antiguas con precios nuevos.

## 5. Importación incremental de XLSX

Flujo: subir archivo → leer todas las hojas → validar/normalizar → identificar coincidencias → vista previa → confirmar → registrar resultado.

Reglas:

- Ignorar filas vacías, incluso cuando el formato de tabla las extienda a miles de filas. Leer registros aunque estén ocultos por filtros.
- Validar encabezados, precios, cantidades, unidades, atributos, familia, categoría, marca y ubicación. Reportar errores con hoja y fila.
- Generar un código permanente al crear el producto. El Excel original no tiene código: sugerir coincidencias por nombre, familia, marca y variante, pero resolver casos ambiguos manualmente. Nunca identificar por número de fila.
- Para reimportaciones confiables, exportar una versión con identificador estable o definir un mecanismo explícito de vinculación; no fusionar automáticamente coincidencias dudosas ni productos renombrados.
- Mostrar nuevos, actualizados, sin cambios, conflictos y errores antes de guardar. Registrar quién importó, cuándo y qué cambió.
- No sobrescribir stock por reimportar un Excel antiguo; las cantidades iniciales o ajustes requieren una operación autorizada por ubicación. No borrar productos ausentes, imágenes, historial ni valores existentes por celdas vacías.
- Controlar conflictos con ediciones realizadas después de la exportación y aplicar cambios con transacciones y restricciones únicas.

Pruebas mínimas: importar dos veces sin duplicar; cambiar un precio; agregar una fila; detectar coincidencias ambiguas; conservar stock tras una venta; rechazar valores inválidos; comprobar recuperación frente a errores.

## 6. Editor de inventario dentro del sistema

Dentro de Inventario, diseñar una vista similar a Excel con familias, filtros, edición de celdas, alta de productos, pegado masivo, listas desplegables y guardado validado. Incluir importación/exportación e historial de cambios con permisos. El sistema será la fuente de verdad una vez operativo; Excel quedará como herramienta auxiliar.

Los ajustes de stock se realizarán mediante operaciones auditadas, no editando silenciosamente una celda de existencias.

## 7. Comercial: Venta de cerámicas

Crear un asistente especializado que reutilice el carrito, cotizaciones y cobros existentes. No crear un segundo sistema de ventas independiente.

- Seleccionar el producto/diseño y obtener su cobertura real por caja y precio de venta.
- Permitir introducir m² solicitados directamente o calcularlos con largo × ancho.
- Vender por cajas completas: `cajas = techo(m2_solicitados / cobertura_caja)`.
- `m2_entregados = cajas × cobertura_caja`.
- `total = m2_entregados × precio_por_m2`.
- **No agregar margen por cortes o desperdicio.** El único excedente es el producido por el redondeo a cajas completas.
- Controlar stock en cajas y convertir el precio comercial sin ambigüedad. Propuesta: en el Excel actual, unidad CJ y precio_venta por caja; en el asistente, mostrar precio por m² y por caja. Acordar fuente de precio y regla de redondeo monetario antes de implementar; evitar conversiones inconsistentes.
- Guardar cobertura, unidades y precios de la operación como datos históricos. Validar cálculos y stock en el servidor; considerar lote, tono y calibre si aplica.

Ejemplo ilustrativo: cliente solicita 18 m²; cobertura 1,44 m²/caja; precio 75 Bs/m². Resultado: 13 cajas, 18,72 m², 108 Bs/caja y 1.404 Bs en total. Sin margen adicional.

## 8. Orden de trabajo

- [ ] Auditar rama local, cambios pendientes, migraciones y base de datos; realizar respaldo.
- [ ] Definir esquema objetivo y estrategia de migración compatible; pruebas de regresión.
- [ ] Implementar base de catálogo, ubicaciones y reglas de identificación de productos.
- [ ] Implementar importador con vista previa y actualizaciones incrementales; probar con una copia del Excel real.
- [ ] Implementar editor de inventario e importación/exportación.
- [ ] Completar movimientos, ajustes y transferencias por ubicación antes de operar stock real.
- [ ] Implementar asistente de venta de cerámicas sin margen de desperdicio.
- [ ] Probar carrito, cotizaciones, ventas, inventario y diseño adaptable en PC, celular y tablet.

**Criterio:** trabajar en una rama de modernización, commits pequeños, sin fusionar a `main` hasta validar. No subir `.env`, archivos privados de inventario, bases de datos locales ni credenciales al repositorio.
