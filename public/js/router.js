// Navegación central: cada módulo conserva su propio contenido y buscador.

let peticionModulo = null;
let secuenciaModulo = 0;
let moduloActual = null;
const consultasModulo = new Map();
function elementoModulo(id) { return Array.from(document.querySelectorAll('[data-module]')).find(a => a.dataset.module === id); }
function moduloDesdeURL() {
  const id = new URLSearchParams(location.search).get('modulo') || 'pos';
  return elementoModulo(id) ? id : 'pos';
}
function marcarModulo(enlace) {
  document.querySelectorAll('[data-module]').forEach(a => {
    const activo = a === enlace;
    a.classList.toggle('active', activo);
    if (activo) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
  });
  document.getElementById('breadcrumb-group').textContent = enlace.dataset.group;
  document.getElementById('breadcrumb-separator').hidden = !enlace.dataset.group;
  document.getElementById('breadcrumb-current').textContent = enlace.dataset.label;
  document.title = enlace.dataset.label + ' | PADCOYO';
  document.getElementById('area-trabajo').dataset.module = enlace.dataset.module;
  const group = enlace.closest('.nav-group');
  if (group?.classList.contains('group-closed')) configurarGrupo(group, false);
}
function mostrarSkeleton(area) {
  area.innerHTML = '<div class="module-panel module-skeleton" role="status"><span class="visually-hidden">Cargando módulo…</span><div class="skeleton-block" style="width:35%;height:26px"></div>' +
    Array.from({ length: 6 }, () => '<div class="skeleton-row"><div class="skeleton-block" style="height:32px"></div><div class="skeleton-block"></div><div class="skeleton-block"></div><div class="skeleton-block"></div></div>').join('') + '</div>';
}
function mostrarPanelLocal(enlace, area) {
  const panel = document.createElement('section'); panel.className = 'module-panel';
  const titulo = document.createElement('h1'); titulo.className = 'h4'; titulo.textContent = enlace.dataset.label;
  const mensaje = document.createElement('p'); mensaje.className = 'text-muted mb-3';
  mensaje.textContent = enlace.dataset.module === 'inicio' ? 'Accede a los módulos disponibles. Los indicadores comerciales se incorporarán cuando existan operaciones registradas.' : 'Este módulo está pendiente de implementación. No registra operaciones todavía.';
  panel.append(titulo, mensaje);
  if (enlace.dataset.module === 'inicio') {
    for (const id of ['pos', 'inventario', 'cotizaciones']) {
      const a = document.createElement('a'); a.href = '?modulo=' + id; a.className = 'btn btn-outline-dark me-2 mb-2'; a.textContent = elementoModulo(id).dataset.label; panel.append(a);
    }
  }
  area.replaceChildren(panel);
}
async function navegarModulo(id, { historial = true } = {}) {
  const enlace = elementoModulo(id); if (!enlace) return;
  const area = document.getElementById('area-trabajo');
  const abierto = area.querySelector('.modal.show');
  if (abierto) { return; } // evita retirar un modal Bootstrap activo del DOM
  if (moduloActual) {
    const entrada = area.querySelector('[data-context-search]');
    if (entrada) consultasModulo.set(moduloActual, entrada.value);
  }
  const seq = ++secuenciaModulo;
  if (peticionModulo) peticionModulo.abort();
  const controlador = new AbortController(); peticionModulo = controlador;
  if (historial && new URLSearchParams(location.search).get('modulo') !== id) {
    const url = new URL(location.href); url.searchParams.set('modulo', id); history.pushState({ modulo: id }, '', url);
  }
  moduloActual = id; marcarModulo(enlace);
  if (!enlace.dataset.route) { area.setAttribute('aria-busy', 'false'); mostrarPanelLocal(enlace, area); return; }
  area.setAttribute('aria-busy', 'true'); mostrarSkeleton(area);
  try {
    const res = await fetch(enlace.dataset.route, { signal: controlador.signal });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const html = await res.text();
    if (seq !== secuenciaModulo) return;
    area.innerHTML = html;
    const entrada = area.querySelector('[data-context-search]');
    if (entrada) entrada.value = consultasModulo.get(id) || '';
    ejecutarLogicaModulo(enlace.dataset.route);
  } catch (error) {
    if (error.name === 'AbortError' || seq !== secuenciaModulo) return;
    area.innerHTML = '<section class="module-panel" role="alert"><h2 class="h5">No se pudo cargar el módulo</h2><p>Comprueba la conexión y vuelve a intentarlo.</p><button type="button" class="btn btn-dark" id="retry-module">Reintentar</button></section>';
    document.getElementById('retry-module').onclick = () => navegarModulo(id, { historial: false });
  } finally { if (seq === secuenciaModulo) area.setAttribute('aria-busy', 'false'); }
}
function cargarModulo(ruta, elementoMenu) {
  const enlace = elementoMenu?.dataset?.module ? elementoMenu : Array.from(document.querySelectorAll('[data-route]')).find(a => a.dataset.route === ruta);
  if (enlace) return navegarModulo(enlace.dataset.module);
}
function ejecutarLogicaModulo(ruta) {
  if (ruta === '/modulo/pos') { cargarProductos(); renderizarCarrito(); }
  if (ruta === '/modulo/inventario') cargarInventario();
  if (ruta === '/modulo/configuracion') inicializarCatalogos();
  if (ruta === '/modulo/historial-cotizaciones') filtrarCotizacionesContexto();
}
function filtrarCotizacionesContexto() {
  const entrada = document.getElementById('buscar-cotizaciones'); if (!entrada) return;
  const q = normalizarConsulta(entrada.value);
  const vigencia=document.getElementById('cot-filtro-estado')?.value||'';
  const desde=document.getElementById('cot-filtro-desde')?.value||'';
  const hasta=document.getElementById('cot-filtro-hasta')?.value||'';
  let visibles = 0;
  const filas=document.querySelectorAll('#filas-cotizaciones tr[data-cotizacion]');
  filas.forEach(tr => { tr.hidden = !normalizarConsulta(tr.textContent).includes(q) || (vigencia&&tr.dataset.estado!==vigencia) || (desde&&tr.dataset.emision<desde) || (hasta&&tr.dataset.emision>hasta); if (!tr.hidden) visibles++; });
  const estado = document.getElementById('cotizaciones-sin-resultados'); if (estado) estado.hidden = visibles > 0 || filas.length===0;
  const conteo=document.getElementById('cotizaciones-conteo');if(conteo)conteo.textContent=visibles+' de '+filas.length+' cotizaciones';
}
function limpiarFiltrosCotizaciones() {
  for(const id of ['buscar-cotizaciones','cot-filtro-estado','cot-filtro-desde','cot-filtro-hasta']) {const el=document.getElementById(id);if(el)el.value='';}
  filtrarCotizacionesContexto();
}
function normalizarConsulta(valor) { return String(valor ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim(); }
// Grupos plegables: se conserva la elección en este navegador.
function configurarGrupo(grupo, cerrado) {
  const boton = grupo.querySelector('.group-toggle');
  if (!boton) return;
  grupo.classList.toggle('group-closed', cerrado);
  boton.setAttribute('aria-expanded', String(!cerrado));
  // CSS anima la altura y la opacidad; inert evita foco en enlaces ocultos.
  const cuerpo = grupo.querySelector('.nav-group-body');
  cuerpo.inert = cerrado && !document.getElementById('sidebar').classList.contains('colapsado');
  try { localStorage.setItem('padcoyo.group.' + grupo.dataset.navGroup, cerrado ? '1' : '0'); } catch { }
}
document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.getElementById('sidebar'), toggle = document.getElementById('btn-toggle-menu');
  function ajustar(colapsado) { sidebar.classList.toggle('colapsado', colapsado); toggle.setAttribute('aria-expanded', String(!colapsado)); toggle.setAttribute('aria-label', colapsado ? 'Expandir menú' : 'Contraer menú'); document.querySelectorAll('.nav-group-body').forEach(cuerpo => { cuerpo.inert = !colapsado && cuerpo.parentElement.classList.contains('group-closed'); }); }
  let guardado = null; try { guardado = localStorage.getItem('padcoyo.sidebar'); } catch { }
  ajustar(guardado === null ? matchMedia('(max-width:767px)').matches : guardado === '1');
  document.querySelectorAll('.group-toggle').forEach(boton => {
    const grupo = boton.closest('.nav-group');
    let cerrado = false; try { cerrado = localStorage.getItem('padcoyo.group.' + grupo.dataset.navGroup) === '1'; } catch { }
    configurarGrupo(grupo, cerrado);
    boton.addEventListener('click', () => configurarGrupo(grupo, !grupo.classList.contains('group-closed')));
  });
  toggle.addEventListener('click', () => { const nuevo = !sidebar.classList.contains('colapsado'); ajustar(nuevo); try { localStorage.setItem('padcoyo.sidebar', nuevo ? '1' : '0'); } catch { } });
  document.addEventListener('click', e => {
    const a = e.target.closest('a[href^="?modulo="]'); if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) return;
    e.preventDefault(); const id = new URL(a.href).searchParams.get('modulo'); navegarModulo(id);
    if (matchMedia('(max-width:767px)').matches) ajustar(true);
  });
  window.addEventListener('popstate', () => { const modal = document.querySelector('#area-trabajo .modal.show'); if (modal) { modal.addEventListener('hidden.bs.modal', () => navegarModulo(moduloDesdeURL(), { historial: false }), { once: true }); bootstrap.Modal.getInstance(modal)?.hide(); } else navegarModulo(moduloDesdeURL(), { historial: false }); });
  navegarModulo(moduloDesdeURL(), { historial: false });
});
