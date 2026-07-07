let carrito = []; // Aquí guardaremos los productos seleccionados
let datosProductosGlobal = null;  // Variable global para guardar los PRODUCTOS (Data Caching)
const cacheModulos = {}; // Variable global para guardar los diseños ya visitados (Caché)


// apenas se abra la pagina obliga a cargar Punto de Venta
document.addEventListener("DOMContentLoaded", () => {
    // Forzamos la carga del punto de venta desde el arranque
    const botonPos = document.getElementById('menu-pos');
    if (botonPos) {
        cargarModulo('/modulo/pos', botonPos);
    }
});


