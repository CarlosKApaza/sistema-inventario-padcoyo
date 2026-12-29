function cargarInventario() {
    const tbody = document.getElementById('tabla-inventario-body');
    if (!tbody) return;
    inicializarFiltrosInventario();

    // MAGIA DE CACHÉ: Si ya tenemos los productos en memoria RAM, ¡los pintamos al instante!
    if (datosProductosGlobal) {
        filtrarInventarioContexto();
        return; // Salimos para no molestar a Laravel
    }

    // Si la memoria está vacía, vamos a Laravel por el JSON
    fetch('/api/productos')
        .then(response => {if(!response.ok)throw new Error('HTTP '+response.status);return response.json();})
        .then(productos => {
            datosProductosGlobal = productos; // Guardamos en memoria para la próxima
            if(tbody.isConnected)filtrarInventarioContexto();
        })
        .catch(error => {
            console.error("Error:", error);
            tbody.innerHTML = `<tr><td colspan="9" class="text-center text-danger py-4">Error al cargar el inventario.</td></tr>`;
        });
}


// No convertir NULL ni una celda vacía en cero.
function numeroInventario(valor) {
    if (valor === null || valor === undefined || String(valor).trim() === '') return null;
    const numero = Number(valor);
    return Number.isFinite(numero) && numero >= 0 ? numero : null;
}

function precioInventario(valor) {
    const numero = numeroInventario(valor);
    return numero === null ? 'Por confirmar' : 'Bs. ' + numero.toFixed(2);
}

function estadoStockInventario(producto) {
    const stock = numeroInventario(producto.stock_actual);
    const minimo = numeroInventario(producto.stock_minimo);
    if (stock === null) return {clase: 'bg-secondary', texto: 'Por inventariar'};
    if (stock === 0) return {clase: 'bg-danger', texto: '0'};
    if (minimo !== null && stock <= minimo) return {clase: 'bg-warning text-dark', texto: String(stock)};
    return {clase: minimo === null ? 'bg-secondary' : 'bg-success', texto: String(stock)};
}

// Función auxiliar para pintar las filas (la separamos para que sea limpio)
function renderizarTablaInventario(productos, tbody) {
    tbody.replaceChildren();
    const fragmento = document.createDocumentFragment();
    for (const p of productos) {
        const fila = document.createElement('tr');
        const producto = document.createElement('td');
        const grupo = document.createElement('div');
        grupo.className = 'inv-product';
        const img = document.createElement('img');
        img.className = 'inv-thumb';
        img.alt = '';
        img.loading = 'lazy';
        configurarImagenPOS(img, p);
        const texto = document.createElement('div');
        texto.className = 'inv-product-text';
        const nombre = document.createElement('span');
        nombre.className = 'inv-product-name';
        nombre.textContent = p.nombre;
        nombre.title = p.nombre;
        const codigo = document.createElement('small');
        codigo.className = 'inv-code';
        codigo.textContent = p.codigo;
        codigo.title = p.codigo;
        texto.append(nombre, codigo);
        grupo.append(img, texto);
        producto.append(grupo);
        fila.append(producto);
        for (const valor of [p.unidad_medida, p.categoria?.nombre, p.marca?.nombre, resumenUbicacionesProducto(p),
            numeroInventario(p.precio_compra) === null ? '—' : Number(p.precio_compra).toFixed(2),
            numeroInventario(p.precio_venta) === null ? '—' : Number(p.precio_venta).toFixed(2)]) {
            const td = document.createElement('td');
            td.textContent = valor ?? '—';
            td.title = td.textContent;
            fila.append(td);
        }
        const stock = document.createElement('td');
        const estado = estadoStockInventario(p);
        const etiqueta = document.createElement('span');
        etiqueta.className = 'inv-stock ' + estado.clase;
        etiqueta.textContent = estado.texto;
        stock.title = estado.texto;
        stock.append(etiqueta);
        fila.append(stock);
        const acciones = document.createElement('td');
        acciones.className = 'inv-actions';
        for (const [icono, label, accion] of [['eye','Ver detalle',verDetalleInventario],['pencil','Editar',editarProducto],['trash','Eliminar',eliminarProducto]]) {
            const boton = document.createElement('button');
            boton.type = 'button';
            boton.className = 'inv-icon-button';
            boton.title = label;
            boton.setAttribute('aria-label', label + ' ' + p.nombre);
            boton.innerHTML = '<i class="bi bi-' + icono + '" aria-hidden="true"></i>';
            boton.onclick = () => accion(p.id);
            acciones.append(boton);
        }
        fila.append(acciones);
        fragmento.append(fila);
    }
    tbody.append(fragmento);
}

function abrirModalProducto() {
    document.getElementById('formProducto').reset();
    document.getElementById('producto_id').value = '';
    document.getElementById('unidad_medida').required=true;
    limpiarUnidadLegadaProducto();
    prepararCatalogosActivosProducto();
    filtrarCategoriasProducto();
    cargarFilasAtributosProducto(null);
    prepararUbicacionesProducto(null);
    ajustarPasoStockInventario();

    // Resetea la vista previa a la imagen por defecto
    prepararFotoProducto({});
    cerrarAltaCatalogo();

    document.getElementById('modalProductoLabel').textContent = 'Nuevo producto';

    // Cambiado por la instancia en vivo
    const modalInstance = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalProducto'));
    document.querySelector('#modalProducto .modal-body').scrollTop = 0;
    modalInstance.show();
}


