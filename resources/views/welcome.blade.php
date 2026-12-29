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
<link rel="stylesheet" href="/css/pos.css">
<link rel="stylesheet" href="/css/inventario.css">
<link rel="stylesheet" href="/css/catalogos.css">
</head>
<body>
<div id="dashboard-wrapper">
  <aside id="sidebar" aria-label="Menú principal">
    <div class="sidebar-header">
      <a class="brand" href="?modulo=inicio" data-module="inicio" data-group="" data-label="Inicio" aria-label="PADCOYO, inicio" title="Inicio"><svg width="29" height="29" viewBox="0 0 32 32" fill="none" aria-hidden="true"><path fill="currentColor" d="m16 2 13 7-13 7L3 9 16 2ZM3 12l11 6v13L3 25V12Zm15 6 11-6v13l-11 6V18Z"/></svg><span class="brand-name">PADCOYO<small>2027</small></span></a>
      <button id="btn-toggle-menu" type="button" aria-controls="sidebar" aria-expanded="true" aria-label="Contraer menú"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
    </div>
    <nav class="menu-lateral" aria-label="Módulos">
<section class="nav-group" data-nav-group="comercial">
  <div class="menu-categoria">Comercial</div>
  <div class="nav-group-body" id="nav-comercial"><ul><li><a href="?modulo=pos" data-module="pos" data-group="Comercial" data-label="Punto de Venta" data-route="/modulo/pos" title="Punto de Venta" aria-label="Punto de Venta"><i class="bi bi-cart3" aria-hidden="true"></i><span class="nav-label">Punto de Venta</span></a></li>
<li><a href="?modulo=cotizaciones" data-module="cotizaciones" data-group="Comercial" data-label="Cotizaciones" data-route="/modulo/historial-cotizaciones" title="Cotizaciones" aria-label="Cotizaciones"><i class="bi bi-file-earmark-text" aria-hidden="true"></i><span class="nav-label">Cotizaciones</span></a></li>
<li><a href="?modulo=ventas" data-module="ventas" data-group="Comercial" data-label="Ventas"  title="Ventas" aria-label="Ventas"><i class="bi bi-receipt" aria-hidden="true"></i><span class="nav-label">Ventas</span></a></li>
<li>
  <a href="?modulo=clientes" data-module="clientes" data-group="Comercial" data-label="Clientes" title="Clientes" aria-label="Clientes">
    <i class="bi bi-people" aria-hidden="true"></i>
    <span class="nav-label">Clientes</span>
  </a>
</li></ul></div>
</section>
<section class="nav-group" data-nav-group="inventario">
  <button type="button" class="menu-categoria group-toggle" aria-expanded="true" aria-controls="nav-inventario"><span>Inventario</span><i class="bi bi-chevron-down" aria-hidden="true"></i></button>
  <div class="nav-group-body" id="nav-inventario"><ul><li><a href="?modulo=inventario" data-module="inventario" data-group="Inventario" data-label="Inventario" data-route="/modulo/inventario" title="Inventario" aria-label="Inventario"><i class="bi bi-boxes" aria-hidden="true"></i><span class="nav-label">Inventario</span></a></li>
<li><a href="?modulo=depositos" data-module="depositos" data-group="Inventario" data-label="Depósitos"  title="Depósitos" aria-label="Depósitos"><i class="bi bi-box" aria-hidden="true"></i><span class="nav-label">Depósitos</span></a></li>
<li><a href="?modulo=movimientos" data-module="movimientos" data-group="Inventario" data-label="Movimientos"  title="Movimientos" aria-label="Movimientos"><i class="bi bi-shop" aria-hidden="true"></i><span class="nav-label">Movimientos</span></a></li>
<li><a href="?modulo=transferencias" data-module="transferencias" data-group="Inventario" data-label="Transferencias"  title="Transferencias" aria-label="Transferencias"><i class="bi bi-arrow-left-right" aria-hidden="true"></i><span class="nav-label">Transferencias</span></a></li></ul></div>
</section>
<section class="nav-group" data-nav-group="compras">
  <div class="menu-categoria">Compras</div>
  <div class="nav-group-body" id="nav-compras"><ul><li><a href="?modulo=compras" data-module="compras" data-group="Compras" data-label="Compras"  title="Compras" aria-label="Compras"><i class="bi bi-truck" aria-hidden="true"></i><span class="nav-label">Compras</span></a></li>
<li><a href="?modulo=proveedores" data-module="proveedores" data-group="Compras" data-label="Proveedores"  title="Proveedores" aria-label="Proveedores"><i class="bi bi-people" aria-hidden="true"></i><span class="nav-label">Proveedores</span></a></li></ul></div>
</section>
<section class="nav-group" data-nav-group="caja">
  <div class="menu-categoria">Caja y reportes</div>
  <div class="nav-group-body" id="nav-caja"><ul><li><a href="?modulo=caja" data-module="caja" data-group="Caja y reportes" data-label="Caja"  title="Caja" aria-label="Caja"><i class="bi bi-briefcase" aria-hidden="true"></i><span class="nav-label">Caja</span></a></li>
<li><a href="?modulo=reportes" data-module="reportes" data-group="Caja y reportes" data-label="Reportes"  title="Reportes" aria-label="Reportes"><i class="bi bi-graph-up" aria-hidden="true"></i><span class="nav-label">Reportes</span></a></li></ul></div>
</section>
<section class="nav-group" data-nav-group="administracion">
  <button type="button" class="menu-categoria group-toggle" aria-expanded="true" aria-controls="nav-administracion"><span>Administración</span><i class="bi bi-chevron-down" aria-hidden="true"></i></button>
  <div class="nav-group-body" id="nav-administracion"><ul><li><a href="?modulo=usuarios" data-module="usuarios" data-group="Administración" data-label="Usuarios y Roles"  title="Usuarios y Roles" aria-label="Usuarios y Roles"><i class="bi bi-person-badge" aria-hidden="true"></i><span class="nav-label">Usuarios y Roles</span></a></li>
<li><a href="?modulo=configuracion" data-module="configuracion" data-route="/modulo/configuracion" data-group="Administración" data-label="Configuración"  title="Configuración" aria-label="Configuración"><i class="bi bi-gear" aria-hidden="true"></i><span class="nav-label">Configuración</span></a></li></ul></div>
</section>
</nav>
    <div class="sidebar-footer"><button class="logout-button" type="button" disabled title="Disponible al implementar autenticación" aria-label="Cerrar sesión (autenticación pendiente)"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span class="nav-label">Cerrar sesión</span></button></div>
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
<script src="/js/inventario/lectura-excel.js"></script>
<script src="/js/catalogos.js"></script>
</body>
</html>
