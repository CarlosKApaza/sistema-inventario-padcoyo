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
            document.getElementById('atributos').value = Object.entries(p.atributos ?? {})
                .map(([clave, valor]) => clave + '=' + valor).join('; ');
            // 🔥 AQUÍ RELLENAMOS LA UNIDAD DE MEDIDA AL EDITAR
            const unidad = document.getElementById('unidad_medida');
            const textoUnidad = p.unidad_medida || 'PZA';
            if (![...unidad.options].some(o => o.value === textoUnidad)) unidad.add(new Option(textoUnidad, textoUnidad));
            unidad.value = textoUnidad;
            ajustarPasoStockInventario();
            document.getElementById('categoria_id').value = p.categoria_id || '';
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
    const paso = ['KG', 'M', 'ML', 'M3'].includes(unidad.value.trim().toUpperCase()) ? '0.001' : '1';
    for (const id of ['stock_actual', 'stock_minimo']) {
        const entrada = document.getElementById(id);
        if (entrada) { entrada.step = paso; entrada.min = '0'; }
    }
}
