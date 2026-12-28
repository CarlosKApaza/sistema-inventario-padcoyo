// Controles contextuales del POS. Se inicializan al cargar su vista.
function inicializarControlesPOS() {
    const area = document.querySelector('.pos-catalogo');

    if (!area || area.dataset.controlesListos) {
        return;
    }

    area.dataset.controlesListos = 'true';

    const buscador = document.getElementById('buscar-pos');
    const categoria = document.getElementById('filtro-categoria');
    const marca = document.getElementById('filtro-marca');
    const track = document.getElementById('pos-categorias');
    const anterior = document.getElementById('pos-categorias-anterior');
    const siguiente = document.getElementById('pos-categorias-siguiente');
    const botonFiltros = document.getElementById('pos-toggle-filtros');
    const panelFiltros = document.getElementById('pos-panel-filtros');
    let esperaBusqueda;

    function aplicarFiltros() {
        clearTimeout(esperaBusqueda);

        const lista = area.querySelector('.productos-scroll-area');
        lista.scrollTop = 0;

        filtrarProductos();

        botonFiltros.classList.toggle('has-filter', marca.value !== '');
    }

    function seleccionarCategoria(valor) {
        categoria.value = valor;

        track.querySelectorAll('[data-categoria]').forEach(boton => {
            const seleccionado = boton.dataset.categoria === valor;
            boton.classList.toggle('is-active', seleccionado);
            boton.setAttribute('aria-pressed', String(seleccionado));
        });

        aplicarFiltros();
    }

    function actualizarFlechas() {
        anterior.disabled = track.scrollLeft <= 1;
        siguiente.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
    }

    function desplazarCategorias(direccion) {
        const reducido = matchMedia('(prefers-reduced-motion: reduce)').matches;
        track.scrollBy({
            left: direccion * Math.max(100, track.clientWidth * 0.65),
            behavior: reducido ? 'auto' : 'smooth'
        });
    }

    buscador.addEventListener('input', () => {
        clearTimeout(esperaBusqueda);
        esperaBusqueda = setTimeout(() => {
            if (area.isConnected) {
                aplicarFiltros();
            }
        }, 180);
    });

    buscador.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            aplicarFiltros();
        }
    });

    track.addEventListener('click', event => {
        const boton = event.target.closest('[data-categoria]');

        if (boton) {
            seleccionarCategoria(boton.dataset.categoria);
        }
    });

    track.addEventListener('scroll', actualizarFlechas, { passive: true });
    anterior.addEventListener('click', () => desplazarCategorias(-1));
    siguiente.addEventListener('click', () => desplazarCategorias(1));

    botonFiltros.addEventListener('click', () => {
        panelFiltros.hidden = !panelFiltros.hidden;
        botonFiltros.setAttribute('aria-expanded', String(!panelFiltros.hidden));
    });

    marca.addEventListener('change', aplicarFiltros);

    document.getElementById('pos-limpiar-filtros').addEventListener('click', () => {
        buscador.value = '';
        marca.value = '';
        seleccionarCategoria('');
    });

    requestAnimationFrame(actualizarFlechas);

    if (typeof ResizeObserver !== 'undefined') {
        const observador = new ResizeObserver(actualizarFlechas);
        observador.observe(track);

        // Desconectar al salir del módulo para evitar observadores acumulados.
        const salida = new MutationObserver(() => {
            if (!area.isConnected) {
                observador.disconnect();
                salida.disconnect();
                clearTimeout(esperaBusqueda);
            }
        });
        salida.observe(document.getElementById('area-trabajo'), { childList: true });
    }
}


