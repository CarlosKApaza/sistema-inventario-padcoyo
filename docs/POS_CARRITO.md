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

## Iteración visual aprobada como referencia — 26/12/2026

- Encabezados de navegación y carrito comparten el degradado existente del menú (#202630 / #19212C). Sin banner de Punto de Venta. No se simula depósito ni usuario autenticado.
- Carrito compacto con contador inline, cliente de mostrador visible (selector y alta deshabilitados hasta implementar clientes), descuento opcional plegable en % o Bs, subtotal y descuento solo con importe positivo, total destacado y botón Cobrar Venta.
- Efectivo, Transferencia manual (auxiliar) y QR son selecciones del borrador; Cotizar es una acción independiente, no un pago. No se ofrecen tarjetas. Cobrar permanece deshabilitado.
- Descuento calculado en centavos en frontend; se limita a 0–100% o al subtotal y se restablece al vaciar. Cambiar modalidad reinicia el importe. No persiste ni autoriza descuento comercial. Cotizar mantiene el flujo existente sin descuento; si hay descuento positivo se bloquea explícitamente hasta quitarlo para evitar divergencia de totales. No hay migraciones ni endpoints nuevos.
- Pendiente: clientes reales, permisos, descuentos persistentes (incluida cotización), pagos y ventas transaccionales, depósitos y verificación visual local.

## Ajuste de venta rápida

- Clic sobre foto, nombre, código, precio o superficie de la tarjeta: agrega exactamente una unidad al borrador, sin usar ni reiniciar el selector de cantidades (salvo ajuste al stock disponible).
- Botones −/+ e input solo preparan la cantidad; el botón coral de carrito agrega esa cantidad. Se conserva el detalle del producto mediante un botón de información independiente.
- Un listener delegado por catálogo, sin nuevas API ni peticiones por clic. Se reutiliza agregarAlCarrito y sus validaciones de precio y stock acumulado. Clics repetidos agregan unidades a la misma fila.
- Botón Vaciar en coral con texto grafito, sin cambiar el fondo del encabezado ni el vaciado inmediato.
- Validar en navegador: cinco clics = cinco unidades, selector distinto de 1 no altera el clic rápido, botones y detalle no duplican la adición, filtros conservan la interacción, stock agotado no admite más unidades.
