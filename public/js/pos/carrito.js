// Validaciones del borrador local. El servidor deberá revalidar al confirmar.
function mostrarMensajeCarrito(mensaje = '') {
    const estado = document.getElementById('cart-feedback');
    if (estado) {
        estado.textContent = mensaje;
        estado.hidden = !mensaje;
    }
}

function validarCantidadCarrito(producto, cantidad) {
    if (!producto || precioProductoPOS(producto) === null) {
        mostrarMensajeCarrito('El producto no tiene un precio válido. Confirma el precio en inventario.');
        return false;
    }
    if (!Number.isSafeInteger(cantidad) || cantidad < 1) {
        mostrarMensajeCarrito('Ingresa una cantidad entera mayor que cero.');
        return false;
    }
    const stock = stockProductoPOS(producto);
    if (stock === null || cantidad > stock) {
        mostrarMensajeCarrito('No hay existencias registradas suficientes para esa cantidad.');
        return false;
    }
    return true;
}

function agregarAlCarrito(id, cantidadAñadir = 1) {
    const producto = obtenerProductoPOS(id);
    const cantidad = Number(cantidadAñadir);
    if (!Number.isSafeInteger(cantidad) || cantidad < 1) {
        mostrarMensajeCarrito('Ingresa una cantidad entera mayor que cero.');
        return false;
    }
    if (!producto) {
        mostrarMensajeCarrito('No se encontró el producto.');
        return false;
    }
    const existente = carrito.find(item => String(item.id) === String(id));
    const total = (existente?.cantidad || 0) + cantidad;
    if (!validarCantidadCarrito(producto, total)) return false;

    if (existente) {
        existente.cantidad = total;
    } else {
        carrito.push({
            id: Number(producto.id),
            nombre: producto.nombre,
            precio: precioProductoPOS(producto),
            cantidad: cantidad,
            codigo: producto.codigo
        });
    }

    mostrarMensajeCarrito();
    renderizarCarrito();
    return true;
}

function cambiarCantidad(id, cambio) {
    const item = carrito.find(producto => String(producto.id) === String(id));
    if (!item) return;
    const cantidad = item.cantidad + cambio;
    if (cantidad <= 0) {
        eliminarDelCarrito(id);
        return;
    }
    cambiarCantidadManual(id, cantidad);
}

// Renderizar el carrito actualizado con los botones + y -, y el subtotal
function renderizarCarrito() {
    const contenedorItems = document.getElementById('cart-items-container');
    const totalTexto = document.getElementById('cart-total-text');

    if (!contenedorItems || !totalTexto) return;
    sincronizarTarjetasPOS();
    // 1. Si el carrito está vacío, mostramos el diseño centrado con Flexbox
    if (carrito.length === 0) {
        contenedorItems.innerHTML = `
            <div class="cart-empty d-flex flex-column align-items-center justify-content-center text-muted">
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
                    <h6 class="m-0 fw-bold text-dark mb-1" style="font-size: 0.85rem; line-height: 1.2;">${escaparPOS(item.nombre)}</h6>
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
    const desplazamiento = contenedorItems.scrollTop;
    contenedorItems.innerHTML = html;
    contenedorItems.scrollTop = desplazamiento;
    totalTexto.innerText = `Bs. ${totalGeneral.toFixed(2)}`;
}


// Función para el botón del basurero rojo
function eliminarDelCarrito(id) {
    carrito = carrito.filter(item => String(item.id) !== String(id));
    mostrarMensajeCarrito();
    renderizarCarrito();
}

// Función para el botón de Vaciar Venta
function vaciarCarrito() {
    if (carrito.length > 0 && confirm("¿Estás seguro de vaciar la venta actual?")) {
        carrito = [];
        mostrarMensajeCarrito();
        renderizarCarrito();
    }
}

// La edición directa usa las mismas validaciones que la tarjeta.
function cambiarCantidadManual(id, nuevaCantidad) {
    const item = carrito.find(producto => String(producto.id) === String(id));
    if (!item) return;
    const cantidad = Number(nuevaCantidad);
    if (validarCantidadCarrito(obtenerProductoPOS(id), cantidad)) {
        item.cantidad = cantidad;
        mostrarMensajeCarrito();
    }
    renderizarCarrito();
}