function cargarProductos() {
    const contenedor = document.getElementById('contenedor-productos');
    if (!contenedor) return;

    inicializarControlesPOS();

    // 1. ¿Ya tenemos los datos guardados en memoria RAM? ¡Píntalos de golpe!
    if (datosProductosGlobal) {
        filtrarProductos();
        return; // Salimos para no molestar a Laravel
    }


    // 2. Si es la primera vez, vamos a Laravel por el JSON
    fetch('/api/productos')
        .then(response => { if (!response.ok) throw new Error('HTTP '+response.status); return response.json(); })
        .then(productos => {
            datosProductosGlobal = productos; // Guardamos el JSON en secreto
            if (contenedor.isConnected) filtrarProductos();
        })
        .catch(error => {
            console.error("Error cargando productos:", error);
            contenedor.innerHTML = '<div class="alert alert-danger">Error al cargar el inventario.</div>';
        });
}



// Datos del catálogo: el stock se consulta en el modelo actual, no se inventa.
function obtenerProductoPOS(id) {
    return datosProductosGlobal?.find(producto => String(producto.id) === String(id));
}

// Cantidades en milésimas para evitar residuos de coma flotante.
function pasoCantidadPOS(producto) {
    const precision = Number(producto?.unidad_normalizada?.decimales ?? 0);
    return [0, 1, 2, 3].includes(precision) ? 10 ** -precision : 1;
}

function milesimasPOS(valor) {
    if (valor === null || valor === undefined || String(valor).trim() === '') return null;
    const n = Number(valor);
    const m = Math.round(n * 1000);
    return Number.isSafeInteger(m) && m >= 0 && m <= 9999999999999
        && Math.abs(n - m / 1000) < 0.000000001 ? m : null;
}

function cantidadValidaPOS(producto, valor) {
    const m = milesimasPOS(valor);
    return m !== null && m > 0 && m % Math.round(pasoCantidadPOS(producto) * 1000) === 0;
}

function sumarCantidadPOS(a, b) {
    return (Math.round(a * 1000) + Math.round(b * 1000)) / 1000;
}

function configurarEntradaCantidadPOS(entrada, producto) {
    const paso = pasoCantidadPOS(producto);
    entrada.min = paso;
    entrada.step = paso;
    entrada.inputMode = paso === 1 ? 'numeric' : 'decimal';
}

function subtotalCentavosPOS(precio, cantidad) {
    return Math.round(Math.round(precio * 100) * Math.round(cantidad * 1000) / 1000);
}

function stockProductoPOS(producto) {
    const stock = producto?.stock_actual;
    if (stock === null || stock === undefined || stock === '') return null;
    const numero = Number(stock);
    return milesimasPOS(numero) !== null && (numero === 0 || cantidadValidaPOS(producto, numero)) ? numero : null;
}

function mensajePrecioPOS(producto) {
    const valor = producto?.precio_venta;
    if (valor !== null && valor !== undefined && String(valor).trim() !== '' && Number(valor) === 0) {
        return 'Precio cero (no vendible)';
    }
    return 'Precio por confirmar';
}

function precioProductoPOS(producto) {
    const precio = Number(producto?.precio_venta);
    return Number.isFinite(precio) && precio > 0 ? precio : null;
}

function cantidadEnCarritoPOS(id) {
    return carrito.find(item => String(item.id) === String(id))?.cantidad || 0;
}

function cantidadDisponiblePOS(producto) {
    const stock = stockProductoPOS(producto);
    return stock === null ? 0 : Math.max(0, sumarCantidadPOS(stock, -cantidadEnCarritoPOS(producto.id)));
}

