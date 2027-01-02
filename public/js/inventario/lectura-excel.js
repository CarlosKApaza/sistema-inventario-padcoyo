// Funciones de presentación, también utilizadas por las pruebas JS.
function resumenValidacionExcel(resultado) {
    const {base_datos,acciones}=resultado.validacion;
    const hojas=resultado.resumen.hojas_con_errores;
    const revisar=acciones.revisar>0||hojas>0;
    return {
        tono:revisar?'warning':'success',
        titulo:revisar?'Validación completada con observaciones':'Validación completada',
        texto:'Base activa: '+base_datos+' · '+acciones.nuevo+' altas propuestas · '+acciones.actualizar+' actualizaciones · '+acciones.revisar+' por revisar · '+(acciones.sin_cambios??0)+' sin cambios. '+(hojas?hojas+' hojas con errores. ':'')+'No se guardó ningún producto.',
    };
}
function coincideRevisionExcel(f,familia,revision,accion) {
    return (!familia||f.hoja===familia)&&(!accion||f.accion===accion)&&(
        revision==='todas'||(revision==='errores'&&f.errores.length>0)||
        (revision==='pendientes'&&!f.errores.length&&f.pendientes.length>0)||
        (revision==='sin'&&!f.errores.length&&!f.pendientes.length));
}
function botonLecturaExcel(boton,texto,icono,cargando=false) {
    const icon=document.createElement('i');
    icon.className=cargando?'spinner-border spinner-border-sm':'bi bi-'+icono;
    icon.setAttribute('aria-hidden','true');
    boton.replaceChildren(icon,document.createTextNode(' '+texto));
}
function estadoLecturaExcel(tono,titulo='',texto='') {
    const el=campoLecturaExcelInventario('estado');
    el.className='inv-excel-estado inv-excel-'+tono;
    el.replaceChildren();
    el.hidden=!titulo;
    if(!titulo)return;
    const encabezado=document.createElement('strong');encabezado.textContent=titulo;
    const mensaje=document.createElement('div');mensaje.textContent=texto;
    el.append(encabezado,mensaje);
}
function avisoLecturaExcel(titulo,texto) {
    const el=campoLecturaExcelInventario('toast');
    if(!el||!window.bootstrap?.Toast)return;
    campoLecturaExcelInventario('toast-titulo').textContent=titulo;
    campoLecturaExcelInventario('toast-texto').textContent=texto;
    bootstrap.Toast.getOrCreateInstance(el,{delay:4500}).show();
}
function modalLecturaExcelInventario() {
    return document.getElementById('inv-excel-modal');
}
function campoLecturaExcelInventario(id) {
    return document.getElementById('inv-excel-'+id);
}
function limpiarLecturaExcelInventario() {
    const modal=modalLecturaExcelInventario();
    if(!modal)return;
    modal.excelSecuencia=(modal.excelSecuencia||0)+1;
    modal.excelDatos=null;
    campoLecturaExcelInventario('confirmacion').hidden=true;
    campoLecturaExcelInventario('importar').onclick=()=>confirmarImportacionExcelInventario();
    campoLecturaExcelInventario('importar').hidden=true;
    campoLecturaExcelInventario('importar').disabled=true;
    campoLecturaExcelInventario('importar').textContent='Confirmar importación';
    modal.excelPuedeValidar=false;
    modal.excelPagina=1;
    campoLecturaExcelInventario('resultado').hidden=true;
    estadoLecturaExcel('neutral');
    campoLecturaExcelInventario('leer').disabled=false;
    campoLecturaExcelInventario('validar').disabled=true;
    botonLecturaExcel(campoLecturaExcelInventario('leer'),'Analizar archivo','search');
    botonLecturaExcel(campoLecturaExcelInventario('validar'),'Validar con inventario','check2-circle');
    campoLecturaExcelInventario('accion-wrap').hidden=true;
    campoLecturaExcelInventario('accion').value='';
    const toast=campoLecturaExcelInventario('toast');
    if(window.bootstrap?.Toast)bootstrap.Toast.getInstance(toast)?.hide();
    campoLecturaExcelInventario('catalogos').hidden=true;
    campoLecturaExcelInventario('archivo').disabled=false;
}
function abrirLecturaExcelInventario() {
    const modal=modalLecturaExcelInventario();
    if(!modal)return;
    campoLecturaExcelInventario('form').reset();
    limpiarLecturaExcelInventario();
    bootstrap.Modal.getOrCreateInstance(modal).show();
}
async function leerExcelInventario(event,validar=false) {
    event.preventDefault();
    const modal=modalLecturaExcelInventario();
    const archivo=campoLecturaExcelInventario('archivo').files[0];
    if(!modal||!archivo)return;
    if(modal.excelImportando||(validar&&!modal.excelPuedeValidar))return;
    const puedeReintentar=validar&&modal.excelPuedeValidar;
    limpiarLecturaExcelInventario();
    const secuencia=modal.excelSecuencia;
    const boton=campoLecturaExcelInventario('leer');
    const validarBoton=campoLecturaExcelInventario('validar');
    const entrada=campoLecturaExcelInventario('archivo');
    boton.disabled=true;entrada.disabled=true;validarBoton.disabled=true;
    botonLecturaExcel(validar?validarBoton:boton,validar?'Validando…':'Analizando…','',true);
    estadoLecturaExcel('neutral',validar?'Validando inventario…':'Analizando archivo…',validar?'Comparando las filas con la base activa.':'Leyendo hojas y datos del Excel.');
    const datos=new FormData();datos.append('archivo',archivo);
    try {
        const res=await fetch('/api/inventario/excel/'+(validar?'validar':'leer'),{method:'POST',headers:{Accept:'application/json'},body:datos});
        if(!modal.isConnected||secuencia!==modal.excelSecuencia)return;
        if(res.status===403)throw new Error('Disponible solo desde la computadora local.');
        if(res.status===413)throw new Error('El archivo supera el tamaño permitido por el servidor.');
        const resultado=await res.json();
        if(!modal.isConnected||secuencia!==modal.excelSecuencia)return;
        if(!res.ok)throw new Error(resultado.errors?.archivo?.[0]||resultado.message||'No se pudo analizar el archivo.');
        modal.excelDatos=resultado;
        const resumen=campoLecturaExcelInventario('resumen');resumen.replaceChildren();
        const indicadores=resultado.validacion? [['Productos',resultado.resumen.filas],['Altas propuestas',resultado.validacion.acciones.nuevo],['Actualizaciones propuestas',resultado.validacion.acciones.actualizar],['Sin cambios',resultado.validacion.acciones.sin_cambios??0],['Por revisar',resultado.validacion.acciones.revisar],['Hojas con errores',resultado.resumen.hojas_con_errores]] : [['Hojas',resultado.resumen.hojas],['Filas con datos',resultado.resumen.filas],['Con errores',resultado.resumen.filas_con_errores],['Con pendientes',resultado.resumen.filas_con_pendientes],['Sin observaciones',resultado.resumen.sin_observaciones]];
        for(const [etiqueta,valor] of indicadores) {
            const item=document.createElement('div');
            if(['Altas propuestas','Sin observaciones'].includes(etiqueta))item.className='inv-excel-metrica-ok';
            if(['Por revisar','Con pendientes'].includes(etiqueta)&&valor>0)item.className='inv-excel-metrica-warn';
            if(['Con errores','Hojas con errores'].includes(etiqueta)&&valor>0)item.className='inv-excel-metrica-error';
            const n=document.createElement('strong');n.textContent=String(valor);
            const label=document.createElement('span');label.textContent=etiqueta;
            item.append(n,label);resumen.append(item);
        }
        const hojas=campoLecturaExcelInventario('hojas');hojas.replaceChildren();
        const selector=campoLecturaExcelInventario('familia');selector.replaceChildren(new Option('Todas',''));
        for(const h of resultado.hojas) {
            const linea=document.createElement('div');
            linea.textContent=h.nombre+': '+h.filas+(h.filas===1?' fila':' filas')+(h.con_codigo?' · con código':' · sin columna código')+(h.errores.length?' · '+h.errores.join(' '):'');
            if(h.errores.length)linea.className='text-danger';
            hojas.append(linea);
            selector.add(new Option(h.nombre,h.nombre));
        }
        campoLecturaExcelInventario('filtro').value='todas';
        campoLecturaExcelInventario('resultado').hidden=false;
        if(resultado.validacion) {
            const info=resultado.validacion,lista=campoLecturaExcelInventario('catalogos-lista');lista.replaceChildren();
            for(const texto of [...info.categorias_nuevas.map(c=>'Categoría: '+c.familia+' / '+c.nombre),...info.marcas_nuevas.map(m=>'Marca: '+m)]) {
                const linea=document.createElement('div');linea.textContent=texto;lista.append(linea);
            }
            if(!lista.children.length)lista.textContent='No se proponen nuevos catálogos.';
            campoLecturaExcelInventario('catalogos').hidden=false;
            const estado=resumenValidacionExcel(resultado);
            estadoLecturaExcel(estado.tono,estado.titulo,estado.texto+' '+(info.puede_importar?'Puedes confirmar la importación.':(info.motivo||'Revisa los datos antes de importar.')));
            const importar=campoLecturaExcelInventario('importar');
            importar.hidden=!info.puede_importar;
            importar.disabled=!info.puede_importar;
            importar.textContent='Importar '+(info.acciones.nuevo+info.acciones.actualizar)+' productos';
            campoLecturaExcelInventario('accion-wrap').hidden=false;
            if(info.acciones.revisar>0)campoLecturaExcelInventario('accion').value='revisar';
            avisoLecturaExcel(estado.titulo,info.acciones.nuevo+' altas · '+info.acciones.actualizar+' actualizaciones · '+info.acciones.revisar+' por revisar · '+(info.acciones.sin_cambios??0)+' sin cambios');
        } else {
            estadoLecturaExcel(resultado.resumen.filas_con_errores||resultado.resumen.hojas_con_errores?'warning':'success','Lectura completada','Archivo leído. Pulsa Validar con inventario para comparar los datos; no se guardó ningún producto.');
        }
        modal.excelPuedeValidar=true;
        filtrarLecturaExcelInventario();
        modal.querySelector('.modal-body').scrollTop=0;
    } catch(e) {
        if(modal.isConnected&&secuencia===modal.excelSecuencia){
            modal.excelPuedeValidar=puedeReintentar;
            estadoLecturaExcel('error',validar?'No se pudo validar':'No se pudo analizar',e.message);
        }
    } finally {
        if(modal.isConnected&&secuencia===modal.excelSecuencia){
            boton.disabled=false;entrada.disabled=false;
            validarBoton.disabled=!modal.excelPuedeValidar;
            botonLecturaExcel(boton,'Analizar archivo','search');
            botonLecturaExcel(validarBoton,modal.excelDatos?.validacion?'Revalidar':'Validar con inventario','check2-circle');
        }
    }
}
function filtrarLecturaExcelInventario() {
    const modal=modalLecturaExcelInventario();
    if(!modal?.excelDatos)return;
    modal.excelPagina=1;
    renderLecturaExcelInventario();
}
function paginarLecturaExcelInventario(delta) {
    const modal=modalLecturaExcelInventario();
    if(!modal?.excelDatos)return;
    modal.excelPagina+=delta;renderLecturaExcelInventario();
}
function renderLecturaExcelInventario() {
    const modal=modalLecturaExcelInventario();
    if(!modal?.excelDatos)return;
    const familia=campoLecturaExcelInventario('familia').value;
    const filtro=campoLecturaExcelInventario('filtro').value;
    const accion=campoLecturaExcelInventario('accion').value;
    const filas=modal.excelDatos.filas.filter(f=>coincideRevisionExcel(f,familia,filtro,accion));
    const paginas=Math.max(1,Math.ceil(filas.length/25));
    modal.excelPagina=Math.min(paginas,Math.max(1,modal.excelPagina));
    const inicio=(modal.excelPagina-1)*25;
    const tbody=campoLecturaExcelInventario('filas');tbody.replaceChildren();
    tbody.closest('.inv-excel-tabla').scrollTop=0;
    for(const f of filas.slice(inicio,inicio+25)) {
        const d=f.datos,tr=document.createElement('tr');
        if(f.errores.length)tr.classList.add('inv-excel-fila-error');
        const valores=[[f.hoja,'Fila '+f.fila],[d.nombre??'Sin nombre',d.codigo??'Sin código',...(f.accion?[{nuevo:'Alta propuesta',actualizar:'Actualizar por código',revisar:'Revisar',sin_cambios:'Sin cambios'}[f.accion]]:[])],[d.categoria??'Sin categoría',d.marca??'Sin marca'],[d.unidad_medida??'Pendiente'],[d.precio_compra??'Pendiente'],[d.precio_venta??'Pendiente'],[d.ubicacion_estante??'Pendiente']];
        for(const [col,partes] of valores.entries()) {
            const td=document.createElement('td');
            partes.forEach((texto,i)=>{
                const linea=document.createElement(i?'small':'div');linea.textContent=String(texto);
                if(i)linea.className='text-muted d-block';
                if(col===1&&i===2&&f.accion)linea.className='inv-excel-chip inv-excel-accion-'+f.accion;
                if(col===5&&d.precio_venta!==null)linea.classList.add('inv-excel-precio');
                td.append(linea);
            });
            tr.append(td);
        }
        const observaciones=document.createElement('td');
        const detalle=document.createElement('details');
        const titulo=document.createElement('summary');titulo.textContent=f.errores.length?f.errores.length+(f.errores.length===1?' error':' errores'):f.pendientes.length?f.pendientes.length+(f.pendientes.length===1?' pendiente':' pendientes'):'Sin observaciones';
        titulo.className='inv-excel-chip '+(f.errores.length?'inv-excel-chip-error':f.pendientes.length?'inv-excel-chip-warn':'inv-excel-chip-ok');
        if(f.errores.length)detalle.open=true;
        detalle.append(titulo);
        const etiquetas={precio_compra:'Precio de compra',precio_venta:'Precio de venta',stock_actual:'Stock actual',stock_minimo:'Stock mínimo',unidad_medida:'Unidad de medida',ubicacion_estante:'Ubicación',marca:'Marca',categoria:'Categoría'};
        const legible=m=>m.replace(/^([a-z_]+) pendiente$/,(_,campo)=>(etiquetas[campo]||campo)+' pendiente');
        for(const mensaje of [...f.errores,...f.pendientes.map(legible),...(f.avisos||[]),...(f.candidatos||[]).map(p=>'Coincidencia: '+p.codigo+' · '+p.nombre+' · '+(p.marca||'Sin marca'))]){const linea=document.createElement('div');linea.textContent=mensaje;detalle.append(linea);}
        for(const campo of ['descripcion','stock_actual','stock_minimo','atributos'])if(d[campo]!==null){const linea=document.createElement('div');linea.textContent=campo+': '+d[campo];detalle.append(linea);}
        if(f.atributos_normalizados){const linea=document.createElement('div');linea.textContent='Atributos normalizados: '+Object.entries(f.atributos_normalizados).map(([k,val])=>k+'='+val).join('; ');detalle.append(linea);}
        observaciones.append(detalle);tr.append(observaciones);tbody.append(tr);
    }
    if(!filas.length){const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=8;td.textContent='No hay filas para mostrar.';tr.append(td);tbody.append(tr);}
    campoLecturaExcelInventario('pagina').textContent=(filas.length?inicio+1:0)+'–'+Math.min(inicio+25,filas.length)+' de '+filas.length+' filas · '+modal.excelPagina+'/'+paginas;
    campoLecturaExcelInventario('anterior').disabled=modal.excelPagina<=1;
    campoLecturaExcelInventario('siguiente').disabled=modal.excelPagina>=paginas;
}

