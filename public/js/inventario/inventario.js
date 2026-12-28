function cargarInventario() {
    const tbody = document.getElementById('tabla-inventario-body');
    if (!tbody) return;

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
            tbody.innerHTML = `<tr><td colspan="11" class="text-center text-danger py-4">Error al cargar el inventario.</td></tr>`;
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
    tbody.innerHTML = ''; // Limpiamos el mensaje de "Cargando..."

    // Busca el ciclo productos.forEach dentro de renderizarTablaInventario y déjalo así:
    productos.forEach(p => {
        let imgHtml = p.imagen
            ? `<img src="/storage/${p.imagen}" width="40" height="40" class="rounded object-fit-cover">`
            : `<div class="bg-light border rounded d-flex align-items-center justify-content-center text-muted" style="width:40px; height:40px;"><i class="bi bi-image"></i></div>`;

        const estadoStock = estadoStockInventario(p);

        tbody.innerHTML += `
        <tr>
            <td class="ps-3">${imgHtml}</td>
            <td><span class="badge bg-light text-dark border px-2 py-1">${p.codigo}</span></td>
            <td class="fw-bold text-dark" style="font-size: 0.9rem;">${p.nombre}</td>
            <td><span class="badge bg-secondary opacity-75">${p.unidad_medida || 'PZA'}</span></td>
            <td class="text-muted small">${p.categoria ? p.categoria.nombre : 'S/C'}</td>
            <td class="text-muted small">${p.marca ? p.marca.nombre : 'S/M'}</td>
            <td class="text-muted small fw-semibold">${p.ubicacion_estante || '<span class="text-danger opacity-50">Sin asignar</span>'}</td>
            <td class="fw-semibold">${precioInventario(p.precio_compra)}</td>
            <td class="fw-bold" style="color: #7C6FE0;">${precioInventario(p.precio_venta)}</td>
            <td><span class="badge ${estadoStock.clase}">${estadoStock.texto}</span></td>
            
            <td class="text-end pe-3">
                <button class="btn btn-sm btn-outline-primary py-0 px-2 me-1" onclick="editarProducto(${p.id})"><i class="bi bi-pencil"></i></button>
                <button class="btn btn-sm btn-outline-danger py-0 px-2" onclick="eliminarProducto(${p.id})"><i class="bi bi-trash"></i></button>
            </td>
        </tr>
    `;
    });
}


function abrirModalProducto() {
    document.getElementById('formProducto').reset();
    document.getElementById('producto_id').value = '';
    limpiarUnidadLegadaProducto();
    filtrarCategoriasProducto();
    cargarFilasAtributosProducto(null);
    ajustarPasoStockInventario();

    // Resetea la vista previa a la imagen por defecto
    document.getElementById('vista-previa-img').src = '/img/sin-foto.png';

    document.getElementById('modalProductoLabel').innerHTML = '<i class="bi bi-box-seam me-2"></i> Añadir Nuevo Producto';

    // Cambiado por la instancia en vivo
    const modalInstance = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalProducto'));
    modalInstance.show();
}


// funcion para guardar el productos en invetario
function guardarProducto(e) {
    e.preventDefault();

    const form = document.getElementById('formProducto');
    ajustarPasoStockInventario();
    if (!form.reportValidity()) return;
    const formData = new FormData(form);
    try {
        formData.set('atributos', serializarAtributosProducto());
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
            document.getElementById('vista-previa-img').src = p.imagen ? `/storage/${p.imagen}` : '/img/sin-foto.png';
            document.getElementById('nombre').value = p.nombre;
            document.getElementById('codigo').value = p.codigo;
            document.getElementById('descripcion').value = p.descripcion ?? '';
            cargarFilasAtributosProducto(p.atributos);
            // 🔥 AQUÍ RELLENAMOS LA UNIDAD DE MEDIDA AL EDITAR
            const unidad = document.getElementById('unidad_medida');
            limpiarUnidadLegadaProducto();
            const textoUnidad = p.unidad_medida;
            if (textoUnidad && ![...unidad.options].some(o => o.value === textoUnidad)) {
                const opcion = new Option(textoUnidad + ' (legado)', textoUnidad);
                opcion.dataset.legada = 'true';
                opcion.dataset.decimales = String(p.unidad_normalizada?.decimales ?? 0);
                unidad.add(opcion);
            }
            unidad.value = textoUnidad || '';
            ajustarPasoStockInventario();
            const categoria = document.getElementById('categoria_id');
            const opcionCategoria = [...categoria.options].find(o => o.value === String(p.categoria_id));
            document.getElementById('familia_producto').value = opcionCategoria?.dataset.familia ?? '';
            filtrarCategoriasProducto(String(p.categoria_id ?? ''));
            document.getElementById('marca_id').value = p.marca_id || '';
            document.getElementById('precio_compra').value = p.precio_compra ?? '';
            document.getElementById('precio_venta').value = p.precio_venta ?? '';
            document.getElementById('stock_actual').value = p.stock_actual ?? '';
            document.getElementById('stock_minimo').value = p.stock_minimo ?? '';
            document.getElementById('ubicacion_estante').value = p.ubicacion_estante || ''; // <-- AGREGA ESTO

            // 3. Cambiamos el título del modal para avisar que es edición
            document.getElementById('modalProductoLabel').innerHTML = '<i class="bi bi-pencil-square me-2"></i> Editar Producto';

            // Cambiado por la instancia en vivo
            const modalInstance = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalProducto'));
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


function mostrarVistaPrevia(input) {
    if (input.files && input.files[0]) {
        let reader = new FileReader();
        reader.onload = function (e) {
            document.getElementById('vista-previa-img').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}



function filtrarInventarioContexto(){
  const tbody=document.getElementById('tabla-inventario-body');
  if(!tbody||!datosProductosGlobal)return;
  const q=normalizarConsulta(document.getElementById('buscar-inventario')?.value);
  const filtrados=datosProductosGlobal.filter(p=>normalizarConsulta([
    p.nombre,p.codigo,p.marca?.nombre,p.categoria?.nombre,p.descripcion,
    ...Object.entries(p.atributos ?? {}).flat()
  ].join(' ')).includes(q));
  renderizarTablaInventario(filtrados,tbody);
  if(!filtrados.length)tbody.innerHTML='<tr><td colspan="11" class="text-center text-muted py-4">No encontramos productos.</td></tr>';
}

// Los campos de stock admiten fracciones solo en las unidades de medida divisibles.
function ajustarPasoStockInventario() {
    const unidad = document.getElementById('unidad_medida');
    if (!unidad) return;
    const decimales = Number(unidad.selectedOptions[0]?.dataset.decimales ?? 0);
    const paso = String([0, 1, 2, 3].includes(decimales) ? 10 ** -decimales : 1);
    for (const id of ['stock_actual', 'stock_minimo']) {
        const entrada = document.getElementById(id);
        if (entrada) { entrada.step = paso; entrada.min = '0'; }
    }
}


// Selección dependiente: familia solo filtra categorías; no duplica la FK del producto.
function filtrarCategoriasProducto(seleccion = '') {
    const familia = document.getElementById('familia_producto');
    const categoria = document.getElementById('categoria_id');
    if (!familia || !categoria) return;
    for (const opcion of categoria.options) {
        const visible = opcion.value === '' || opcion.dataset.familia === familia.value;
        opcion.hidden = !visible;
        opcion.disabled = !visible;
    }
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