// funcion para guardar el productos en invetario
function guardarProducto(e) {
    e.preventDefault();

    const form = document.getElementById('formProducto');
    ajustarPasoStockInventario();
    const editando=Boolean(document.getElementById('producto_id').value);
    if (!editando && document.getElementById('familia_producto').value && !document.getElementById('categoria_id').value) {
        alert('Selecciona o crea una categoría para conservar la familia elegida.');
        return;
    }
    if (!document.getElementById('alta-catalogo').hidden) {
        alert('Termina o cierra la creación rápida de catálogo antes de guardar.');
        return;
    }
    if (!form.reportValidity()) return;
    const formData = new FormData(form);
    if(editando)formData.set('familia_pendiente_id',document.getElementById('categoria_id').value?'':document.getElementById('familia_producto').value);
    try {
        formData.set('atributos', serializarAtributosProducto());
        serializarUbicacionesProducto(formData);
    } catch (error) {
        alert(error.message);
        return;
    }
    const idProducto = document.getElementById('producto_id').value;

    let url = '/api/productos';
    if (idProducto !== "") {
        url = `/api/productos/${idProducto}`;
        formData.append('_method', 'PUT');
    }

    const btnGuardar = form.querySelector('button[type="submit"]');
    const textoOriginal = btnGuardar.innerHTML;
    btnGuardar.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Procesando...';
    btnGuardar.disabled = true;

    fetch(url, {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'ok') {
                alert(data.mensaje);

                datosProductosGlobal = null;

                const modalInstance = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalProducto'));
                modalInstance.hide(); // Ocultamos de forma segura

                cargarInventario();
            } else {
                alert(data.mensaje);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Hubo un error con el servidor.');
        })
        .finally(() => {
            btnGuardar.innerHTML = textoOriginal;
            btnGuardar.disabled = false;
        });
}


function editarProducto(id) {
    document.getElementById('formProducto').reset();
    // 1. Solicitamos los datos del producto específico a la API
    fetch(`/api/productos/${id}`)
        .then(response => {
            if (!response.ok) throw new Error("Error al obtener los datos del producto");
            return response.json();
        })
        .then(p => {
            // 2. Rellenamos los campos del modal automáticamente
            document.getElementById('producto_id').value = p.id;
            // Pon esto junto a los otros document.getElementById de editarProducto
            prepararFotoProducto(p);
            cerrarAltaCatalogo();
            document.getElementById('nombre').value = p.nombre;
            document.getElementById('codigo').value = p.codigo;
            document.getElementById('descripcion').value = p.descripcion ?? '';
            cargarFilasAtributosProducto(p.atributos);
            // 🔥 AQUÍ RELLENAMOS LA UNIDAD DE MEDIDA AL EDITAR
            const unidad = document.getElementById('unidad_medida');
            limpiarUnidadLegadaProducto();
            const textoUnidad = p.unidad_medida;
            unidad.required=textoUnidad!==null;
            if (textoUnidad && ![...unidad.options].some(o => o.value === textoUnidad)) {
                const opcion = new Option(textoUnidad + ' (legado)', textoUnidad);
                opcion.dataset.legada = 'true';
                opcion.dataset.decimales = String(p.unidad_normalizada?.decimales ?? 0);
                unidad.add(opcion);
            }
            prepararCatalogosActivosProducto(p);
            unidad.value = textoUnidad || '';
            ajustarPasoStockInventario();
            const categoria = document.getElementById('categoria_id');
            const opcionCategoria = [...categoria.options].find(o => o.value === String(p.categoria_id));
            document.getElementById('familia_producto').value = opcionCategoria?.dataset.familia ?? String(p.familia_pendiente_id ?? '');
            filtrarCategoriasProducto(String(p.categoria_id ?? ''));
            document.getElementById('marca_id').value = p.marca_id || '';
            document.getElementById('precio_compra').value = p.precio_compra ?? '';
            document.getElementById('precio_venta').value = p.precio_venta ?? '';
            document.getElementById('stock_actual').value = p.stock_actual ?? '';
            document.getElementById('stock_minimo').value = p.stock_minimo ?? '';
            document.getElementById('ubicacion_estante').value = p.ubicacion_estante || '';
            prepararUbicacionesProducto(p);
            ajustarPasoStockInventario();

            // 3. Cambiamos el título del modal para avisar que es edición
            document.getElementById('modalProductoLabel').textContent = 'Editar producto';

            // Cambiado por la instancia en vivo
            const modalInstance = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalProducto'));
            document.querySelector('#modalProducto .modal-body').scrollTop = 0;
            modalInstance.show();
        })
        .catch(error => {
            console.error("Error:", error);
            alert("No se pudieron cargar los datos para editar.");
        });
}



