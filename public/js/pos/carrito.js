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

    if (!contenedorItems || !totalTexto) return;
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
    const desplazamiento = contenedorItems.scrollTop;
    contenedorItems.innerHTML = html;
    contenedorItems.scrollTop = desplazamiento;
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