function inicializarCatalogos() {
    const area = document.getElementById('cat-workspace');
    if (!area || area.dataset.listo) return;
    area.dataset.listo = '1';
    const el = id => document.getElementById('cat-'+id);
    const modal = el('modal'), form = el('form'), inicio = document.getElementById('ajustes-inicio');
    if (!inicio) return;
    let tipo = 'familia', registros = [], familias = [], editando = null, secuencia = 0;
    const nombres = {familia:'familia',categoria:'categoría',marca:'marca',unidad:'unidad',deposito:'ubicación'};
    const referencia = {familia:'referencias',categoria:'productos',marca:'productos',unidad:'productos',deposito:'existencias'};
    async function api(ruta, metodo='GET', datos) {
        const res = await fetch('/api/catalogos/'+ruta,{method:metodo,headers:{Accept:'application/json','Content-Type':'application/json'},
            ...(datos ? {body:JSON.stringify(datos)} : {})});
        const cuerpo = await res.json();
        if (!res.ok) {
            const e = new Error(res.status===403?'Administración disponible solo desde la computadora local.':cuerpo.message || 'No se pudo completar la operación.');
            e.cuerpo=cuerpo; throw e;
        }
        return cuerpo;
    }
    function render() {
        const q = normalizarConsulta(el('buscar').value), tbody=el('filas');
        const mostrarInfo = ['categoria','unidad','deposito'].includes(tipo);
        el('info-col').hidden = !mostrarInfo;
        el('info-col').textContent = tipo==='categoria'?'Familia':tipo==='deposito'?'Código / tipo':'Código / precisión';
        tbody.replaceChildren();
        const filas=registros.filter(r=>normalizarConsulta([r.nombre,r.codigo,familias.find(f=>f.id===r.familia_id)?.nombre].join(' ')).includes(q));
        for(const r of filas) {
            const tr=document.createElement('tr');
            const info=tipo==='categoria' ? familias.find(f=>f.id===r.familia_id)?.nombre || 'Sin familia'
                : tipo==='unidad' ? r.codigo+' · '+r.decimales+' decimales'
                : tipo==='deposito' ? r.codigo+' · '+(r.tipo==='tienda'?'Tienda':'Depósito') : '—';
            const ref = r.referencias===1 ? {familia:'referencia',categoria:'producto',marca:'producto',unidad:'producto',deposito:'existencia'}[tipo] : referencia[tipo];
            for(const valor of [r.nombre,...(mostrarInfo?[info]:[]),r.referencias+' '+ref,r.activo?'Activo':'Inactivo']) {
                const td=document.createElement('td');td.textContent=valor;tr.append(td);
            }
            const td=document.createElement('td');
            for(const [icono,titulo,accion,disabled] of [['pencil','Editar',()=>abrir(r),false],['trash','Eliminar',()=>eliminar(r),r.referencias>0||r.protegida]]) {
                const b=document.createElement('button');b.type='button';b.className='inv-icon-button';b.title=disabled?'Protegido o con referencias':titulo;
                b.setAttribute('aria-label',titulo+' '+r.nombre);b.disabled=disabled;b.innerHTML='<i class="bi bi-'+icono+'" aria-hidden="true"></i>';b.onclick=accion;td.append(b);
            }
            tr.append(td);tbody.append(tr);
        }
        if (!filas.length) {const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=mostrarInfo?5:4;td.textContent='No hay registros para mostrar.';tr.append(td);tbody.append(tr);}
        el('mensaje').textContent=filas.length+' de '+registros.length+' registros';
    }
    async function cargar() {
        const n=++secuencia;registros=[];el('nuevo').disabled=true;el('filas').replaceChildren();el('mensaje').textContent='Cargando…';
        try {const data=await api(tipo);if(!area.isConnected||n!==secuencia)return;registros=data.registros;familias=data.familias;render();el('nuevo').disabled=false;}
        catch(e){if(area.isConnected&&n===secuencia)el('mensaje').textContent=e.message;}
    }
    function abrir(r=null) {
        editando=r; form.reset();el('titulo').textContent=(r?'Editar ':'Crear ')+nombres[tipo];el('form-error').textContent='';
        el('nombre').value=r?.nombre??'';el('nombre').maxLength=tipo==='unidad'?80:100;
        const familia=el('familia');familia.replaceChildren(new Option('Sin familia',''));
        for(const f of familias.filter(x=>x.activo||x.id===r?.familia_id))familia.add(new Option(f.nombre,f.id));
        familia.value=String(r?.familia_id??'');familia.required=tipo==='categoria'&&!r;
        el('familia-campo').hidden=tipo!=='categoria';
        el('codigo-campo').hidden=!['unidad','deposito'].includes(tipo);el('codigo').value=r?.codigo??'';el('codigo').disabled=!!r;el('codigo-nota').hidden=!r;
        el('codigo').required=!r&&['unidad','deposito'].includes(tipo);el('codigo').maxLength=tipo==='unidad'?12:30;
        el('decimales-campo').hidden=tipo!=='unidad';el('decimales').value=String(r?.decimales??0);el('decimales').disabled=!!r;
        el('deposito-campo').hidden=tipo!=='deposito';el('deposito-tipo').value=r?.tipo??'tienda';el('deposito-tipo').disabled=!!r && r.referencias>0;
        el('tipo-nota').hidden=!el('deposito-tipo').disabled;
        el('activo-campo').hidden=!r;el('activo').checked=r?.activo??true;el('activo').disabled=!!r?.protegida;
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }
    form.addEventListener('submit',async e=>{
        e.preventDefault(); const r=editando, datos={nombre:el('nombre').value.trim()};
        if(tipo==='categoria')datos.familia_id=el('familia').value||null;
        if(r) {
            datos.activo=el('activo').checked;
            if(tipo==='deposito'&&!el('deposito-tipo').disabled)datos.tipo=el('deposito-tipo').value;
            if(tipo==='categoria'&&String(datos.familia_id??'')!==String(r.familia_id??'')&&r.referencias>0) {
                if(!confirm('Esta modificación reclasificará '+r.referencias+' productos. ¿Continuar?'))return;
                datos.confirmar_reclasificacion=true;
            }
        } else {
            if(['unidad','deposito'].includes(tipo))datos.codigo=el('codigo').value.trim();
            if(tipo==='unidad')datos.decimales=Number(el('decimales').value);
            if(tipo==='deposito')datos.tipo=el('deposito-tipo').value;
        }
        el('guardar').disabled=true;el('form-error').textContent='';
        try {
            try{await api(tipo+(r?'/'+r.id:''),r?'PATCH':'POST',datos);}
            catch(e){if(!r&&e.cuerpo?.categoria_legada&&confirm(e.message+' ¿Vincular?')){datos.vincular_legada=true;await api(tipo,'POST',datos);}else throw e;}
            datosProductosGlobal=null;bootstrap.Modal.getOrCreateInstance(modal).hide();await cargar();
        } catch(e){el('form-error').textContent=e.message;} finally{el('guardar').disabled=false;}
    });
    async function eliminar(r) {
        if(!confirm('¿Eliminar "'+r.nombre+'"? Esta acción no se puede deshacer.'))return;
        try{await api(tipo+'/'+r.id,'DELETE');datosProductosGlobal=null;await cargar();}catch(e){el('mensaje').textContent=e.message;}
    }
    const tabs=[...area.querySelectorAll('[data-cat-tipo]')];
    const altas={familia:'Nueva familia',categoria:'Nueva categoría',marca:'Nueva marca',unidad:'Nueva unidad',deposito:'Nueva ubicación'};
    function seleccionar(nuevo) {
        tipo=nuevo;
        for(const x of tabs)x.setAttribute('aria-pressed',String(x.dataset.catTipo===tipo));
        el('nuevo').innerHTML='<i class="bi bi-plus-lg" aria-hidden="true"></i> '+altas[tipo];
        el('buscar').value='';
        cargar();
    }
    let origen=null;
    for(const b of inicio.querySelectorAll('[data-ajuste]'))b.onclick=()=>{
        origen=b;
        const establecimientos=b.dataset.ajuste==='establecimientos';
        inicio.hidden=true;area.hidden=false;el('tabs').hidden=establecimientos;
        el('seccion').textContent=establecimientos?'Establecimientos':'Catálogos';
        seleccionar(establecimientos?'deposito':'familia');
        el('volver').focus();
    };
    el('volver').onclick=()=>{
        ++secuencia;registros=[];area.hidden=true;inicio.hidden=false;origen?.focus();
    };
    for(const b of tabs)b.onclick=()=>seleccionar(b.dataset.catTipo);
    el('buscar').oninput=render;el('nuevo').onclick=()=>abrir();
}
