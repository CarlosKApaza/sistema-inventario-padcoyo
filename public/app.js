// --- ESTADO DE LA APLICACIÓN ---
let carrito = []; // Aquí guardaremos los productos seleccionados

document.addEventListener("DOMContentLoaded", () => {
    // Forzamos la carga del punto de venta desde el arranque
    const botonPos = document.getElementById('menu-pos');
    if (botonPos) {
        cargarModulo('/modulo/pos', botonPos);
    }
});

// ==========================================
// 1. LÓGICA DEL PUNTO DE VENTA (PRODUCTOS)
// ==========================================

// Variable global para guardar los PRODUCTOS (Data Caching)
let datosProductosGlobal = null;

function cargarProductos() {
    const contenedor = document.getElementById('contenedor-productos');
    if (!contenedor) return; // Si no estamos en la pantalla de ventas, no hace nada

    // 1. ¿Ya tenemos los datos guardados en memoria RAM? ¡Píntalos de golpe!
    if (datosProductosGlobal) {
        renderizarTarjetasProductos(datosProductosGlobal, contenedor);
        return; // Salimos para no molestar a Laravel
    }

    // 2. Si es la primera vez, vamos a Laravel por el JSON
    fetch('/api/productos')
        .then(response => response.json())
        .then(productos => {
            datosProductosGlobal = productos; // Guardamos el JSON en secreto
            renderizarTarjetasProductos(productos, contenedor);
        })
        .catch(error => {
            console.error("Error cargando productos:", error);
            contenedor.innerHTML = '<div class="alert alert-danger">Error al cargar el inventario.</div>';
        });
}

function renderizarTarjetasProductos(productos, contenedor) {
    contenedor.innerHTML = '';
    productos.forEach(p => {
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
        contenedor.innerHTML += tarjetaHTML;
    });
}
// Modal detalle del producto en modal
//let modalDetalleGlobal = null;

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

    document.getElementById('detalle-img').src = p.imagen ? `/storage/${p.imagen}` : 'https://via.placeholder.com/300?text=Sin+Imagen';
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

