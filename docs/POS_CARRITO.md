# POS — rediseño interno del carrito

Fecha: 26/12/2026. Rama: modernizacion/padcoyo-fase-1. Base: a09d107.

## Alcance
- Filas compactas: miniatura real o placeholder del catálogo, nombre, código, precio unitario, cantidad editable, subtotal a la derecha y botón X.
- CSS separado en pos.css; medidas --carrito-* en bloque inicial. Diseño adaptable, controles accesibles y lista desplazable existente.
- Actualización de filas por ID, sin recrear controles o imágenes al sumar/restar. Textos asignados con textContent.
- Contador de productos distintos. Vaciar y Cotizar deshabilitados si el carrito está vacío; vaciado sin confirmación se conserva.
- Reutiliza datos y fotos del catálogo; no añade endpoints. Conserva estructura de datos, validación de cantidades enteras, stock, precio y total; restar desde uno elimina la fila.
- No modifica cobros, backend, catálogo, cotizaciones ni base de datos. Los botones de cobro siguen deshabilitados.

## Verificación local pendiente
1. Agregar 8 unidades de Bs. 110 y 3 de Bs. 72: Bs. 1.096,00.
2. Sumar, restar, editar cantidad y rechazar cantidades superiores al stock o no enteras; comprobar subtotal y total.
3. Foto existente/ausente/rota; nombres largos, códigos y precios.
4. Eliminar una fila, vaciar sin diálogo, comprobar botones deshabilitados y total cero.
5. Desplazamiento con muchos productos; menú expandido/contraído y anchos 360, 1024 y 1440.
6. Abrir cotización y verificar que conserva los mismos productos, cantidades y precios (usar BD de prueba para guardado).
7. Revisar consola y navegación entre módulos.
