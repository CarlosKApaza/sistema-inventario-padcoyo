function estadoCotizacion(texto,error=false) {
    const el=document.getElementById('cotizar-estado');
    el.hidden=!texto;el.textContent=texto;el.className='small '+(error?'text-danger':'text-success');
}
function abrirModalCotizar() {
    if(descuentoCarritoActivo()){mostrarMensajeCarrito('Quita el descuento de venta antes de cotizar.');return;}
    if(!carrito.length){mostrarMensajeCarrito('Agrega productos antes de cotizar.');return;}
    document.getElementById('cotizar-cliente-nombre').value='';
    document.getElementById('cotizar-cliente-contacto').value='';
    document.getElementById('cotizar-vigencia').value=2;
    document.getElementById('cotizar-documento').hidden=true;
    document.getElementById('cotizar-guardar').disabled=false;
    estadoCotizacion('');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCotizacionCliente')).show();
}
async function procesarGenerarCotizacion() {
    if(!carrito.length||descuentoCarritoActivo())return;
    const boton=document.getElementById('cotizar-guardar');
    if(boton.disabled)return;
    const dias=Number(document.getElementById('cotizar-vigencia').value);
    if(!Number.isInteger(dias)||dias<1||dias>30){estadoCotizacion('Indica una vigencia de 1 a 30 días.',true);return;}
    const datos={
        nombre_cliente:document.getElementById('cotizar-cliente-nombre').value.trim()||'Cliente Particular',
        contacto_cliente:document.getElementById('cotizar-cliente-contacto').value.trim()||null,
        vigencia_dias:dias,sin_reserva:modoCotizacionPOS,
        carrito:carrito.map(item=>({id:item.id,cantidad:item.cantidad,precio:item.precio}))
    };
    boton.disabled=true;estadoCotizacion('Guardando cotización…');
    const modal=document.getElementById('modalCotizacionCliente'),impedir=e=>e.preventDefault();
    modal.addEventListener('hide.bs.modal',impedir);
    try{
        const res=await fetch('/modulo/ventas/guardar-cotizacion',{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify(datos)});
        const r=await res.json();
        if(!res.ok||!r.success)throw new Error(r.error||'No se pudo guardar la cotización.');
        const link=document.getElementById('cotizar-documento');
        link.href=r.documento_url;link.hidden=false;
        estadoCotizacion('Cotización guardada: '+r.numero_cotizacion+'. Abre el documento para imprimirlo.');
        vaciarCarrito();
    }catch(e){estadoCotizacion(e.message,true);boton.disabled=false;}
    finally{modal.removeEventListener('hide.bs.modal',impedir);}
}
