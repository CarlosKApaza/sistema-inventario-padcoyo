# Fase 1 — estructura y navegación

Base: 15ca85f0e337774815eb74ec8f2631efecc59796. Rama independiente. Sin migraciones ni cambios de base de datos.

- Sidebar único agrupado, flecha y estado persistido; breadcrumbs; identidad grafito/coral; fuentes locales y sin zoom global.
- Buscadores contextuales independientes en POS, inventario y cotizaciones, de alcance local temporal (no paginación de servidor). Navegación por query modulo, historial y cancelación de fragmentos anteriores.
- Inicio sin estadísticas ficticias. Módulos no implementados muestran aviso, no operaciones falsas. Cierre de sesión deshabilitado hasta autenticar; no equivale a cierre de caja. Cobros e importación/exportación sin backend deshabilitados.
- Skeleton durante carga de fragmento; estilos responsive iniciales. No es el rediseño definitivo de tablas ni tarjetas. No se corrigieron aquí todos los riesgos de seguridad/stock de la auditoría.

## Verificación local pendiente

Abrir en entorno de desarrollo con BD existente de pruebas, no producción. Probar flecha, recarga, atrás/adelante, cambio rápido entre POS/inventario/cotizaciones; buscar consultas distintas y comprobar que el carrito se conserva. Probar modal de producto/cotización, errores de conexión, tamaños 360/768/1440 y que no hay cobro simulado. Revisar consola. La auditoría local de Codex no está en esta rama remota; integrar revisando diferencias, no sobrescribiendo archivos locales.

## Ajuste 1.1 — referencia visual aprobada

Menú compacto con cinco grupos según la captura de Depósitos; Inventario y Administración plegables. Inicio accesible por logo y breadcrumb. Clientes y Marcas y categorías dejan de aparecer como enlaces independientes, sin eliminación de datos ni funcionalidades futuras. Sin puntos de pendiente ni scrollbar visible; desplazamiento de emergencia si la altura no permite mostrar todos los elementos. POS escritorio: encabezado, buscador, filtros y resumen del carrito fijos; catálogo con scroll propio y lista interna del carrito solo si desborda. Móvil y ventanas muy pequeñas conservan scroll natural. Validar en navegador antes de dar por terminado.

## Ajuste 1.2 — control de medidas y animaciones

La fuente de verdad de tamaños está al principio de public/estilos.css, en :root, bloques 02 a 05. Se consolidaron selectores repetidos. Para separar opciones ajustar --menu-gap-filas y --menu-alto-fila; para separar grupos --menu-gap-grupos y --menu-gap-titulo; para ancho --sidebar-ancho; para el navbar --navbar-alto y --navbar-padding-x. Las animaciones se controlan con --duracion-sidebar, --duracion-grupo y --duracion-texto; hay transición de anchura, opacidad/etiquetas, altura de grupos y rotación de flechas. Se respeta prefers-reduced-motion. En pantallas de altura <=780px hay valores compactos que prevalecen. Los controles del POS se redujeron, y Venta Actual se renombró Carrito de Venta. No se modifica lógica de cobro ni BD. Comprobación visual pendiente en entorno local.
