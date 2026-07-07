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