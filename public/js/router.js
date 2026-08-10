// ¡Siempre traeremos datos frescos de la Base de Datos!
function cargarModulo(ruta, elementoMenu) {
    // 1. Cambiamos la clase 'active' en el menú lateral
    document.querySelectorAll('.menu-lateral ul li a').forEach(el => el.classList.remove('active'));
    if(elementoMenu) {
        elementoMenu.classList.add('active');
    }

    const areaTrabajo = document.getElementById('area-trabajo');

    // 2. Vamos DIRECTO a Laravel a pedir el HTML fresco
    fetch(ruta)
        .then(response => {
            if (!response.ok) throw new Error("Error al cargar la vista");
            return response.text();
        })
        .then(html => {
            // inyectamos en la pantalla los datos recién sacados de MySQL
            areaTrabajo.innerHTML = html; 

            // Ejecutamos los scripts necesarios para esa pantalla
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


// --- FUNCIONALIDAD DEL MENÚ HAMBURGUESA ---
document.addEventListener('DOMContentLoaded', () => {
    const btnToggle = document.getElementById('btn-toggle-menu');
    const sidebar = document.getElementById('sidebar');

    if (btnToggle && sidebar) {
        btnToggle.addEventListener('click', () => {
            // Activa o desactiva la clase que pusimos en el CSS
            sidebar.classList.toggle('colapsado');
        });
    }
});