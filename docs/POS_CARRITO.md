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

## Modal de detalle adaptable y total neutro — 26/12/2026

- Total a Cobrar: fondo blanco cálido, borde suave y monto coral oscuro (#A33E35) con buen contraste; el verde permanece reservado para stock y descuentos. Variables --carrito-total-* en pos.css.
- Modal de detalle accesible desde el icono de información: foto completa (contain), categoría, nombre, código, marca, ubicación registrada, stock con unidad y disponibilidad restante del borrador. No simula inventario por depósito.
- Escritorio: dos columnas y barra inferior de precio, cantidad y Agregar. Tablet vertical: contenido apilado. Teléfono: pantalla completa con cuerpo desplazable y acciones al pie. Estilos del modal en sección 10 de pos.css, sin estilos inline nuevos.
- Cantidades enteras, límite acumulado de stock y precio válido; errores dentro del modal, controles deshabilitados cuando no se puede agregar. Se conserva agregarAlCarrito y el cierre al agregar correctamente. No se modifica venta rápida, cotizaciones, pagos ni backend.
- Validar visualmente a 360, 768 y 1440 px, con nombres largos, producto agotado, foto ausente, precio sin confirmar, cantidad mayor al stock restante y agregado correcto.

## Corrección de orientación horizontal del modal

- Las capturas de validación muestran el diseño correcto en escritorio, tablet horizontal y teléfono vertical, pero el botón Agregar se recorta en teléfono horizontal con poca altura útil.
- La sección 11 de pos.css incorpora reglas por altura y orientación: modal a pantalla completa, cuerpo desplazable y barra de compra compacta de una fila cuando hay ancho suficiente. Para alturas extremas se permite desplazar todo el panel.
- Sin cambios de JavaScript, catálogo, carrito, cotizaciones ni backend. Pendiente confirmar en el simulador y Safari real, incluyendo rotación con el modal abierto y teclado visible.