function escaparPOS(texto) {
    return String(texto ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

function obtenerImagenProducto(producto) {
    if (!producto?.imagen) return null;
    const partes = String(producto.imagen).split('/');
    if (partes.some(parte => !parte || parte === '.' || parte === '..')) return null;
    return '/storage/' + partes.map(encodeURIComponent).join('/');
}

// SVG local: no depende de servicios externos ni de archivos de foto existentes.
const imagenVaciaPOS = 'data:image/svg+xml,' + encodeURIComponent(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 100"><rect width="120" height="100" rx="10" fill="#EEF1F4"/><g fill="none" stroke="#83909e" stroke-width="2.5" stroke-linejoin="round"><path d="M60 25 83 38 60 51 37 38Z M37 38V64L60 77 83 64V38 M60 51V77"/></g></svg>'
);

function configurarImagenPOS(imagen, producto) {
    imagen.onerror = () => {
        imagen.onerror = null;
        imagen.src = imagenVaciaPOS;
    };
    imagen.src = obtenerImagenProducto(producto) || imagenVaciaPOS;
}

function formatearMoneda(valor) {
    return Number(valor).toFixed(2);
}

function formatearNumero(valor) {
    return new Intl.NumberFormat('es-BO').format(valor);
}

function sincronizarTarjetasPOS() {
    document.querySelectorAll('.producto-card[data-producto-id]').forEach(tarjeta => {
        const producto = obtenerProductoPOS(tarjeta.dataset.productoId);
        if (!producto) return;
        const disponible = cantidadDisponiblePOS(producto);
        const habilitado = disponible > 0 && precioProductoPOS(producto) !== null;
        const entrada = tarjeta.querySelector('.producto-cantidad input');
        const menos = tarjeta.querySelector('[data-cambio="-1"]');
        const mas = tarjeta.querySelector('[data-cambio="1"]');
        const agregar = tarjeta.querySelector('.producto-agregar');
        const accesoRapido = tarjeta.querySelector('.producto-media');

        tarjeta.classList.toggle('producto-no-disponible', !habilitado);
        accesoRapido.disabled = !habilitado;
        accesoRapido.title = habilitado ? 'Agregar ' + formatearNumero(Math.min(1, disponible)) + ' al carrito'
            : precioProductoPOS(producto) === null ? mensajePrecioPOS(producto)
            : 'No hay más existencias disponibles para este borrador';

        configurarEntradaCantidadPOS(entrada, producto);
        entrada.max = disponible;
        entrada.disabled = !habilitado;
        if (!habilitado) entrada.value = 0;
        else if (Number(entrada.value) === 0 && entrada.value !== '') entrada.value = Math.min(1, disponible);
        else if (cantidadValidaPOS(producto, entrada.value) && Number(entrada.value) > disponible) entrada.value = disponible;
        const valido = cantidadValidaPOS(producto, entrada.value) && Number(entrada.value) <= disponible;
        entrada.setAttribute('aria-invalid', String(habilitado && !valido));
        menos.disabled = !habilitado || Number(entrada.value) <= pasoCantidadPOS(producto);
        mas.disabled = !habilitado || Number(entrada.value) >= disponible;
        agregar.disabled = !habilitado || !valido;
        agregar.title = habilitado ? 'Agregar al carrito'
            : precioProductoPOS(producto) === null ? mensajePrecioPOS(producto)
            : 'No hay más existencias disponibles para este borrador';
    });
}

function cambiarCantidadTarjeta(id, cambio) {
    const entrada = document.getElementById('cantidad-producto-' + id);
    if (!entrada || entrada.disabled) return;
    const producto = obtenerProductoPOS(id);
    const base = cantidadValidaPOS(producto, entrada.value) ? Number(entrada.value) : Math.min(1, cantidadDisponiblePOS(producto));
    entrada.value = Math.min(cantidadDisponiblePOS(producto), Math.max(pasoCantidadPOS(producto), sumarCantidadPOS(base, cambio)));
    sincronizarTarjetasPOS();
}

function agregarProductoDesdeTarjeta(id) {
    const entrada = document.getElementById('cantidad-producto-' + id);
    if (!entrada || entrada.disabled) return;
    sincronizarTarjetasPOS();
    if (agregarAlCarrito(id, Number(entrada.value))) {
        entrada.value = 1;
        sincronizarTarjetasPOS();
    }
}

// Un clic en la superficie del producto añade una unidad, sin usar el selector.
function manejarClickTarjetaPOS(evento) {
    const tarjeta = evento.target.closest('.producto-card[data-producto-id]');
    if (!tarjeta || !evento.currentTarget.contains(tarjeta)) return;

    // Los controles inferiores mantienen su propia acción. El botón de
    // información abre el detalle sin agregar unidades.
    const control = evento.target.closest('button, input, select, textarea, a, label, .producto-cantidad');
    if (control && !control.matches('.producto-media')) return;

    const producto = obtenerProductoPOS(tarjeta.dataset.productoId);
    if (producto && cantidadDisponiblePOS(producto) > 0) {
        agregarAlCarrito(producto.id, Math.min(1, cantidadDisponiblePOS(producto)));
    }
}

// Un solo listener por catálogo; permanece al cambiar filtros o búsquedas.
function renderizarTarjetasProductos(productos, contenedor) {
    if (!contenedor) return;
    if (!contenedor.dataset.clickRapidoListo) {
        contenedor.addEventListener('click', manejarClickTarjetaPOS);
        contenedor.dataset.clickRapidoListo = 'true';
    }
    if (!productos.length) {
        contenedor.innerHTML = '<div class="col-12 text-center text-muted py-5"><i class="bi bi-search me-2" aria-hidden="true"></i>No encontramos productos con estos filtros.</div>';
        return;
    }

    const tarjetas = productos.map(producto => {
        const id = Number(producto.id);
        if (!Number.isSafeInteger(id) || id <= 0) return '';
        const nombre = escaparPOS(producto.nombre);
        const codigo = escaparPOS(producto.codigo);
        const stock = stockProductoPOS(producto);
        const minimo = producto.stock_minimo === null || producto.stock_minimo === undefined || producto.stock_minimo === '' ? null : Number(producto.stock_minimo);
        const precio = precioProductoPOS(producto);
        const unidad = escaparPOS(producto.unidad_medida || 'und.');
        const bajo = stock !== null && stock > 0 && minimo !== null && Number.isFinite(minimo) && stock <= minimo;
        const clase = stock === null ? 'stock-desconocido' : stock === 0 ? 'sin-stock' : bajo ? 'stock-bajo' : '';
        const textoStock = stock === null ? 'Stock por confirmar'
            : stock === 0 ? 'Agotado'
            : (bajo ? 'Stock bajo: ' : 'Stock: ') + formatearNumero(stock) + ' ' + unidad;
        const textoPrecio = precio === null ? mensajePrecioPOS(producto) : 'Bs. ' + formatearMoneda(precio);

        return [
            '<div class="producto-col">',
            '<article class="producto-card" data-producto-id="' + id + '">',
            '<button type="button" class="producto-media" aria-label="Agregar una unidad de ' + nombre + ' al carrito">',
            '<img alt="' + nombre + '" loading="lazy" decoding="async">',
            '</button>',
            '<button type="button" class="producto-detalle" aria-label="Ver detalle de ' + nombre + '" title="Ver detalle del producto" onclick="verDetallesProducto(' + id + ')"><i class="bi bi-info-circle" aria-hidden="true"></i></button>',
            '<div class="producto-body">',
            '<h3 class="producto-nombre">' + nombre + '</h3>',
            '<p class="producto-codigo">' + codigo + '</p>',
            '<p class="producto-precio">' + textoPrecio + '</p>',
            '<span class="producto-stock ' + clase + '"><i class="bi bi-circle-fill" aria-hidden="true"></i>' + textoStock + '</span>',
            '</div>',
            '<div class="producto-footer">',
            '<div class="producto-cantidad">',
            '<button type="button" data-cambio="-1" aria-label="Disminuir cantidad de ' + nombre + '" onclick="cambiarCantidadTarjeta(' + id + ', -1)">−</button>',
            '<input type="number" min="1" step="1" value="1" id="cantidad-producto-' + id + '" aria-label="Cantidad de ' + nombre + '" onchange="sincronizarTarjetasPOS()">',
            '<button type="button" data-cambio="1" aria-label="Aumentar cantidad de ' + nombre + '" onclick="cambiarCantidadTarjeta(' + id + ', 1)">+</button>',
            '</div>',
            '<button type="button" class="producto-agregar" aria-label="Agregar ' + nombre + ' al carrito" onclick="agregarProductoDesdeTarjeta(' + id + ')"><i class="bi bi-cart3" aria-hidden="true"></i></button>',
            '</div></article></div>'
        ].join('');
    });

    contenedor.innerHTML = tarjetas.join('');
    contenedor.querySelectorAll('.producto-card').forEach(tarjeta => {
        configurarImagenPOS(tarjeta.querySelector('img'), obtenerProductoPOS(tarjeta.dataset.productoId));
    });
    sincronizarTarjetasPOS();
}

// Detalle del producto. Comparte las validaciones del carrito y catálogo.
function actualizarCantidadModal() {
    const modal = document.getElementById('modalDetalleProducto');
    const entrada = document.getElementById('detalle-cantidad-input');
    const producto = obtenerProductoPOS(modal.dataset.productoId);
    const disponible = producto ? cantidadDisponiblePOS(producto) : 0;
    const precioValido = precioProductoPOS(producto) !== null;
    const habilitado = disponible > 0 && precioValido;
    const cantidad = Number(entrada.value);
    const valido = habilitado && cantidadValidaPOS(producto, entrada.value) && cantidad <= disponible;

    configurarEntradaCantidadPOS(entrada, producto);
    entrada.max = disponible;
    entrada.disabled = !habilitado;
    document.getElementById('detalle-menos').disabled = !habilitado || cantidad <= pasoCantidadPOS(producto);
    document.getElementById('detalle-mas').disabled = !habilitado || cantidad >= disponible;
    document.getElementById('btn-detalle-agregar').disabled = !valido;

    const unidad = producto?.unidad_medida || 'und.';
    const estado = document.getElementById('detalle-disponible');
    estado.textContent = !precioValido ? mensajePrecioPOS(producto)
        : stockProductoPOS(producto) === null ? 'Stock por confirmar'
        : disponible > 0 ? 'Disponible para agregar: ' + formatearNumero(disponible) + ' ' + unidad
        : 'No quedan existencias disponibles para este carrito.';
    estado.classList.toggle('sin-disponibilidad', !habilitado);

    const error = document.getElementById('detalle-error');
    error.textContent = habilitado && !valido
        ? 'Ingresa una cantidad válida (paso ' + formatearNumero(pasoCantidadPOS(producto)) + ', máximo ' + formatearNumero(disponible) + ').'
        : '';
    error.hidden = !error.textContent;
    entrada.setAttribute('aria-invalid', String(habilitado && !valido));
    return valido;
}

function ajustarContadorModal(cambio) {
    const modal = document.getElementById('modalDetalleProducto');
    const entrada = document.getElementById('detalle-cantidad-input');
    if (!modal || !entrada || entrada.disabled) return;

    const producto = obtenerProductoPOS(modal.dataset.productoId);
    const disponible = producto ? cantidadDisponiblePOS(producto) : 0;
    const actual = Number(entrada.value);
    const base = cantidadValidaPOS(producto, actual) ? actual : Math.min(1, disponible);
    entrada.value = Math.min(disponible, Math.max(pasoCantidadPOS(producto), sumarCantidadPOS(base, cambio)));
    actualizarCantidadModal();
}

function mostrarCaracteristicasPOS(producto) {
    const bloque = document.getElementById('detalle-caracteristicas');
    const descripcion = document.getElementById('detalle-descripcion');
    const lista = document.getElementById('detalle-atributos');
    const texto = String(producto.descripcion ?? '').trim();
    const atributos = Object.entries(producto.atributos ?? {});

    descripcion.textContent = texto;
    descripcion.hidden = !texto;
    lista.replaceChildren();
    for (const [clave, valor] of atributos) {
        const fila = document.createElement('div');
        fila.className = 'detalle-dato';
        const titulo = document.createElement('dt');
        titulo.textContent = clave.replaceAll('_', ' ');
        const dato = document.createElement('dd');
        dato.textContent = valor;
        fila.append(titulo, dato);
        lista.append(fila);
    }
    lista.hidden = atributos.length === 0;
    bloque.hidden = !texto && atributos.length === 0;
}

function verDetallesProducto(id) {
    const producto = obtenerProductoPOS(id);
    const modal = document.getElementById('modalDetalleProducto');
    if (!producto || !modal) return;

    modal.dataset.productoId = String(producto.id);
    const entrada = document.getElementById('detalle-cantidad-input');
    const precio = precioProductoPOS(producto);
    const stock = stockProductoPOS(producto);
    const unidad = producto.unidad_medida || 'und.';
    entrada.value = precio !== null ? Math.min(1, cantidadDisponiblePOS(producto)) : 0;

    const imagen = document.getElementById('detalle-img');
    imagen.alt = producto.nombre || 'Producto';
    configurarImagenPOS(imagen, producto);
    document.getElementById('detalle-categoria').textContent = producto.categoria?.nombre || 'Sin categoría';
    document.getElementById('detalle-nombre').textContent = producto.nombre || 'Producto';
    document.getElementById('detalle-codigo').textContent = producto.codigo || 'Sin código';
    document.getElementById('detalle-marca').textContent = producto.marca?.nombre || 'Sin marca';
    document.getElementById('detalle-ubicacion').textContent = producto.ubicacion_estante || 'No asignada';
    document.getElementById('detalle-stock').textContent = stock === null ? 'Por confirmar' : formatearNumero(stock) + ' ' + unidad;
    document.getElementById('detalle-precio').textContent = precio === null ? mensajePrecioPOS(producto) : 'Bs. ' + formatearMoneda(precio);

    mostrarCaracteristicasPOS(producto);

    const instancia = bootstrap.Modal.getOrCreateInstance(modal);
    document.getElementById('btn-detalle-agregar').onclick = () => {
        if (!actualizarCantidadModal()) return;
        if (agregarAlCarrito(producto.id, Number(entrada.value))) {
            instancia.hide();
        } else {
            actualizarCantidadModal();
        }
    };

    actualizarCantidadModal();
    instancia.show();
}

// buscador 
function filtrarProductos() {
    const contenedor = document.getElementById('contenedor-productos');

    // Si no estamos en la pestaña del POS o la memoria RAM está vacía, no hacemos nada
    if (!contenedor || !datosProductosGlobal) return;

    // 1. Capturamos lo que el usuario seleccionó o escribió en la pantalla
    const textoBusqueda = normalizarConsulta(document.getElementById('buscar-pos')?.value);
    const categoriaSeleccionada = document.getElementById('filtro-categoria') ? document.getElementById('filtro-categoria').value : '';
    const marcaSeleccionada = document.getElementById('filtro-marca') ? document.getElementById('filtro-marca').value : '';

    // 2. Filtramos el arreglo de la memoria RAM cruzando las 3 condiciones
    const productosFiltrados = datosProductosGlobal.filter(p => {

        // Condición A: ¿El nombre o el código coinciden con lo escrito?
        const campos = [
            p.nombre,
            p.codigo,
            p.marca?.nombre,
            p.descripcion,
            ...Object.entries(p.atributos ?? {}).flat()
        ];

        const textoProducto = normalizarConsulta(campos.filter(Boolean).join(' '));
        const coincideTexto = textoBusqueda.split(/\s+/).every(palabra => textoProducto.includes(palabra));

        // Condición B: ¿Está en la categoría seleccionada? (Si está vacío, pasan todos)
        const coincideCategoria = categoriaSeleccionada === "" ||
            String(p.categoria_id) === categoriaSeleccionada;

        // Condición C: ¿Es de la marca seleccionada? (Si está vacío, pasan todos)
        const coincideMarca = marcaSeleccionada === "" ||
            String(p.marca_id) === marcaSeleccionada;

        // El producto pasa el filtro SOLO si cumple las 3 condiciones al mismo tiempo
        return coincideTexto && coincideCategoria && coincideMarca;
    });

    // 3. Redibujamos las tarjetas en la pantalla usando la misma función que ya tenías
    renderizarTarjetasProductos(productosFiltrados, contenedor);

    const estado = document.getElementById('pos-resultados');
    if (estado) {
        estado.textContent = productosFiltrados.length + ' productos encontrados';
    }
}