function eliminarProducto(id) {
    if (confirm("¿Estás seguro de eliminar este producto por completo del inventario?")) {
        fetch(`/api/productos/${id}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json'
            }
        })
            .then(response => response.json())
            .then(data => {
                alert(data.mensaje);
                datosProductosGlobal = null;
                cargarInventario(); // Redibuja la tabla con los datos frescos de Laravel
            })
            .catch(error => {
                console.error("Error:", error);
                alert("Hubo un problema al intentar eliminar el producto.");
            });
    }
}


// La selección de archivo es provisional hasta guardar. Deshacer conserva la foto guardada.
let fotoProductoOriginal = {};
let revisionFotoProducto = 0;

function prepararFotoProducto(producto) {
    fotoProductoOriginal = producto;
    descartarFotoProducto();
}

function descartarFotoProducto() {
    revisionFotoProducto++;
    const input = document.getElementById('imagen');
    input.value = '';
    configurarImagenPOS(document.getElementById('vista-previa-img'), fotoProductoOriginal);
    document.getElementById('inv-photo-action').textContent = fotoProductoOriginal.imagen ? 'Cambiar fotografía' : 'Subir fotografía';
    document.getElementById('inv-photo-filename').textContent = fotoProductoOriginal.imagen ? 'Fotografía guardada' : '';
    document.getElementById('inv-photo-reset').hidden = true;
    document.getElementById('inv-photo-error').textContent = '';
}

function validarFotoProducto(archivo) {
    if (!archivo) return '';
    if (!['image/jpeg','image/png','image/webp'].includes(archivo.type)) return 'Selecciona una imagen JPG, PNG o WEBP.';
    if (archivo.size > 5 * 1024 * 1024) return 'La fotografía no debe superar 5 MB.';
    return '';
}

function mostrarVistaPrevia(input) {
    const archivo = input.files?.[0];
    const error = validarFotoProducto(archivo);
    if (!archivo || error) {
        descartarFotoProducto();
        document.getElementById('inv-photo-error').textContent = error;
        return;
    }
    const revision = ++revisionFotoProducto;
    document.getElementById('inv-photo-action').textContent = 'Cambiar fotografía';
    document.getElementById('inv-photo-filename').textContent = archivo.name;
    document.getElementById('inv-photo-reset').hidden = false;
    document.getElementById('inv-photo-error').textContent = '';
    const reader = new FileReader();
    reader.onload = () => {
        if (revision !== revisionFotoProducto || !input.isConnected) return;
        document.getElementById('vista-previa-img').src = reader.result;
    };
    reader.onerror = () => {
        if (revision !== revisionFotoProducto || !input.isConnected) return;
        descartarFotoProducto();
        document.getElementById('inv-photo-error').textContent = 'No se pudo leer la fotografía.';
    };
    reader.readAsDataURL(archivo);
}

// Los filtros consultan referencias reales, no interpretan texto legado como un depósito.
function estadoFiltroStockInventario(p) {
    const cantidad = numeroInventario(p.stock_actual);
    const minimo = numeroInventario(p.stock_minimo);
    if (cantidad === null) return 'pendiente';
    if (cantidad === 0) return 'agotado';
    if (minimo !== null && cantidad <= minimo) return 'bajo';
    return 'disponible';
}

function coincideFiltrosInventario(p, consulta, filtros) {
    const texto = normalizarConsulta([
        p.nombre, p.codigo, p.marca?.nombre, p.categoria?.nombre, p.descripcion,
        p.ubicacion_estante,
        ...(p.existencias ?? []).flatMap(e => [e.deposito?.nombre, e.ubicacion_estante]),
        ...Object.entries(p.atributos ?? {}).flat()
    ].filter(Boolean).join(' '));
    const ubicaciones = (p.existencias ?? []).map(e => String(e.deposito_id));
    if (!ubicaciones.length) ubicaciones.push('sin_registro');
    const valores = {
        familia: [String(p.categoria?.familia_id ?? p.familia_pendiente_id ?? 'sin_registro')],
        categoria: [String(p.categoria_id ?? 'sin_registro')],
        marca: [String(p.marca_id ?? 'sin_registro')],
        ubicacion: ubicaciones,
        stock: [estadoFiltroStockInventario(p)]
    };
    return normalizarConsulta(consulta).split(/\s+/).every(palabra => texto.includes(palabra))
        && Object.entries(valores).every(([grupo, opciones]) =>
            !filtros[grupo]?.length || opciones.some(v => filtros[grupo].includes(v)));
}

function leerFiltrosInventario() {
    const filtros = {familia:[],categoria:[],marca:[],ubicacion:[],stock:[]};
    document.querySelectorAll('#inv-sidebar [data-inv-filter]:checked').forEach(input => {
        filtros[input.dataset.invFilter].push(input.value);
    });
    return filtros;
}

// Indicadores globales: no se reducen al filtrar ni al cambiar de página.
function calcularResumenInventario(productos) {
    const resumen = {productos:productos.length,bajo:0,agotado:0,pendiente:0};
    for (const p of productos) {
        const estado = estadoFiltroStockInventario(p);
        if (estado !== 'disponible') resumen[estado]++;
    }
    return resumen;
}

function actualizarResumenInventario(productos) {
    const resumen = calcularResumenInventario(productos);
    for (const [clave, valor] of Object.entries(resumen)) {
        const nodo = document.getElementById('inv-total-'+clave);
        if (nodo) nodo.textContent = new Intl.NumberFormat('es-BO').format(valor);
    }
}

// La paginación se aplica después de buscar y filtrar el catálogo completo.
function paginarInventario(productos, pagina, tamano) {
    const limite = [10,25,50].includes(Number(tamano)) ? Number(tamano) : 25;
    const paginas = Math.max(1, Math.ceil(productos.length / limite));
    const actual = Math.min(paginas, Math.max(1, Math.floor(Number(pagina) || 1)));
    const inicio = (actual - 1) * limite;
    return {pagina:actual,paginas,desde:productos.length ? inicio + 1 : 0,
        hasta:Math.min(inicio + limite, productos.length), filas:productos.slice(inicio,inicio+limite)};
}

function filtrarInventarioContexto(reiniciar = false) {
    const tbody = document.getElementById('tabla-inventario-body');
    const area = document.getElementById('inv-workspace');
    if (!tbody || !area || !datosProductosGlobal) return;
    actualizarResumenInventario(datosProductosGlobal);
    const consulta = document.getElementById('buscar-inventario')?.value ?? '';
    const filtros = leerFiltrosInventario();
    const filtrados = datosProductosGlobal.filter(p => coincideFiltrosInventario(p, consulta, filtros));
    const pagina = paginarInventario(filtrados, reiniciar === true ? 1 : area.dataset.pagina,
        document.getElementById('inv-tamano-pagina').value);
    area.dataset.pagina = String(pagina.pagina);
    if (reiniciar === true) area.querySelector('.inv-table-wrap').scrollTop = 0;
    renderizarTablaInventario(pagina.filas, tbody);
    if (!filtrados.length) tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">No encontramos productos.</td></tr>';
    document.getElementById('inv-resultados').textContent = pagina.desde + '–' + pagina.hasta + ' de ' + filtrados.length + ' productos';
    renderizarPaginasInventario(area, pagina);
}

function renderizarPaginasInventario(area, datos) {
    const nav = document.getElementById('inv-paginas');
    nav.replaceChildren();
    function boton(texto, destino, etiqueta, deshabilitado = false, actual = false) {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'inv-page-button';
        b.textContent = texto;
        b.setAttribute('aria-label', etiqueta);
        b.disabled = deshabilitado;
        if (actual) b.setAttribute('aria-current', 'page');
        b.onclick = () => {
            area.dataset.pagina = String(destino);
            area.querySelector('.inv-table-wrap').scrollTop = 0;
            filtrarInventarioContexto();
        };
        nav.append(b);
    }
    const {pagina,paginas} = datos;
    boton('«',1,'Primera página',pagina===1);
    boton('‹',pagina-1,'Página anterior',pagina===1);
    const inicio = Math.max(1,Math.min(pagina-2,paginas-4));
    for (let n=inicio;n<=Math.min(paginas,inicio+4);n++) {
        boton(String(n),n,'Página '+n,false,n===pagina);
    }
    boton('›',pagina+1,'Página siguiente',pagina===paginas);
    boton('»',paginas,'Última página',pagina===paginas);
}

// Mantener las altas rápidas disponibles sin recargar la página.
function sincronizarOpcionesFiltroInventario(panel) {
    for (const [grupo, id] of [['familia','familia_producto'],['categoria','categoria_id'],['marca','marca_id']]) {
        const lista = panel.querySelector('[data-inv-filter-container="'+grupo+'"] .inv-filter-list');
        const opciones = [...document.getElementById(id).options].filter(o => o.value);
        const porId = new Map([...lista.querySelectorAll('[data-inv-filter-group]')].map(l => [l.querySelector('input').value,l]));
        for (const opcion of opciones) {
            const existente = porId.get(opcion.value);
            if (existente) {
                existente.querySelector('span').textContent = opcion.textContent;
                continue;
            }
            const label = document.createElement('label');
            label.className = 'inv-filter-option';
            label.dataset.invFilterGroup = grupo;
            const input = document.createElement('input');
            input.type = 'checkbox';
            input.value = opcion.value;
            input.dataset.invFilter = grupo;
            const texto = document.createElement('span');
            texto.textContent = opcion.textContent;
            label.append(input,texto);
            lista.insertBefore(label, porId.get('sin_registro') ?? null);
        }
    }
}

function inicializarFiltrosInventario() {
    const panel = document.getElementById('inv-sidebar');
    const area = document.getElementById('inv-workspace');
    const boton = document.getElementById('inv-toggle-filtros');
    if (!panel || !area || !boton) return;
    sincronizarOpcionesFiltroInventario(panel);
    if (panel.dataset.controlesListos) return;
    panel.dataset.controlesListos = 'true';
    const limpiar = panel.querySelector('#inv-limpiar-filtros');
    const grupos = [...panel.querySelectorAll('[data-inv-filter-container]')];

    function actualizarResumen() {
        const filtros = leerFiltrosInventario();
        const total = Object.values(filtros).reduce((n,v)=>n+v.length,0);
        panel.querySelector('#inv-filtros-resumen').textContent = total ? String(total) : '';
        boton.classList.toggle('has-filter',total > 0);
        limpiar.disabled = !total;
        for (const grupo of grupos) {
            const elegidos = [...grupo.querySelectorAll('[data-inv-filter]:checked')];
            grupo.querySelector('[data-inv-filter-caption]').textContent = elegidos.length === 1
                ? elegidos[0].closest('label').querySelector('span').textContent
                : elegidos.length ? elegidos.length + ' seleccionados' : 'Todas';
        }
    }
    function aplicar() {
        actualizarResumen();
        area.querySelector('.inv-table-wrap').scrollTop = 0;
        filtrarInventarioContexto(true);
    }
    function buscarOpciones(input) {
        const q = normalizarConsulta(input.value);
        input.closest('.inv-filter-list').querySelectorAll('[data-inv-filter-group]').forEach(opcion => {
            opcion.hidden = !normalizarConsulta(opcion.textContent).includes(q);
        });
    }

    function mostrarPanel(visible) {
        area.classList.toggle('inv-sidebar-collapsed',!visible);
        panel.hidden = !visible;
        boton.setAttribute('aria-expanded',String(visible));
    }
    mostrarPanel(!matchMedia('(max-width: 767px)').matches);
    boton.addEventListener('click', () => mostrarPanel(panel.hidden));
    panel.addEventListener('change', e => { if (e.target.matches('[data-inv-filter]')) aplicar(); });
    panel.addEventListener('input', e => { if(e.target.matches('[data-inv-filter-query]')) buscarOpciones(e.target); });
    for (const grupo of grupos) grupo.addEventListener('toggle', () => {
        if (grupo.open) {
            for (const otro of grupos) if (otro !== grupo) otro.open = false;
        }
    });
    limpiar.addEventListener('click', () => {
        panel.querySelectorAll('[data-inv-filter]').forEach(input=>input.checked=false);
        panel.querySelectorAll('[data-inv-filter-query]').forEach(input=>{input.value='';buscarOpciones(input);});
        grupos.forEach(grupo=>grupo.open=false);
        aplicar();
    });
    document.getElementById('inv-tamano-pagina').addEventListener('change', aplicar);
    actualizarResumen();
}

// Los campos de stock admiten fracciones solo en las unidades de medida divisibles.
function ajustarPasoStockInventario() {
    const unidad = document.getElementById('unidad_medida');
    if (!unidad) return;
    const decimales = Number(unidad.selectedOptions[0]?.dataset.decimales ?? 0);
    const paso = String([0, 1, 2, 3].includes(decimales) ? 10 ** -decimales : 1);
    document.querySelectorAll('[data-location-stock]').forEach(entrada => { entrada.step = paso; });
    for (const id of ['stock_actual', 'stock_minimo']) {
        const entrada = document.getElementById(id);
        if (entrada) { entrada.step = paso; entrada.min = '0'; }
    }
    actualizarConfirmacionExistencias();
}


// Selección dependiente: familia solo filtra categorías; no duplica la FK del producto.
function prepararCatalogosActivosProducto(p = {}) {
    const permitidos = {familia_producto:p.categoria?.familia_id ?? p.familia_pendiente_id ?? '',categoria_id:p.categoria_id ?? '',
        marca_id:p.marca_id ?? '',unidad_medida:p.unidad_medida ?? ''};
    for (const [id,valor] of Object.entries(permitidos)) {
        const selector = document.getElementById(id);
        if (!selector) continue;
        // show() no trae categoría anidada: derivar familia desde opción existente.
        const actual = id === 'familia_producto'
            ? document.querySelector('#categoria_id option[value="'+Number(p.categoria_id)+'"]')?.dataset.familia ?? valor : valor;
        selector.dataset.catalogoActual = String(actual);
        for (const opcion of selector.querySelectorAll('[data-inactivo]')) {
            opcion.disabled = opcion.hidden = opcion.value !== String(actual);
        }
    }
}

function filtrarCategoriasProducto(seleccion = '') {
    const familia = document.getElementById('familia_producto');
    const categoria = document.getElementById('categoria_id');
    if (!familia || !categoria) return;
    for (const opcion of categoria.options) {
        const visible = opcion.value === '' || (opcion.dataset.familia === familia.value
            && (!opcion.dataset.inactivo || opcion.value === categoria.dataset.catalogoActual));
        opcion.hidden = !visible;
        opcion.disabled = !visible;
    }
    categoria.required = Boolean(familia.value) && !document.getElementById('producto_id').value;
    categoria.value = [...categoria.options].some(o => o.value === seleccion && !o.disabled) ? seleccion : '';
}

function limpiarUnidadLegadaProducto() {
    document.getElementById('unidad_medida')?.querySelectorAll('[data-legada]').forEach(o => o.remove());
}

function normalizarClaveAtributoProducto(clave) {
    return String(clave).trim().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .toLowerCase().replace(/\s+/g, '_');
}

function prepararAtributosProducto(pares) {
    const usados = new Set();
    const resultado = [];
    for (const [entrada, dato] of pares) {
        const clave = normalizarClaveAtributoProducto(entrada);
        const valor = String(dato).trim();
        if (!clave && !valor) continue;
        if (!/^[a-z][a-z0-9_]{0,59}$/.test(clave)) {
            throw new Error('Usa una clave válida (letras, números y guiones bajos).');
        }
        if (!valor || [...valor].length > 200 || /[;\x00-\x1F\x7F]/.test(valor)) {
            throw new Error('El atributo ' + clave + ' necesita un valor válido, sin punto y coma ni saltos de línea.');
        }
        if (usados.has(clave)) throw new Error('Atributo duplicado: ' + clave);
        usados.add(clave);
        resultado.push(clave + '=' + valor);
    }
    if (resultado.length > 40) throw new Error('Máximo 40 atributos por producto.');
    return resultado.join('; ');
}

function agregarFilaAtributoProducto(clave = '', valor = '') {
    const contenedor = document.getElementById('filas-atributos-producto');
    if (!contenedor || contenedor.children.length >= 40) return;
    const fila = document.createElement('div');
    fila.className = 'input-group';
    fila.innerHTML = '<input type="text" class="form-control" data-atributo-clave maxlength="60" placeholder="Atributo" aria-label="Nombre del atributo">' +
        '<input type="text" class="form-control" data-atributo-valor maxlength="200" placeholder="Valor" aria-label="Valor del atributo">' +
        '<button type="button" class="btn btn-outline-danger" aria-label="Eliminar atributo"><i class="bi bi-trash" aria-hidden="true"></i></button>';
    fila.querySelector('[data-atributo-clave]').value = clave;
    fila.querySelector('[data-atributo-valor]').value = valor;
    fila.querySelector('button').onclick = () => {
        fila.remove();
        document.getElementById('agregar-atributo-producto').disabled = false;
    };
    contenedor.append(fila);
    document.getElementById('agregar-atributo-producto').disabled = contenedor.children.length >= 40;
}

function cargarFilasAtributosProducto(atributos) {
    const contenedor = document.getElementById('filas-atributos-producto');
    if (!contenedor) return;
    contenedor.replaceChildren();
    document.getElementById('agregar-atributo-producto').disabled = false;
    for (const [clave, valor] of Object.entries(atributos ?? {})) agregarFilaAtributoProducto(clave, valor);
}

function serializarAtributosProducto() {
    const filas = document.querySelectorAll('#filas-atributos-producto > div');
    return prepararAtributosProducto([...filas].map(fila => [
        fila.querySelector('[data-atributo-clave]').value,
        fila.querySelector('[data-atributo-valor]').value
    ]));
}


let tipoAltaCatalogo = null;
let secuenciaAltaCatalogo = 0;

function cerrarAltaCatalogo() {
    secuenciaAltaCatalogo++;
    tipoAltaCatalogo = null;
    const panel = document.getElementById('alta-catalogo');
    if (panel) panel.hidden = true;
}

function abrirAltaCatalogo(tipo) {
    const familia = document.getElementById('familia_producto');
    if (tipo === 'categoria' && !familia.value) {
        alert('Selecciona o crea primero una familia.');
        return;
    }
    secuenciaAltaCatalogo++;
    tipoAltaCatalogo = tipo;
    const nombres = {familia:'familia', categoria:'categoría', marca:'marca', unidad:'unidad de medida'};
    document.getElementById('alta-titulo').textContent = 'Nueva ' + nombres[tipo];
    document.getElementById('alta-contexto').textContent = tipo === 'categoria'
        ? 'Familia: ' + familia.selectedOptions[0].textContent : '';
    document.getElementById('alta-unidad').hidden = tipo !== 'unidad';
    document.getElementById('alta-nombre').value = '';
    document.getElementById('alta-codigo').value = '';
    document.getElementById('alta-decimales').value = '0';
    document.getElementById('alta-error').textContent = '';
    document.getElementById('alta-guardar').disabled = false;
    document.getElementById('alta-catalogo').hidden = false;
    document.getElementById('alta-nombre').focus();
}

async function guardarAltaCatalogo() {
    const tipo = tipoAltaCatalogo;
    if (!tipo) return;
    const secuencia = secuenciaAltaCatalogo;
    const familia = document.getElementById('familia_producto');
    const datos = {nombre: document.getElementById('alta-nombre').value.trim()};
    const error = document.getElementById('alta-error');
    const boton = document.getElementById('alta-guardar');
    if (!datos.nombre) { error.textContent = 'Escribe un nombre.'; return; }
    if (tipo === 'categoria') datos.familia_id = familia.value;
    if (tipo === 'unidad') {
        datos.codigo = document.getElementById('alta-codigo').value.trim().toUpperCase();
        datos.decimales = Number(document.getElementById('alta-decimales').value);
    }
    const enviar = async () => {
        const res = await fetch('/api/catalogos/' + tipo, {
            method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json'},
            body:JSON.stringify(datos)
        });
        return [res, await res.json()];
    };
    boton.disabled = true;
    error.textContent = '';
    try {
        let [res, cuerpo] = await enviar();
        if (secuencia !== secuenciaAltaCatalogo) return;
        if (res.status === 409 && cuerpo.categoria_legada) {
            if (!confirm(cuerpo.message + ' Productos asociados: ' + cuerpo.productos + '. ¿Confirmar vinculación?')) return;
            datos.vincular_legada = true;
            [res, cuerpo] = await enviar();
        }
        if (secuencia !== secuenciaAltaCatalogo) return;
        if (!res.ok) throw new Error(res.status === 403 ? 'Alta rápida disponible solo desde la computadora local hasta implementar permisos.' : cuerpo.message || 'No se pudo crear.');
        const registro = cuerpo.registro;
        const ids = {familia:'familia_producto', categoria:'categoria_id', marca:'marca_id', unidad:'unidad_medida'};
        const selector = document.getElementById(ids[tipo]);
        const valor = String(tipo === 'unidad' ? registro.codigo : registro.id);
        let opcion = [...selector.options].find(o => o.value === valor);
        if (!opcion) { opcion = new Option('', valor); selector.add(opcion); }
        opcion.textContent = tipo === 'unidad' ? registro.nombre + ' (' + registro.codigo + ')' : registro.nombre;
        if (tipo === 'categoria') {
            opcion.dataset.familia = String(registro.familia_id);
            familia.value = String(registro.familia_id);
            filtrarCategoriasProducto(valor);
        } else {
            selector.value = valor;
            if (tipo === 'familia') filtrarCategoriasProducto();
            if (tipo === 'unidad') {
                opcion.dataset.decimales = String(registro.decimales);
                ajustarPasoStockInventario();
            }
        }
        datosProductosGlobal = null;
        cerrarAltaCatalogo();
        // La vinculación de una categoría puede reclasificar productos ya existentes.
        cargarInventario();
    } catch (e) {
        if (secuencia === secuenciaAltaCatalogo) error.textContent = e.message;
    } finally {
        if (secuencia === secuenciaAltaCatalogo) boton.disabled = false;
    }
}


function resumenUbicacionesProducto(p) {
    if (!p.existencias?.length) return p.ubicacion_estante || '—';
    return p.existencias.map(e => e.deposito?.nombre ?? 'Ubicación').join(' · ');
}

function prepararUbicacionesProducto(p) {
    const nuevo = !p;
    const filas = p?.existencias ?? [];
    const gestionado = filas.length > 0;
    const contenedor = document.getElementById('inv-location-rows');
    contenedor.replaceChildren();
    for (const [id, input] of [['inv-stock-legado','stock_actual'], ['inv-estante-legado','ubicacion_estante']]) {
        document.getElementById(id).hidden = nuevo || gestionado;
        document.getElementById(input).disabled = nuevo || gestionado;
    }
    document.getElementById('inv-location-panel').hidden = !nuevo && !gestionado;
    document.getElementById('inv-location-add').hidden = !nuevo;
    document.getElementById('inv-location-confirm').hidden = !nuevo;
    document.getElementById('inv-conteo-completo').checked = false;
    document.getElementById('inv-conteo-completo').disabled = true;
    document.getElementById('inv-location-note').textContent = nuevo
        ? 'Completa las cantidades de las ubicaciones registradas para confirmar el inventario.'
        : 'Existencias registradas. Los cambios se realizarán mediante conciliación o movimientos.';
    if (nuevo) agregarUbicacionProducto();
    else for (const fila of filas) agregarUbicacionProducto(fila, true);
}

function agregarUbicacionProducto(datos = {}, lectura = false) {
    const contenedor = document.getElementById('inv-location-rows');
    const plantilla = document.getElementById('inv-location-template');
    if (!lectura && contenedor.children.length >= plantilla.content.querySelector('select').options.length - 1) return;
    const fila = plantilla.content.firstElementChild.cloneNode(true);
    const deposito = fila.querySelector('[data-location-depot]');
    const cantidad = fila.querySelector('[data-location-stock]');
    const estante = fila.querySelector('[data-location-shelf]');
    if (lectura && ![...deposito.options].some(o => o.value === String(datos.deposito_id))) {
        deposito.add(new Option(datos.deposito?.nombre ?? 'Ubicación inactiva', datos.deposito_id));
    }
    deposito.value = String(datos.deposito_id ?? '');
    cantidad.value = datos.cantidad ?? '';
    estante.value = datos.ubicacion_estante ?? '';
    for (const campo of [deposito, cantidad, estante]) campo.disabled = lectura;
    const quitar = fila.querySelector('[data-location-remove]');
    quitar.hidden = lectura;
    quitar.onclick = () => { fila.remove(); actualizarConfirmacionExistencias(true); };
    if (!lectura) {
        deposito.addEventListener('change', () => actualizarConfirmacionExistencias(true));
        cantidad.addEventListener('input', () => actualizarConfirmacionExistencias(true));
    }
    contenedor.append(fila);
    ajustarPasoStockInventario();
    if (!lectura) actualizarConfirmacionExistencias(true);
}

// Cero es una cantidad confirmada; vacío representa un conteo pendiente.
function permiteConfirmarExistencias(filas, unidadSeleccionada) {
    if (!unidadSeleccionada || !filas.length) return false;
    const usados = new Set();
    return filas.every(fila => {
        if (!fila.id || usados.has(fila.id) || !fila.valida || numeroInventario(fila.cantidad) === null) return false;
        usados.add(fila.id);
        return true;
    });
}

function actualizarConfirmacionExistencias(reiniciar = false) {
    const check = document.getElementById('inv-conteo-completo');
    const nota = document.getElementById('inv-location-note');
    const contenedor = document.getElementById('inv-location-rows');
    if (!check || !nota || !contenedor || document.getElementById('inv-location-confirm').hidden) return;
    const filas = [...contenedor.querySelectorAll('.inv-location-row')].map(fila => {
        const cantidad = fila.querySelector('[data-location-stock]');
        return {id:fila.querySelector('[data-location-depot]').value,cantidad:cantidad.value,valida:cantidad.validity.valid};
    });
    const permitido = permiteConfirmarExistencias(filas,Boolean(document.getElementById('unidad_medida').value));
    check.disabled = !permitido;
    if (!permitido || reiniciar) check.checked = false;
    nota.textContent = permitido
        ? 'Marca solo si ya contaste todas las existencias, incluso las de otras ubicaciones.'
        : 'Selecciona la unidad, las ubicaciones y sus cantidades para confirmar. Puedes guardar sin hacerlo.';
}

function serializarUbicacionesProducto(formData) {
    if (document.getElementById('producto_id').value) return;
    const filas = [...document.querySelectorAll('#inv-location-rows .inv-location-row')];
    const completo = document.getElementById('inv-conteo-completo').checked;
    const usados = new Set();
    let i = 0;
    for (const fila of filas) {
        const id = fila.querySelector('[data-location-depot]').value;
        const cantidad = fila.querySelector('[data-location-stock]').value;
        const estante = fila.querySelector('[data-location-shelf]').value.trim();
        if (!id && !cantidad && !estante) continue;
        if (!id) throw new Error('Selecciona el establecimiento de cada ubicación.');
        if (usados.has(id)) throw new Error('No repitas el mismo establecimiento.');
        if (completo && cantidad === '') throw new Error('Completa todas las cantidades antes de confirmar.');
        usados.add(id);
        formData.set('existencias['+i+'][deposito_id]',id);
        formData.set('existencias['+i+'][cantidad]',cantidad);
        formData.set('existencias['+i+'][ubicacion_estante]',estante);
        i++;
    }
    if (completo && !i) throw new Error('Añade una ubicación antes de confirmar el conteo.');
    if (i) formData.set('conteo_completo', completo ? '1' : '0');
}


let secuenciaDetalleInventario = 0;
let secuenciaHistorialInventario = 0;

function importeDetalleInventario(valor) {
    const n = numeroInventario(valor);
    return n === null ? 'Por confirmar' : 'Bs. ' + n.toFixed(2);
}

function paresDetalleInventario(nodo, pares) {
    nodo.replaceChildren();
    for (const [clave,valor] of pares) {
        const fila = document.createElement('div'), dt=document.createElement('dt'), dd=document.createElement('dd');
        dt.textContent=clave; dd.textContent=valor ?? '—'; fila.append(dt,dd); nodo.append(fila);
    }
}

async function verDetalleInventario(id) {
    const modal = document.getElementById('inv-detalle-producto');
    if (!modal) return;
    const el = nombre => modal.querySelector('#inv-detalle-'+nombre);
    const seq=++secuenciaDetalleInventario;
    ++secuenciaHistorialInventario;
    el('estado').textContent='Cargando producto…';el('contenido').hidden=true;el('editar').disabled=true;
    bootstrap.Modal.getOrCreateInstance(modal).show();
    try {
        const res=await fetch('/api/productos/'+id,{headers:{Accept:'application/json'}});
        if(!res.ok)throw new Error('No se pudo cargar el producto.');
        const p=await res.json();
        if(!modal.isConnected||seq!==secuenciaDetalleInventario)return;
        configurarImagenPOS(el('img'),p);
        el('nombre').textContent=p.nombre;el('codigo').textContent=p.codigo;
        const estado=estadoStockInventario(p);
        el('stock').className='inv-stock '+estado.clase;el('stock').textContent=estado.texto;
        paresDetalleInventario(el('clasificacion'),[['Familia',p.categoria?.familia?.nombre??p.familia_pendiente?.nombre??'Sin familia'],['Categoría',p.categoria?.nombre??'Sin categoría'],['Marca',p.marca?.nombre??'Sin marca'],['Unidad',p.unidad_normalizada?.nombre??p.unidad_medida??'Por definir']]);
        paresDetalleInventario(el('precios'),[['Compra',importeDetalleInventario(p.precio_compra)],['Venta',importeDetalleInventario(p.precio_venta)]]);
        const ubic=el('ubicaciones');ubic.replaceChildren();
        if(p.existencias?.length) {
            for(const e of p.existencias) {
                const fila=document.createElement('div');fila.className='inv-detail-location';
                const nombre=document.createElement('strong');nombre.textContent=e.deposito?.nombre??'Ubicación';
                const detalle=document.createElement('span');detalle.textContent=(numeroInventario(e.cantidad)===null?'Por inventariar':String(Number(e.cantidad))+' '+p.unidad_medida)+(e.ubicacion_estante?' · '+e.ubicacion_estante:'');
                fila.append(nombre,detalle);ubic.append(fila);
            }
        } else {
            const nota=document.createElement('p');nota.className='inv-detail-muted';nota.textContent=p.ubicacion_estante?'Ubicación anterior: '+p.ubicacion_estante+' (sin conciliar).':'Sin depósito registrado.';ubic.append(nota);
        }
        const minimo=document.createElement('p');minimo.className='inv-detail-muted';minimo.textContent='Stock mínimo: '+(numeroInventario(p.stock_minimo)===null?'Sin umbral':p.stock_minimo+' '+p.unidad_medida);ubic.append(minimo);
        el('descripcion').textContent=p.descripcion??'';
        paresDetalleInventario(el('atributos'),Object.entries(p.atributos??{}));
        el('extra').hidden=!p.descripcion&&!Object.keys(p.atributos??{}).length;
        el('estado').textContent='';el('contenido').hidden=false;el('editar').disabled=false;
        el('editar').onclick=()=>{
            modal.addEventListener('hidden.bs.modal',()=>editarProducto(id),{once:true});
            bootstrap.Modal.getOrCreateInstance(modal).hide();
        };
        const tipo=modal.querySelector('#inv-historial-tipo');tipo.value='';
        tipo.onchange=()=>cargarHistorialInventario(id,1);
        cargarHistorialInventario(id,1);
    } catch(error) {if(modal.isConnected&&seq===secuenciaDetalleInventario)el('estado').textContent=error.message;}
}

async function cargarHistorialInventario(id,pagina) {
    const modal=document.getElementById('inv-detalle-producto');
    if(!modal)return;
    const el=nombre=>modal.querySelector('#inv-historial-'+nombre), seq=++secuenciaHistorialInventario;
    el('estado').textContent='Cargando historial…';el('filas').replaceChildren();el('pagina').textContent='';
    el('anterior').disabled=el('siguiente').disabled=true;
    try {
        const query=new URLSearchParams({page:String(pagina)});
        if(el('tipo').value)query.set('tipo',el('tipo').value);
        const res=await fetch('/api/productos/'+id+'/historial-precios?'+query,{headers:{Accept:'application/json'}});
        if(!res.ok)throw new Error(res.status===403?'Historial disponible solo desde la computadora local.':'No se pudo cargar el historial.');
        const data=await res.json();
        if(!modal.isConnected||seq!==secuenciaHistorialInventario)return;
        el('estado').textContent=data.total?data.total+' cambios registrados':'Todavía no hay cambios de precio registrados para esta selección.';
        for(const h of data.data) {
            const fila=document.createElement('div');fila.className='inv-history-row';
            const tipo=document.createElement('strong');tipo.textContent=h.tipo==='compra'?'Compra':'Venta';
            const valores=document.createElement('span');valores.textContent=importeDetalleInventario(h.precio_anterior)+(h.unidad_anterior?' / '+h.unidad_anterior:'')+' → '+importeDetalleInventario(h.precio_nuevo)+(h.unidad_nueva?' / '+h.unidad_nueva:' / Unidad por definir');
            const meta=document.createElement('small');meta.textContent=new Date(h.fecha).toLocaleString('es-BO')+' · '+(h.usuario?.name??'Sin usuario registrado')+' · '+(h.origen??'');
            fila.append(tipo,valores,meta);el('filas').append(fila);
        }
        el('pagina').textContent=data.current_page+' / '+data.last_page;
        el('anterior').disabled=data.current_page<=1;el('siguiente').disabled=data.current_page>=data.last_page;
        el('anterior').onclick=()=>cargarHistorialInventario(id,data.current_page-1);
        el('siguiente').onclick=()=>cargarHistorialInventario(id,data.current_page+1);
    }catch(error){if(modal.isConnected&&seq===secuenciaHistorialInventario)el('estado').textContent=error.message;}
}
