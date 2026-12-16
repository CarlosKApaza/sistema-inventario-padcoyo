<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>PADCOYO</title>
<link rel="stylesheet" href="/bootstrap.min.css">
<link rel="stylesheet" href="/bootstrap-icons.css">
<link rel="stylesheet" href="/estilos.css">
</head>
<body>
<div id="dashboard-wrapper">
  <aside id="sidebar" aria-label="Menú principal">
    <div class="sidebar-header">
      <a class="brand" href="?modulo=inicio" aria-label="PADCOYO, inicio"><svg width="29" height="29" viewBox="0 0 32 32" fill="none" aria-hidden="true"><path fill="currentColor" d="m16 2 13 7-13 7L3 9 16 2ZM3 12l11 6v13L3 25V12Zm15 6 11-6v13l-11 6V18Z"/></svg><span class="brand-name">PADCOYO</span></a>
      <button id="btn-toggle-menu" type="button" aria-controls="sidebar" aria-expanded="true" aria-label="Contraer menú"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
    </div>
    <nav class="menu-lateral" aria-label="Módulos">
      <ul><li><a href="?modulo=inicio" data-module="inicio" data-group="" data-label="Inicio"  title="Inicio"><i class="bi bi-house" aria-hidden="true"></i><span class="nav-label">Inicio</span></a></li></ul>
      <div class="menu-categoria">Comercial</div><ul><li><a href="?modulo=pos" data-module="pos" data-group="Comercial" data-label="Punto de venta" data-route="/modulo/pos" title="Punto de venta"><i class="bi bi-cart3" aria-hidden="true"></i><span class="nav-label">Punto de venta</span></a></li>
