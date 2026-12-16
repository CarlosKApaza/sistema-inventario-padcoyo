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



function renderizarTarjetasProductos(productos, contenedor) {
    contenedor.innerHTML = '';
    if (!productos.length) { contenedor.innerHTML = '<p class="text-muted p-3">No encontramos productos.</p>'; return; }
    const tarjetas = productos.map(p => {
        let imgUrl = p.imagen ? `/storage/${p.imagen}` : '/img/sin-foto.png';

        // Limpiamos las comillas solo para el texto oculto de la imagen (por ultra seguridad)
        const nombreSeguro = (p.nombre || '').replace(/"/g, '&quot;').replace(/'/g, '&#39;');

        const tarjetaHTML = `
    <div class="col-lg-3 col-md-4 col-sm-6">
        <div class="card h-100 border-0 shadow-sm producto-card">
            <img src="${imgUrl}" class="card-img-top object-fit-cover" style="height: 100px; cursor: pointer;" alt="${nombreSeguro}" onclick="verDetallesProducto(${p.id})">
            <div class="card-body text-center p-2">
                <h6 class="fw-bold mb-1" style="font-size: 0.85rem;">${p.nombre}</h6> 
                <p class="text-muted small mb-1" style="font-size: 0.75rem;">Cod: ${p.codigo}</p>
                <p class="fw-bold text-primary mb-2">Bs. ${p.precio_venta}</p>
                
                <button onclick="agregarAlCarrito(${p.id})" class="btn btn-sm btn-outline-dark w-100 rounded-pill fw-semibold" style="font-size: 0.8rem;">
                    <i class="bi bi-plus"></i> Agregar
                </button>
            </div>
        </div>
    </div>`;
        return tarjetaHTML;
    });

    contenedor.innerHTML = tarjetas.join('');
}


// Funciones para controlar el número interno del modal
function ajustarContadorModal(valor) {
    const input = document.getElementById('detalle-cantidad-input');
    let actual = parseInt(input.value) || 1;
    actual += valor;
    if (actual < 1) actual = 1;
    input.value = actual;
}


function verDetallesProducto(id) {
    const p = datosProductosGlobal.find(prod => prod.id === id);
    if (!p) return;

    // Reseteamos el contador del modal siempre a 1 al abrirlo
    document.getElementById('detalle-cantidad-input').value = 1;

    document.getElementById('detalle-img').src = p.imagen ? `/storage/${p.imagen}` : '/img/sin-foto.png';
    document.getElementById('detalle-categoria').textContent = p.categoria ? p.categoria.nombre : 'S/C';
    document.getElementById('detalle-nombre').textContent = p.nombre;
    document.getElementById('detalle-codigo').textContent = p.codigo;
    document.getElementById('detalle-marca').textContent = p.marca ? p.marca.nombre : 'S/M';
    document.getElementById('detalle-ubicacion').textContent = p.ubicacion_estante || 'No asignada';
    document.getElementById('detalle-stock').textContent = p.stock_actual;
    document.getElementById('detalle-precio').textContent = `Bs. ${p.precio_venta}`;

    const btnAgregar = document.getElementById('btn-detalle-agregar');

    // Obtenemos de forma segura la instancia real del modal en el DOM actual
    const modalElement = document.getElementById('modalDetalleProducto');
    const modalInstance = bootstrap.Modal.getOrCreateInstance(modalElement);

    btnAgregar.onclick = () => {
        const cantidadAñadir = parseInt(document.getElementById('detalle-cantidad-input').value) || 1;

        // for (let i = 0; i < cantidadAñadir; i++) {
        //     agregarAlCarrito(p.id, p.nombre, p.precio_venta, p.codigo);
        // }

        agregarAlCarrito(p.id, cantidadAñadir);
        modalInstance.hide(); // Cerramos usando la instancia fresca
    };

    modalInstance.show(); // Mostramos la instancia fresca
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
            p.descripcion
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
