<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ferretería Padcoyo - POS</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="/bootstrap.min.css">

    <link rel="stylesheet" href="/bootstrap-icons.css">


    <link rel="stylesheet" href="/estilos.css">
</head>

<body>

    <div id="dashboard-wrapper">
        <aside id="sidebar">
            <div class="sidebar-header">
                <h4 class="titulo-playfair">PADCOYO</h4>
                <p>Punto de Venta</p>
            </div>
            <nav class="menu-lateral">
                <!-- SECCIÓN: VENTAS -->
                <div class="menu-categoria text-muted small fw-bold mt-3 mb-2 px-3" style="letter-spacing: 1px;">VENTAS</div>
                <ul>
                    <li><a href="#" id="menu-pos" onclick="cargarModulo('/modulo/pos', this)" class="active"><i class="bi bi-cart3 me-2"></i> Punto de Venta</a></li>
                    <li><a href="#" onclick="cargarModulo('/modulo/historial-ventas', this)"><i class="bi bi-receipt me-2"></i> Historial de Ventas</a></li>
                    <li><a href="#" onclick="cargarModulo('/modulo/historial-cotizaciones', this)"><i class="bi bi-file-earmark-pdf me-2"></i> Historial de Cotizaciones</a></li>
                </ul>

                <!-- SECCIÓN: GESTIÓN -->
                <div class="menu-categoria text-muted small fw-bold mt-4 mb-2 px-3" style="letter-spacing: 1px;">GESTIÓN</div>
                <ul>
                    <li><a href="#" onclick="cargarModulo('/modulo/inventario', this)"><i class="bi bi-box-seam me-2"></i> Inventario</a></li>
                    <li><a href="#" onclick="alert('Próximamente: Proveedores')"><i class="bi bi-truck me-2"></i> Proveedores</a></li>
                    <li><a href="#" onclick="alert('Próximamente: Clientes')"><i class="bi bi-people me-2"></i> Clientes</a></li>
                </ul>

                <!-- SECCIÓN: FINANZAS & REPORTES -->
                <div class="menu-categoria text-muted small fw-bold mt-4 mb-2 px-3" style="letter-spacing: 1px;">CAJA Y REPORTES</div>
                <ul>
                    <li><a href="#" onclick="cargarModulo('/modulo/caja', this)"><i class="bi bi-safe me-2"></i> Cierre de Caja</a></li>
                    <li><a href="#" onclick="alert('Próximamente: Reporte Financiero')"><i class="bi bi-graph-up-arrow me-2"></i> Estadísticas</a></li>
                </ul>

                <!-- SECCIÓN: ADMINISTRACIÓN -->
                <div class="menu-categoria text-muted small fw-bold mt-4 mb-2 px-3" style="letter-spacing: 1px;">SISTEMA</div>
                <ul>
                    <li><a href="#" onclick="alert('Próximamente: Usuarios')"><i class="bi bi-person-badge me-2"></i> Usuarios</a></li>
                    <li><a href="#" onclick="cargarModulo('/modulo/configuracion', this)"><i class="bi bi-gear me-2"></i> Configuración</a></li>
                </ul>
            </nav>
        </aside>

        <div id="contenido-principal" class="w-100 d-flex flex-column">
            <header class="top-navbar d-flex align-items-center gap-3"> 

                <button id="btn-toggle-menu" class="btn btn-light border-0 shadow-sm">
                    <i class="bi bi-list fs-4"></i>
                </button>

                <div class="input-group w-50 shadow-sm">
                    <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="search" id="input-busqueda" oninput="filtrarProductos()" class="form-control bg-light border-0" placeholder="Buscar producto por código o nombre...">
                </div>

                <div class="d-flex align-items-center gap-4">
                    <div class="position-relative cursor-pointer text-muted"><i class="bi bi-envelope fs-5"></i></div>
                    <div class="position-relative cursor-pointer text-muted">
                        <i class="bi bi-bell fs-5"></i>
                        <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle"></span>
                    </div>
                    <div class="d-flex align-items-center gap-2 border-start ps-4">
                        <img src="https://ui-avatars.com/api/?name=Carlos+A&background=2c2c2c&color=fff" alt="Avatar" class="rounded-circle" width="35">
                        <div class="d-flex flex-column">
                            <span class="fw-bold fs-6 lh-1">Carlos Apaza</span>
                            <span class="text-muted small">Administrador</span>
                        </div>
                    </div>
                </div>
            </header>

            <div id="area-trabajo" class="container-fluid p-4 flex-grow-1">
            </div>
        </div>
    </div>

    <script src="/js/app.js"></script>
    <script src="/js/router.js"></script>
    <script src="/js/pos/productos.js"></script>
    <script src="/js/pos/carrito.js"></script>
    <script src="/js/pos/cotizacion.js"></script>

    <script src="/bootstrap.bundle.min.js"></script>

    <script src="/js/inventario/inventario.js"></script>

</body>

</html>