<li><a href="?modulo=cotizaciones" data-module="cotizaciones" data-group="Comercial" data-label="Cotizaciones" data-route="/modulo/historial-cotizaciones" title="Cotizaciones"><i class="bi bi-file-earmark-text" aria-hidden="true"></i><span class="nav-label">Cotizaciones</span></a></li>
<li><a href="?modulo=ventas" data-module="ventas" data-group="Comercial" data-label="Ventas"  title="Ventas"><i class="bi bi-receipt" aria-hidden="true"></i><span class="nav-label">Ventas</span><span class="nav-pending" aria-label="Pendiente" title="Pendiente de implementación">·</span></a></li>
<li><a href="?modulo=clientes" data-module="clientes" data-group="Comercial" data-label="Clientes"  title="Clientes"><i class="bi bi-people" aria-hidden="true"></i><span class="nav-label">Clientes</span><span class="nav-pending" aria-label="Pendiente" title="Pendiente de implementación">·</span></a></li></ul>
<div class="menu-categoria">Inventario</div><ul><li><a href="?modulo=inventario" data-module="inventario" data-group="Inventario" data-label="Inventario" data-route="/modulo/inventario" title="Inventario"><i class="bi bi-layers" aria-hidden="true"></i><span class="nav-label">Inventario</span></a></li>
<li><a href="?modulo=depositos" data-module="depositos" data-group="Inventario" data-label="Depósitos"  title="Depósitos"><i class="bi bi-house-door" aria-hidden="true"></i><span class="nav-label">Depósitos</span><span class="nav-pending" aria-label="Pendiente" title="Pendiente de implementación">·</span></a></li>
<li><a href="?modulo=transferencias" data-module="transferencias" data-group="Inventario" data-label="Transferencias"  title="Transferencias"><i class="bi bi-arrow-left-right" aria-hidden="true"></i><span class="nav-label">Transferencias</span><span class="nav-pending" aria-label="Pendiente" title="Pendiente de implementación">·</span></a></li>
<li><a href="?modulo=productos" data-module="productos" data-group="Inventario" data-label="Productos"  title="Productos"><i class="bi bi-box-seam" aria-hidden="true"></i><span class="nav-label">Productos</span><span class="nav-pending" aria-label="Pendiente" title="Pendiente de implementación">·</span></a></li>
<li><a href="?modulo=marcas" data-module="marcas" data-group="Inventario" data-label="Marcas y categorías"  title="Marcas y categorías"><i class="bi bi-tags" aria-hidden="true"></i><span class="nav-label">Marcas y categorías</span><span class="nav-pending" aria-label="Pendiente" title="Pendiente de implementación">·</span></a></li>
<li><a href="?modulo=movimientos" data-module="movimientos" data-group="Inventario" data-label="Movimientos"  title="Movimientos"><i class="bi bi-clock-history" aria-hidden="true"></i><span class="nav-label">Movimientos</span><span class="nav-pending" aria-label="Pendiente" title="Pendiente de implementación">·</span></a></li></ul>
<div class="menu-categoria">Compras</div><ul><li><a href="?modulo=compras" data-module="compras" data-group="Compras" data-label="Compras"  title="Compras"><i class="bi bi-bag" aria-hidden="true"></i><span class="nav-label">Compras</span><span class="nav-pending" aria-label="Pendiente" title="Pendiente de implementación">·</span></a></li>
<li><a href="?modulo=proveedores" data-module="proveedores" data-group="Compras" data-label="Proveedores"  title="Proveedores"><i class="bi bi-truck" aria-hidden="true"></i><span class="nav-label">Proveedores</span><span class="nav-pending" aria-label="Pendiente" title="Pendiente de implementación">·</span></a></li></ul>
<div class="menu-categoria">Caja y reportes</div><ul><li><a href="?modulo=caja" data-module="caja" data-group="Caja y reportes" data-label="Caja"  title="Caja"><i class="bi bi-wallet2" aria-hidden="true"></i><span class="nav-label">Caja</span><span class="nav-pending" aria-label="Pendiente" title="Pendiente de implementación">·</span></a></li>
<li><a href="?modulo=reportes" data-module="reportes" data-group="Caja y reportes" data-label="Reportes"  title="Reportes"><i class="bi bi-graph-up" aria-hidden="true"></i><span class="nav-label">Reportes</span><span class="nav-pending" aria-label="Pendiente" title="Pendiente de implementación">·</span></a></li></ul>
<div class="menu-categoria">Administración</div><ul><li><a href="?modulo=usuarios" data-module="usuarios" data-group="Administración" data-label="Usuarios y roles"  title="Usuarios y roles"><i class="bi bi-person-badge" aria-hidden="true"></i><span class="nav-label">Usuarios y roles</span><span class="nav-pending" aria-label="Pendiente" title="Pendiente de implementación">·</span></a></li>
<li><a href="?modulo=configuracion" data-module="configuracion" data-group="Administración" data-label="Configuración"  title="Configuración"><i class="bi bi-gear" aria-hidden="true"></i><span class="nav-label">Configuración</span><span class="nav-pending" aria-label="Pendiente" title="Pendiente de implementación">·</span></a></li></ul>
    </nav>
    <div class="sidebar-footer"><button class="logout-button" type="button" disabled title="Disponible al implementar autenticación"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span class="nav-label">Cerrar sesión</span></button><small class="logout-note">Autenticación pendiente</small></div>
  </aside>
  <div id="contenido-principal">
    <header class="top-navbar">
      <nav aria-label="Ruta de navegación" class="breadcrumb-bar">
        <a href="?modulo=inicio" aria-label="Inicio" id="breadcrumb-home"><i class="bi bi-house-door" aria-hidden="true"></i></a>
        <span id="breadcrumb-group"></span><span id="breadcrumb-separator" aria-hidden="true">/</span>
        <strong id="breadcrumb-current" aria-current="page">Punto de venta</strong>
      </nav>
      <div class="profile-block">
        <span class="profile-avatar" aria-hidden="true">{{ auth()->check() ? mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) : 'P' }}</span>
        <div><strong>{{ auth()->check() ? auth()->user()->name : 'Entorno local' }}</strong><small>{{ auth()->check() ? 'Usuario' : 'Sin sesión autenticada' }}</small></div>
      </div>
    </header>
    <main id="area-trabajo" aria-busy="false" tabindex="-1"></main>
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
