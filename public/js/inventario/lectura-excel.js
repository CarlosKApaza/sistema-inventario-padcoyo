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
    modal.excelPagina=1;
    campoLecturaExcelInventario('resultado').hidden=true;
    campoLecturaExcelInventario('estado').textContent='';
    campoLecturaExcelInventario('leer').disabled=false;
    campoLecturaExcelInventario('validar').disabled=true;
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
    limpiarLecturaExcelInventario();
    const secuencia=modal.excelSecuencia;
    const estado=campoLecturaExcelInventario('estado');
    const boton=campoLecturaExcelInventario('leer');
    const entrada=campoLecturaExcelInventario('archivo');
    boton.disabled=true;entrada.disabled=true;
    estado.textContent=validar?'Comparando con el inventario de la base activa…':'Analizando las hojas del archivo…';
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
        const indicadores=resultado.validacion? [['Productos',resultado.resumen.filas],['Altas propuestas',resultado.validacion.acciones.nuevo],['Actualizaciones propuestas',resultado.validacion.acciones.actualizar],['Por revisar',resultado.validacion.acciones.revisar],['Hojas con errores',resultado.resumen.hojas_con_errores]] : [['Hojas',resultado.resumen.hojas],['Filas con datos',resultado.resumen.filas],['Con errores',resultado.resumen.filas_con_errores],['Con pendientes',resultado.resumen.filas_con_pendientes],['Sin observaciones',resultado.resumen.sin_observaciones]];
        for(const [etiqueta,valor] of indicadores) {
            const item=document.createElement('div');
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
            estado.textContent='Base activa: '+info.base_datos+'. Propuestas de revisión; no se guardó ningún producto. Unidades y categorías pendientes requieren adaptación del alta.';
        } else {
            estado.textContent='Lectura completada. Falta validar los catálogos y coincidencias con el inventario; no se guardó ningún producto.';
        }
        campoLecturaExcelInventario('validar').disabled=false;
        filtrarLecturaExcelInventario();
    } catch(e) {
        if(modal.isConnected&&secuencia===modal.excelSecuencia)estado.textContent=e.message;
    } finally {
        if(modal.isConnected&&secuencia===modal.excelSecuencia){boton.disabled=false;entrada.disabled=false;}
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
    const filas=modal.excelDatos.filas.filter(f=>(!familia||f.hoja===familia)&&(
        filtro==='todas'||(filtro==='errores'&&f.errores.length>0)||(filtro==='pendientes'&&!f.errores.length&&f.pendientes.length>0)||(filtro==='sin'&&!f.errores.length&&!f.pendientes.length)));
    const paginas=Math.max(1,Math.ceil(filas.length/25));
    modal.excelPagina=Math.min(paginas,Math.max(1,modal.excelPagina));
    const inicio=(modal.excelPagina-1)*25;
    const tbody=campoLecturaExcelInventario('filas');tbody.replaceChildren();
    for(const f of filas.slice(inicio,inicio+25)) {
        const d=f.datos,tr=document.createElement('tr');
        const valores=[[f.hoja,'Fila '+f.fila],[d.nombre??'Sin nombre',d.codigo??'Sin código',...(f.accion?[{nuevo:'Alta propuesta',actualizar:'Actualizar por código',revisar:'Revisar'}[f.accion]]:[])],[d.categoria??'Sin categoría',d.marca??'Sin marca'],[d.unidad_medida??'Pendiente'],[d.precio_compra??'Pendiente'],[d.precio_venta??'Pendiente'],[d.ubicacion_estante??'Pendiente']];
        for(const partes of valores) {
            const td=document.createElement('td');
            partes.forEach((texto,i)=>{const linea=document.createElement(i?'small':'div');linea.textContent=String(texto);if(i)linea.className='text-muted d-block';td.append(linea);});
            tr.append(td);
        }
        const observaciones=document.createElement('td');
        const detalle=document.createElement('details');
        const titulo=document.createElement('summary');titulo.textContent=f.errores.length?f.errores.length+(f.errores.length===1?' error':' errores'):f.pendientes.length?f.pendientes.length+(f.pendientes.length===1?' pendiente':' pendientes'):'Sin observaciones';
        if(f.errores.length)titulo.className='text-danger';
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
