# POS — tarjetas y cantidades

- Los productos muestran imagen completa o placeholder SVG local, nombre, código, precio, stock registrado y unidad. El stock bajo usa stock_minimo.
- Cantidades enteras, controles +/− y botón coral. El detalle se abre desde la imagen, también sin fotografía.
- El carrito local verifica cantidades acumuladas, también desde el modal y edición directa. No permite agregar con stock desconocido/agotado o precio no positivo. Estas reglas son provisionales hasta definir cotizaciones sin disponibilidad y unidades fraccionarias.
- Las existencias mostradas corresponden al catálogo actual, sin depósitos ni reservas. Agregar no mueve stock. No se habilitan cobros ni se modifica el backend.
- Dimensiones editables en public/css/pos.css, variables --tarjeta-*.
- Pruebas manuales pendientes: foto válida y rota; búsqueda y filtros; cantidades 1 y varias; superar stock; eliminar y vaciar; detalle; cotización y tamaños de pantalla.

## Ajuste de encuadre y densidad — 15/12/2026

Se reduce la altura de fotografía de 126 a 104 px, su relleno de 8 a 4 px y el relleno superior del cuerpo de 10 a 5 px. El ancho mínimo de escritorio pasa de 164 a 196 px para favorecer cuatro columnas en el tamaño de pantalla de referencia; la cuadrícula sigue siendo adaptable. En móvil se conserva el ancho mínimo de 164 px y los controles táctiles. Las imágenes mantienen su proporción (`contain`) de forma predeterminada; las variables `--tarjeta-imagen-ajuste` y `--tarjeta-imagen-zoom` permiten cambiar el encuadre visual del catálogo sin alterar los archivos originales. El recorte manual por producto en Inventario queda pendiente. No se modifica el detalle del producto, las existencias, ni la lógica del carrito. Revisión visual local pendiente.
