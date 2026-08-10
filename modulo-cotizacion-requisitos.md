# 💡 Sugestiones e Historias de Usuario para el Historial de Cotizaciones

## 1. Opción de Eliminar Cotizaciones (Con confirmación)
* **Historia de usuario**: Como administrador o vendedor, quiero poder eliminar una cotización errónea o vencida del historial mediante un botón de basurero, asegurando que el sistema me pida una confirmación previa para evitar borrados accidentales.

## 2. Buscador en vivo y Filtro por Nombre de Cliente
* **Historia de usuario**: Como usuario, quiero escribir el nombre del cliente (ej. "James" o "Carlos") en un buscador rápido dentro del historial para encontrar sus cotizaciones anteriores en menos de un segundo sin tener que revisar toda la tabla.

## 3. Filtro Avanzado por Rangos de Fechas
* **Historia de usuario**: Como administrador, quiero filtrar las cotizaciones por un rango de fechas (ej. "Desde el 1 de julio hasta el 10 de julio") para saber qué presupuestos se entregaron en un periodo determinado.

## 4. Filtros de Ordenamiento (Precio y Fecha)
* **Historia de usuario**: Como usuario, quiero ordenar las cotizaciones de manera ascendente o descendente según el **Total Neto** (del más caro al más barato y viceversa) o por **Fecha de emisión**, para priorizar el seguimiento a los clientes que hacen compras grandes.

## 5. Selector de Vistas (Tipo Explorador de Windows)
* **Historia de usuario**: Como usuario, quiero alternar la visualización del historial entre una "Vista de Tabla detallada" y una "Vista de Tarjetas / Cuadrícula" (similar al menú de carpetas de Windows) según mi comodidad visual.

## 6. Sincronización de Edición con la Base de Datos
* **Historia de usuario**: Como administrador, entiendo que la pantalla del PDF interactivo es un borrador rápido para descuentos de última hora, pero si decido modificar una cotización formalmente, el sistema debe permitir actualizar los registros principales en la base de datos MySQL (cambiando montos o re-asociando productos).

## 7. Conversión Rápida a Venta (¡La función estrella!)
* **Historia de usuario**: Como cajero, quiero tener un botón en el historial que diga **"Convertir a Venta"** en una cotización aceptada, para que el sistema cargue esos productos automáticamente al carrito, descuente el stock de la ferretería y genere la salida oficial sin tener que buscar producto por producto otra vez.