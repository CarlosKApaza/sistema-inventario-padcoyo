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

// 02 — Presentación de las filas. Se conserva el estado del carrito.
function crearFilaCarrito(id) {
    const fila = document.createElement('article');
    fila.className = 'cart-product';
    fila.dataset.cartProduct = String(id);

    // Plantilla estática: los datos del producto se asignan con textContent.
    fila.innerHTML = `
        <div class="cart-product-image">
            <img alt="" decoding="async">
        </div>
        <div class="cart-product-info">
            <h6 class="cart-product-name"></h6>
            <span class="cart-product-code"></span>
            <span class="cart-product-unit-price"></span>
        </div>
        <div class="cart-product-values">
            <div class="cart-quantity">
                <button type="button" data-cart-action="minus">−</button>
                <input type="number" min="1" step="1" inputmode="numeric" data-cart-action="quantity">
                <button type="button" data-cart-action="plus">+</button>
            </div>
            <span class="cart-product-subtotal"></span>
        </div>
        <button type="button" class="cart-product-remove" data-cart-action="remove">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    `;

    fila.querySelector('[data-cart-action="minus"]').addEventListener('click', () => cambiarCantidad(id, -1));
    fila.querySelector('[data-cart-action="plus"]').addEventListener('click', () => cambiarCantidad(id, 1));
    fila.querySelector('[data-cart-action="remove"]').addEventListener('click', () => eliminarDelCarrito(id));

    const entrada = fila.querySelector('[data-cart-action="quantity"]');
    entrada.addEventListener('change', () => cambiarCantidadManual(id, entrada.value));
    entrada.addEventListener('keydown', evento => {
        if (evento.key === 'Enter') {
            evento.preventDefault();
            entrada.blur();
        }
    });

    return fila;
}

function actualizarFilaCarrito(fila, item) {
    const producto = obtenerProductoPOS(item.id);
    const imagen = fila.querySelector('img');
    const origen = obtenerImagenProducto(producto) || imagenVaciaPOS;

    // No volver a solicitar la foto al cambiar cantidades.
    if (imagen.dataset.origen !== origen) {
        imagen.dataset.origen = origen;
        configurarImagenPOS(imagen, producto);
    }

    fila.querySelector('.cart-product-name').textContent = item.nombre;
    fila.querySelector('.cart-product-code').textContent = item.codigo || 'Sin código';
    fila.querySelector('.cart-product-unit-price').textContent = 'Bs. ' + formatearMoneda(item.precio) + ' c/u';
    fila.querySelector('.cart-product-subtotal').textContent = 'Bs. ' + formatearMoneda(item.precio * item.cantidad);

    const entrada = fila.querySelector('[data-cart-action="quantity"]');
    const mas = fila.querySelector('[data-cart-action="plus"]');
    const menos = fila.querySelector('[data-cart-action="minus"]');
    const eliminar = fila.querySelector('[data-cart-action="remove"]');
    const stock = stockProductoPOS(producto);

    if (entrada.value !== String(item.cantidad)) entrada.value = item.cantidad;
    if (stock === null) entrada.removeAttribute('max');
    else entrada.max = stock;

    mas.disabled = stock === null || item.cantidad >= stock || precioProductoPOS(producto) === null;
    mas.title = mas.disabled ? 'Sin más existencias disponibles o precio por confirmar' : 'Aumentar cantidad';
    menos.title = item.cantidad === 1 ? 'Quitar producto del carrito' : 'Disminuir cantidad';
    entrada.setAttribute('aria-label', 'Cantidad de ' + item.nombre);
    menos.setAttribute('aria-label', menos.title + ': ' + item.nombre);
    mas.setAttribute('aria-label', 'Aumentar cantidad de ' + item.nombre);
    eliminar.setAttribute('aria-label', 'Eliminar ' + item.nombre + ' del carrito');
    eliminar.title = 'Eliminar producto';
}

// 03 — Actualizar filas existentes, sin reconstruir los controles al editar.
function renderizarCarrito() {
    const contenedor = document.getElementById('cart-items-container');
    const totalTexto = document.getElementById('cart-total-text');
    if (!contenedor || !totalTexto) return;

    sincronizarTarjetasPOS();

    const vaciar = document.getElementById('cart-clear');
    const cotizar = document.getElementById('cart-quote');
    const contador = document.getElementById('cart-count');
    const vacio = carrito.length === 0;

    if (vaciar) vaciar.disabled = vacio;
    if (cotizar) cotizar.disabled = vacio;
    if (contador) {
        contador.textContent = carrito.length + (carrito.length === 1 ? ' producto' : ' productos');
        contador.hidden = vacio;
    }

    totalTexto.textContent = 'Bs. ' + formatearMoneda(
        carrito.reduce((total, item) => total + item.precio * item.cantidad, 0)
    );

    if (vacio) {
        if (!contenedor.querySelector('.cart-empty')) {
            contenedor.innerHTML = `
                <div class="cart-empty d-flex flex-column align-items-center justify-content-center text-muted">
                    <i class="bi bi-bag-x display-4 mb-3 opacity-50" aria-hidden="true"></i>
                    <span class="small fw-semibold">El carrito está vacío.</span>
                </div>`;
        }
        return;
    }

    contenedor.querySelector('.cart-empty')?.remove();
    const desplazamiento = contenedor.scrollTop;
    const filas = new Map(Array.from(contenedor.querySelectorAll('[data-cart-product]'))
        .map(fila => [fila.dataset.cartProduct, fila]));
    const ids = new Set(carrito.map(item => String(item.id)));

    for (const [id, fila] of filas) {
        if (!ids.has(id)) fila.remove();
    }

    carrito.forEach(item => {
        const id = String(item.id);
        let fila = filas.get(id);
        if (!fila) {
            fila = crearFilaCarrito(item.id);
            contenedor.appendChild(fila);
        }
        actualizarFilaCarrito(fila, item);
    });

    contenedor.scrollTop = desplazamiento;
}

// Función para el botón del basurero rojo
function eliminarDelCarrito(id) {
    carrito = carrito.filter(item => String(item.id) !== String(id));
    mostrarMensajeCarrito();
    renderizarCarrito();
}

// Función para el botón de Vaciar Venta
function vaciarCarrito() {
    if (carrito.length > 0) {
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
