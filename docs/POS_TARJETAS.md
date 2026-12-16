# POS — tarjetas y cantidades

- Los productos muestran imagen completa o placeholder SVG local, nombre, código, precio, stock registrado y unidad. El stock bajo usa stock_minimo.
- Cantidades enteras, controles +/− y botón coral. El detalle se abre desde la imagen, también sin fotografía.
- El carrito local verifica cantidades acumuladas, también desde el modal y edición directa. No permite agregar con stock desconocido/agotado o precio no positivo. Estas reglas son provisionales hasta definir cotizaciones sin disponibilidad y unidades fraccionarias.
- Las existencias mostradas corresponden al catálogo actual, sin depósitos ni reservas. Agregar no mueve stock. No se habilitan cobros ni se modifica el backend.
- Dimensiones editables en public/css/pos.css, variables --tarjeta-*.
- Pruebas manuales pendientes: foto válida y rota; búsqueda y filtros; cantidades 1 y varias; superar stock; eliminar y vaciar; detalle; cotización y tamaños de pantalla.

## Ajuste de encuadre y densidad — 15/12/2026

Se reduce la altura de fotografía de 126 a 104 px, su relleno de 8 a 4 px y el relleno superior del cuerpo de 10 a 5 px. El ancho mínimo de escritorio pasa de 164 a 196 px para favorecer cuatro columnas en el tamaño de pantalla de referencia; la cuadrícula sigue siendo adaptable. En móvil se conserva el ancho mínimo de 164 px y los controles táctiles. Las imágenes mantienen su proporción (`contain`) de forma predeterminada; las variables `--tarjeta-imagen-ajuste` y `--tarjeta-imagen-zoom` permiten cambiar el encuadre visual del catálogo sin alterar los archivos originales. El recorte manual por producto en Inventario queda pendiente. No se modifica el detalle del producto, las existencias, ni la lógica del carrito. Revisión visual local pendiente.

## Cierre de sesión — 15/12/2026, 22:31 (hora de Bolivia)

El desarrollador aprueba como punto de control el ajuste local mostrado en las capturas: radio 15 px, ancho mínimo 166 px, altura de foto 80 px, padding de foto 4 px, contain, zoom 1, padding de tarjeta 10 px, padding superior 5 px, gap 12 px, control 34 px y nombre 14 px. Se replica en la rama el cambio de los tres valores respecto de f5d49fa; los demás valores visibles ya coinciden. Se conservan los overrides móviles existentes y las fotografías originales. La captura a zoom de navegador 100% muestra cuatro columnas, stock/unidad, precio, controles y carrito fijo. No implica cuatro columnas a cualquier resolución ni aceptación funcional completa.

Historial de esta iteración: 7631ad2 (tarjetas, placeholder y validaciones locales de cantidad; diez comprobaciones aisladas superadas), f5d49fa (encuadre configurable), cierre con los valores elegidos por el desarrollador. El editor de recorte por producto, la validación de stock/precio en servidor, cantidades fraccionarias, rediseño interno del carrito y cobros reales siguen pendientes. No se altera main, base de datos ni archivos locales no compartidos. Los otros cambios locales visibles en el editor deben revisarse y guardarse aparte antes de sincronizar; no se presume que estén publicados.