// ==========================================
// MÓDULO FILTROS: Buscador, Categoría y Marca
// ==========================================
function filtrarProductos() {
    const contenedor = document.getElementById('contenedor-productos');

    // Si no estamos en la pestaña del POS o la memoria RAM está vacía, no hacemos nada
    if (!contenedor || !datosProductosGlobal) return;

    // 1. Capturamos lo que el usuario seleccionó o escribió en la pantalla
    const textoBusqueda = document.getElementById('input-busqueda').value.toLowerCase().trim();
    const categoriaSeleccionada = document.getElementById('filtro-categoria') ? document.getElementById('filtro-categoria').value : '';
    const marcaSeleccionada = document.getElementById('filtro-marca') ? document.getElementById('filtro-marca').value : '';

    // 2. Filtramos el arreglo de la memoria RAM cruzando las 3 condiciones
    const productosFiltrados = datosProductosGlobal.filter(p => {

        // Condición A: ¿El nombre o el código coinciden con lo escrito?
        const coincideTexto = p.nombre.toLowerCase().includes(textoBusqueda) ||
            p.codigo.toLowerCase().includes(textoBusqueda);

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
}



// ==========================================
// 2. LÓGICA DEL CARRITO DE COMPRAS
// ==========================================

function agregarAlCarrito(id, cantidadAñadir = 1) {
    // 1. Buscamos toda la info del producto directo en la memoria RAM secreta
    const productoGlobal = datosProductosGlobal.find(p => p.id === id);

    if (!productoGlobal) {
        console.error("Producto no encontrado en la base de datos local");
        return;
    }

    // 2. Verificamos si ya está en el carrito
    const productoExistente = carrito.find(item => item.id === id);

    if (productoExistente) {
        // Si ya existe, le sumamos la cantidad
        productoExistente.cantidad += cantidadAñadir;
    } else {
        // Si es nuevo, lo agregamos jalando los datos limpios de la memoria
        carrito.push({
            id: productoGlobal.id,
            nombre: productoGlobal.nombre,
            precio: parseFloat(productoGlobal.precio_venta),
            cantidad: cantidadAñadir,
            codigo: productoGlobal.codigo
        });
    }

    renderizarCarrito(); // Dibujamos el carrito actualizado
}

// Nueva función para sumar o restar desde el carrito
function cambiarCantidad(id, cambio) {
    const item = carrito.find(producto => producto.id === id);
    if (item) {
        item.cantidad += cambio;

        // Si la cantidad llega a 0, lo eliminamos automáticamente
        if (item.cantidad <= 0) {
            eliminarDelCarrito(id);
        } else {
            renderizarCarrito();
        }
    }
}

// Renderizar el carrito actualizado con los botones + y -, y el subtotal
function renderizarCarrito() {
    const contenedorItems = document.getElementById('cart-items-container');
    const totalTexto = document.getElementById('cart-total-text');

    // 1. Si el carrito está vacío, mostramos el diseño centrado con Flexbox
    if (carrito.length === 0) {
        contenedorItems.innerHTML = `
            <div class="d-flex flex-column align-items-center justify-content-center text-muted" style="min-height: 400px;">
                <i class="bi bi-bag-x display-4 mb-3 opacity-50"></i>
                <span class="small fw-semibold">El carrito está vacío.</span>
            </div>`;
        totalTexto.innerText = "Bs. 0.00";
        return;
    }

    // 2. Si hay productos, construimos la lista dinámica
    let html = '';
    let totalGeneral = 0;

    carrito.forEach(item => {
        let subtotal = item.precio * item.cantidad;
        totalGeneral += subtotal;

        html += `
            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                
                <div style="max-width: 55%;">
                    <h6 class="m-0 fw-bold text-dark mb-1" style="font-size: 0.85rem; line-height: 1.2;">${item.nombre}</h6>
                    <div class="text-muted" style="font-size: 0.75rem;">Bs. ${item.precio.toFixed(2)} c/u</div>
                    <div class="fw-bold" style="color: #475569; font-size: 0.85rem;">Subtotal: Bs. ${subtotal.toFixed(2)}</div>
                </div>
                
                <div class="d-flex align-items-center gap-2">
                    <div class="d-flex align-items-center gap-1">
                        <button onclick="cambiarCantidad(${item.id}, -1)" class="btn btn-sm btn-outline-secondary py-0 px-2" style="border-radius: 4px;">-</button>
                        
                        <input type="number" value="${item.cantidad}" min="1" 
                            onchange="cambiarCantidadManual(${item.id}, this.value)" 
                            class="form-control form-control-sm text-center fw-bold p-0" 
                            style="width: 75px; border: 1px solid #dee2e6;">
                               
                        <button onclick="cambiarCantidad(${item.id}, 1)" class="btn btn-sm btn-outline-secondary py-0 px-2" style="border-radius: 4px;">+</button>
                    </div>
                    
                    <button class="btn btn-sm text-danger border-0 ms-1 p-1" onclick="eliminarDelCarrito(${item.id})">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
                
            </div>
        `;
    });

    // 3. Inyectamos el HTML final y actualizamos el total grande
    contenedorItems.innerHTML = html;
    totalTexto.innerText = `Bs. ${totalGeneral.toFixed(2)}`;
}



// Función para el botón del basurero rojo
function eliminarDelCarrito(id) {
    carrito = carrito.filter(item => item.id !== id);
    renderizarCarrito();
}

// Función para el botón de Vaciar Venta
function vaciarCarrito() {
    if (carrito.length > 0 && confirm("¿Estás seguro de vaciar la venta actual?")) {
        carrito = [];
        renderizarCarrito();
    }
}

// ==========================================
// 3. LÓGICA DE NAVEGACIÓN (Estilo SPA)
// ==========================================
// Variable global para guardar los diseños ya visitados (Caché)
const cacheModulos = {};

// ¡Justo como lo hacías en tu proyecto de Biblioteca!
function cargarModulo(ruta, elementoMenu) {
    // 1. Cambiamos la clase 'active' en el menú lateral
    document.querySelectorAll('.menu-lateral ul li a').forEach(el => el.classList.remove('active'));
    elementoMenu.classList.add('active');

    const areaTrabajo = document.getElementById('area-trabajo');

    // <--- ¡FALTABA ESTO! El "portero" de la memoria RAM --->
    // 2. MAGIA: ¿Ya visitamos esta ruta antes? Usamos la memoria RAM
    if (cacheModulos[ruta]) {
        areaTrabajo.innerHTML = cacheModulos[ruta]; // Inyección instantánea (0 milisegundos)
        ejecutarLogicaModulo(ruta);
        return; // ¡Importante! El return hace que la función se detenga aquí y NO ejecute el fetch de abajo
    }
    // <---------------------------------------------------->

    // 3. Si es la primera vez (el if de arriba falló), vamos a Laravel a pedir el HTML
    fetch(ruta)
        .then(response => {
            if (!response.ok) throw new Error("Error al cargar la vista");
            return response.text();
        })
        .then(html => {
            // guardamos el HTML en nuestra memoria para la proxima vez
            cacheModulos[ruta] = html;
            // inyectamos en la pantalla
            areaTrabajo.innerHTML = html; // Inyectamos la pantalla

            ejecutarLogicaModulo(ruta);
        })
        .catch(error => {
            console.error("Error:", error);
            areaTrabajo.innerHTML = `<div class="alert alert-danger m-5">Error al cargar la pantalla. Verifica el servidor.</div>`;
        });
}

// Función auxiliar para disparar los datos según la pestaña
function ejecutarLogicaModulo(ruta) {
    if (ruta === '/modulo/pos') {
        cargarProductos();
        renderizarCarrito();
    } else if (ruta === '/modulo/inventario') {
        cargarInventario();
    }
}

// ==========================================
// 4. LÓGICA DEL MÓDULO DE INVENTARIO
// ==========================================

function cargarInventario() {
    const tbody = document.getElementById('tabla-inventario-body');
    if (!tbody) return;

    // MAGIA DE CACHÉ: Si ya tenemos los productos en memoria RAM, ¡los pintamos al instante!
    if (datosProductosGlobal) {
        renderizarTablaInventario(datosProductosGlobal, tbody);
        return; // Salimos para no molestar a Laravel
    }

    // Si la memoria está vacía, vamos a Laravel por el JSON
    fetch('/api/productos')
        .then(response => response.json())
        .then(productos => {
            datosProductosGlobal = productos; // Guardamos en memoria para la próxima
            renderizarTablaInventario(productos, tbody);
        })
        .catch(error => {
            console.error("Error:", error);
            tbody.innerHTML = `<tr><td colspan="9" class="text-center text-danger py-4">Error al cargar el inventario.</td></tr>`;
        });
}

// Función auxiliar para pintar las filas (la separamos para que sea limpio)
function renderizarTablaInventario(productos, tbody) {
    tbody.innerHTML = ''; // Limpiamos el mensaje de "Cargando..."

    // Busca el ciclo productos.forEach dentro de renderizarTablaInventario y déjalo así:
    productos.forEach(p => {
        let imgHtml = p.imagen
            ? `<img src="/storage/${p.imagen}" width="40" height="40" class="rounded object-fit-cover">`
            : `<div class="bg-light border rounded d-flex align-items-center justify-content-center text-muted" style="width:40px; height:40px;"><i class="bi bi-image"></i></div>`;

        let badgeStock = p.stock_actual <= p.stock_minimo ? 'bg-danger' : 'bg-success';

        tbody.innerHTML += `
        <tr>
            <td class="ps-3">${imgHtml}</td>
            <td><span class="badge bg-light text-dark border px-2 py-1">${p.codigo}</span></td>
            <td class="fw-bold text-dark" style="font-size: 0.9rem;">${p.nombre}</td>
            <td><span class="badge bg-secondary opacity-75">${p.unidad_medida || 'PZA'}</span></td>
            <td class="text-muted small">${p.categoria ? p.categoria.nombre : 'S/C'}</td>
            <td class="text-muted small">${p.marca ? p.marca.nombre : 'S/M'}</td>
            <td class="text-muted small fw-semibold">${p.ubicacion_estante || '<span class="text-danger opacity-50">Sin asignar</span>'}</td>
            <td class="fw-semibold">Bs. ${p.precio_compra}</td>
            <td class="fw-bold" style="color: #7C6FE0;">Bs. ${p.precio_venta}</td>
            <td><span class="badge ${badgeStock}">${p.stock_actual}</span></td>
            
            <td class="text-end pe-3">
                <button class="btn btn-sm btn-outline-primary py-0 px-2 me-1" onclick="editarProducto(${p.id})"><i class="bi bi-pencil"></i></button>
                <button class="btn btn-sm btn-outline-danger py-0 px-2" onclick="eliminarProducto(${p.id})"><i class="bi bi-trash"></i></button>
            </td>
        </tr>
    `;
    });
}










// Variable global para controlar el modal de Bootstrap
//let modalProductoGlobal = null;

function abrirModalProducto() {
    document.getElementById('formProducto').reset();
    document.getElementById('producto_id').value = '';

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
// ==========================================
// 5. ACCIONES: EDITAR Y ELIMINAR PRODUCTOS
// ==========================================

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
            // 🔥 AQUÍ RELLENAMOS LA UNIDAD DE MEDIDA AL EDITAR
            document.getElementById('unidad_medida').value = p.unidad_medida || 'PZA';
            document.getElementById('categoria_id').value = p.categoria_id || '';
            document.getElementById('marca_id').value = p.marca_id || '';
            document.getElementById('precio_compra').value = p.precio_compra;
            document.getElementById('precio_venta').value = p.precio_venta;
            document.getElementById('stock_actual').value = p.stock_actual;
            document.getElementById('stock_minimo').value = p.stock_minimo;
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

// Función para cuando el usuario teclea el número directamente en el input
function cambiarCantidadManual(id, nuevaCantidad) {
    const cantidad = parseInt(nuevaCantidad);
    if (isNaN(cantidad) || cantidad < 1) {
        renderizarCarrito(); // Redibujamos para devolver el valor válido anterior si meten letras
        return;
    }
    const item = carrito.find(p => p.id === id);
    if (item) {
        item.cantidad = cantidad;
        renderizarCarrito();
    }
}

// Mostrar vista previa de la imagen al seleccionarla en el formulario
function mostrarVistaPrevia(input) {
    if (input.files && input.files[0]) {
        let reader = new FileReader();
        reader.onload = function (e) {
            document.getElementById('vista-previa-img').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}





// ==========================================
// MÓDULO COTIZACIONES: Ventana de Impresión PDF
// ==========================================

function abrirModalCotizar() {
    // 1. Validamos si el carrito está vacío primero
    if (!carrito || carrito.length === 0) {
        alert("⚠️ El carrito está vacío. Agrega algunos productos antes de cotizar.");
        return;
    }

    // 2. Abrimos el modal de forma limpia usando la instancia en vivo
    document.getElementById('cotizar-cliente-nombre').value = '';
    document.getElementById('cotizar-cliente-contacto').value = '';

    const modalInstancia = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCotizacionCliente'));
    modalInstancia.show();
}


// funcion para generar la cotizacion sin afectar ld BD
function procesarGenerarCotizacion() {
    const nombreCliente = document.getElementById('cotizar-cliente-nombre').value.trim() || "Cliente Particular";
    const contactoCliente = document.getElementById('cotizar-cliente-contacto').value.trim() || "No registrado";

    const modalInstancia = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCotizacionCliente'));
    modalInstancia.hide();

    const hoy = new Date();
    const fechaEmision = hoy.toLocaleDateString('es-BO', { day: '2-digit', month: '2-digit', year: 'numeric' });

    const fechaLimite = new Date();
    fechaLimite.setDate(hoy.getDate() + 2);
    const fechaVencimiento = fechaLimite.toLocaleDateString('es-BO', { day: '2-digit', month: '2-digit', year: 'numeric' });

    const nroCotizacion = "COT-" + hoy.getFullYear() + "-" + Math.floor(1000 + Math.random() * 9000);

    let totalNeto = carrito.reduce((sum, item) => sum + (item.precio * item.cantidad), 0);

    let filasProductosHTML = "";
    carrito.forEach((item, index) => {
        let subtotal = item.precio * item.cantidad;
        filasProductosHTML += `
            <tr class="producto-fila" style="border-bottom: 1px solid #ddd; ${index % 2 === 0 ? '' : 'background-color: #f9f9f9;'}">
                <td class="celda-cantidad" contenteditable="true" style="padding: 10px; font-size: 10pt; font-weight: bold; text-align: center; background-color: #fffde7;">${item.cantidad}</td>
                
                <td style="padding: 10px; font-size: 10pt; text-align: center; color: #4a5568; font-weight: 500;">${item.codigo || 'S/C'}</td>
                
                <td style="padding: 10px; font-size: 10pt; text-align: left;"><strong>${item.nombre}</strong></td>
                
                <td style="padding: 10px; font-size: 10pt; text-align: right;">Bs. <span class="celda-precio" contenteditable="true" style="font-weight: 500; background-color: #fffde7; padding: 2px 4px; border-radius: 3px;">${item.precio.toFixed(2)}</span></td>
                
                <td style="padding: 10px; font-size: 10pt; text-align: right; font-weight: bold;">Bs. <span class="celda-importe">${subtotal.toFixed(2)}</span></td>
            </tr>
        `;
    });

    const urlLogo = window.location.origin + '/img/icono%20padcoyo.jpeg';

    const ventanaImpresion = window.open('', '_blank');
    ventanaImpresion.document.write(`
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <title>Cotización ${nroCotizacion}</title>
            <style>
                body { font-family: Arial, sans-serif; color: #000; margin: 0; padding: 20px; }
                .no-print { background: #f1f5f9; padding: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; border: 1px solid #cbd5e1; font-family: sans-serif;}
                
                /* 🔥 TRUCO MAESTRO: Forzamos al navegador a imprimir los fondos negros y cremas */
                @media print {
                    body { margin: 0; padding: 0; }
                    .no-print { display: none; }
                    * {
                        -webkit-print-color-adjust: exact !important;
                        print-color-adjust: exact !important;
                    }
                    .celda-cantidad, .celda-precio { background-color: transparent !important; }
                }
            </style>
        </head>
        <body>
            <div class="no-print" contenteditable="false">
                <span style="font-size: 10pt; font-weight: 500; color: #475569;">
                    ✏️ <strong>Presupuesto Interactivo:</strong> Modifica las cantidades o precios en las celdas marcadas. ¡El total se recalcula solo!
                </span>
                <button onclick="window.print();" style="background: #000; color: white; border: none; padding: 8px 20px; font-weight: bold; cursor: pointer; border-radius: 4px;">🖨️ Imprimir PDF / Guardar</button>
            </div>

            <div style="max-width: 800px; margin: 0 auto;">
                
                <div style="display: flex; justify-content: space-between; border-bottom: 2px solid #000; padding-bottom: 15px; margin-bottom: 15px;">
                    <div style="width: 25%; display: flex; align-items: center;">
                        <img src="${urlLogo}" alt="Logo Epico y Familia" style="max-width: 100%; height: auto;">
                    </div>
                    <div style="width: 45%; font-size: 9pt; line-height: 1.4; padding-left: 20px;" contenteditable="true">
                        <strong>Emisor:</strong><br>
                        EPICO & FAMILIA<br>
                        Proveedor de Material de Construcción<br>
                        Avenida Libertadores de America, Padcoyo<br>
                        Propietario: Epifanio Apaza Quispe<br>
                        Cel: +591 71196057
                    </div>
                    <div style="width: 30%; text-align: right; font-size: 9pt; line-height: 1.4;" contenteditable="true">
                        <strong>FOLIO COTIZACIÓN:</strong><br>
                        <span style="font-size: 11pt;">${nroCotizacion}</span><br><br>
                        <strong>Fecha Emisión:</strong> ${fechaEmision}<br>
                        <strong>Válido Hasta:</strong> ${fechaVencimiento}
                    </div>
                </div>

                <div style="background: #000 !important; color: #fff !important; padding: 6px 10px; font-weight: bold; font-size: 10pt; text-transform: uppercase;">
                    Cliente / Receptor
                </div>
                <div style="border: 1px solid #000; padding: 10px; font-size: 9pt; margin-bottom: 20px; line-height: 1.5;" contenteditable="true">
                    <strong>NOMBRE:</strong> ${nombreCliente}<br>
                    <strong>CONTACTO:</strong> ${contactoCliente}<br>
                    <strong>DOMICILIO:</strong> A coordinar entrega
                </div>

                <table style="width: 100%; border-collapse: collapse; font-size: 9pt; text-align: center; margin-bottom: 20px;">
                    <thead style="background: #000 !important; color: #fff !important;">
                        <tr>
                            <th style="padding: 8px; width: 10%;">CANTIDAD</th>
                            <th style="padding: 8px; width: 15%;">CÓDIGO</th>
                            <th style="padding: 8px; text-align: left; width: 42%;">CONCEPTO(S) / DESCRIPCIÓN</th>
                            <th style="padding: 8px; width: 15%;">P. UNITARIO</th>
                            <th style="padding: 8px; width: 18%;">IMPORTE</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${filasProductosHTML}
                    </tbody>
                </table>

                <div style="display: flex; justify-content: flex-end; margin-bottom: 30px;">
                    <table style="width: 45%; font-size: 10pt; border-collapse: collapse;">
                        <tr>
                            <td style="padding: 5px; text-align: right; border-top: 1px solid #000;"><strong>Subtotal Neto:</strong></td>
                            <td style="padding: 5px; text-align: right; border-top: 1px solid #000; font-weight: bold;" id="total-subtotal">Bs. ${totalNeto.toFixed(2)}</td>
                        </tr>
                        <tr>
                            <td style="padding: 5px; text-align: right;"><strong>Descuento:</strong></td>
                            <td style="padding: 5px; text-align: right;" contenteditable="true">Bs. 0.00</td>
                        </tr>
                        <tr style="background: #000 !important; color: #fff !important;">
                            <td style="padding: 8px; text-align: right;"><strong>TOTAL A PAGAR:</strong></td>
                            <td style="padding: 8px; text-align: right;"><strong id="total-pagar">Bs. ${totalNeto.toFixed(2)}</strong></td>
                        </tr>
                    </table>
                </div>

                <div style="font-size: 8pt; color: #333; line-height: 1.4; border-top: 1px dashed #999; padding-top: 10px;" contenteditable="true">
                    <strong>TÉRMINOS Y CONDICIONES:</strong><br>
                    1. Los precios indicados en esta cotización están expresados en Bolivianos (Bs.) y garantizados por un periodo máximo de <strong>2 días calendario</strong>.<br>
                    2. La reserva de stock de materiales de alta rotación solo se asegura una vez confirmado el pago inicial.<br>
                    3. Este documento es un presupuesto informativo y no representa una factura fiscal ni un comprobante definitivo de compra.
                </div>
            </div>

            <script>
                document.addEventListener('input', function (e) {
                    if (e.target.classList.contains('celda-cantidad') || e.target.classList.contains('celda-precio')) {
                        let totalGeneral = 0;
                        document.querySelectorAll('.producto-fila').forEach(fila => {
                            let cantidad = parseFloat(fila.querySelector('.celda-cantidad').innerText.replace(/,/g, '')) || 0;
                            let precio = parseFloat(fila.querySelector('.celda-precio').innerText.replace(/,/g, '')) || 0;
                            let importe = cantidad * precio;
                            totalGeneral += importe;
                            fila.querySelector('.celda-importe').innerText = importe.toFixed(2);
                        });
                        document.getElementById('total-subtotal').innerText = 'Bs. ' + totalGeneral.toFixed(2);
                        document.getElementById('total-pagar').innerText = 'Bs. ' + totalGeneral.toFixed(2);
                    }
                });
            </script>
        </body>
        </html>
    `);
    ventanaImpresion.document.close();
}
