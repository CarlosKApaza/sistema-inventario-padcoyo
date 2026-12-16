# POS — tarjetas y cantidades

- Los productos muestran imagen completa o placeholder SVG local, nombre, código, precio, stock registrado y unidad. El stock bajo usa stock_minimo.
- Cantidades enteras, controles +/− y botón coral. El detalle se abre desde la imagen, también sin fotografía.
- El carrito local verifica cantidades acumuladas, también desde el modal y edición directa. No permite agregar con stock desconocido/agotado o precio no positivo. Estas reglas son provisionales hasta definir cotizaciones sin disponibilidad y unidades fraccionarias.
- Las existencias mostradas corresponden al catálogo actual, sin depósitos ni reservas. Agregar no mueve stock. No se habilitan cobros ni se modifica el backend.
- Dimensiones editables en public/css/pos.css, variables --tarjeta-*.
- Pruebas manuales pendientes: foto válida y rota; búsqueda y filtros; cantidades 1 y varias; superar stock; eliminar y vaciar; detalle; cotización y tamaños de pantalla.