function cancelarConfirmacionExcelInventario() {
    campoLecturaExcelInventario('confirmacion').hidden=true;
}
async function confirmarImportacionExcelInventario(confirmado=false) {
    const modal=modalLecturaExcelInventario();
    const info=modal?.excelDatos?.validacion;
    const archivo=campoLecturaExcelInventario('archivo').files[0];
    if(!info?.puede_importar||!info.firma||!archivo||modal.excelImportando)return;
    const {nuevo,actualizar}=info.acciones;
    if(!confirmado){
        campoLecturaExcelInventario('confirmacion-texto').textContent='Base: '+info.base_datos+' · '+nuevo+' altas · '+actualizar+' actualizaciones · '+(info.acciones.sin_cambios??0)+' sin cambios. Se conservarán los campos vacíos y los saldos existentes.';
        campoLecturaExcelInventario('confirmacion').hidden=false;
        campoLecturaExcelInventario('confirmar').focus();
        return;
    }
    cancelarConfirmacionExcelInventario();
    modal.excelImportando=true;
    const secuencia=modal.excelSecuencia;
    const boton=campoLecturaExcelInventario('importar');
    const controles=['archivo','leer','validar','importar'].map(campoLecturaExcelInventario);
    controles.forEach(el=>el.disabled=true);
    const impedirCerrar=e=>e.preventDefault();
    modal.addEventListener('hide.bs.modal',impedirCerrar);
    botonLecturaExcel(boton,'Importando…','',true);
    estadoLecturaExcel('neutral','Importación en curso','Guardando el catálogo en '+info.base_datos+'.');
    const datos=new FormData();datos.append('archivo',archivo);datos.append('firma',info.firma);
    try {
        const res=await fetch('/api/inventario/excel/importar',{method:'POST',headers:{Accept:'application/json'},body:datos});
        const resultado=await res.json();
        if(!res.ok)throw new Error(resultado.message||'No se pudo confirmar la importación.');
        if(!Number.isInteger(resultado.creados)||!Number.isInteger(resultado.actualizados)||!Number.isInteger(resultado.sin_cambios))throw new Error('Respuesta inesperada. Comprueba el inventario antes de reintentar.');
        datosProductosGlobal=null;
        if(!modal.isConnected||secuencia!==modal.excelSecuencia)return;
        modal.excelDatos=null;modal.excelPuedeValidar=false;
        campoLecturaExcelInventario('resultado').hidden=true;
        estadoLecturaExcel('success','Importación completada',resultado.creados+' productos creados · '+resultado.actualizados+' actualizados · '+resultado.sin_cambios+' sin cambios. Base: '+resultado.base_datos+'.');
        avisoLecturaExcel('Importación completada',resultado.creados+' productos nuevos.');
        botonLecturaExcel(boton,'Ver inventario','arrow-right');
        boton.onclick=()=>window.location.reload();
        boton.disabled=false;
        modal.addEventListener('hidden.bs.modal',()=>window.location.reload(),{once:true});
    } catch(e) {
        if(modal.isConnected&&secuencia===modal.excelSecuencia){
            modal.excelDatos=null;
            modal.excelPuedeValidar=true;
            campoLecturaExcelInventario('resultado').hidden=true;
            estadoLecturaExcel('error','No se confirmó la importación',e.message+' Vuelve a validar para comprobar el estado actual antes de reintentar.');
            boton.hidden=true;
            campoLecturaExcelInventario('archivo').disabled=false;
            campoLecturaExcelInventario('leer').disabled=false;
            campoLecturaExcelInventario('validar').disabled=false;
        }
    } finally {
        modal.removeEventListener('hide.bs.modal',impedirCerrar);
        modal.excelImportando=false;
    }
}

async function exportarExcelInventario(boton) {
    const anterior=boton.innerHTML;
    boton.disabled=true;botonLecturaExcel(boton,'Exportando…','',true);
    try {
        const res=await fetch('/api/inventario/excel/exportar',{headers:{Accept:'application/json'}});
        if(!res.ok){const error=await res.json();throw new Error(error.message||'No se pudo exportar.');}
        const blob=await res.blob(),url=URL.createObjectURL(blob),a=document.createElement('a');
        a.href=url;a.download=(res.headers.get('content-disposition')||'').match(/filename="?([^";]+)"?/)?.[1]||'INVENTARIO_PADCOYO.xlsx';
        document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),30000);
    } catch(e) {
        const modal=modalLecturaExcelInventario();
        if(modal){abrirLecturaExcelInventario();estadoLecturaExcel('error','No se pudo exportar',e.message);}
    } finally {boton.disabled=false;boton.innerHTML=anterior;}
}
