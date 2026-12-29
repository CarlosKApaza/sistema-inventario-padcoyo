function inicializarCatalogos() {
    const area = document.getElementById('cat-workspace');
    if (!area || area.dataset.listo) return;
    area.dataset.listo = '1';
    const el = id => document.getElementById('cat-'+id);
    const modal = el('modal'), form = el('form');
    let tipo = 'familia', registros = [], familias = [], editando = null, secuencia = 0;
    const nombres = {familia:'familia',categoria:'categoría',marca:'marca',unidad:'unidad',deposito:'ubicación'};
    const referencia = {familia:'categorías',categoria:'productos',marca:'productos',unidad:'productos',deposito:'existencias'};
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
        tbody.replaceChildren();
        const filas=registros.filter(r=>normalizarConsulta([r.nombre,r.codigo,familias.find(f=>f.id===r.familia_id)?.nombre].join(' ')).includes(q));
        for(const r of filas) {
            const tr=document.createElement('tr');
            const info=tipo==='categoria' ? familias.find(f=>f.id===r.familia_id)?.nombre || 'Sin familia'
                : tipo==='unidad' ? r.codigo+' · '+r.decimales+' decimales'
                : tipo==='deposito' ? r.codigo+' · '+r.tipo : '—';
            for(const valor of [r.nombre,info,r.referencias+' '+referencia[tipo],r.activo?'Activo':'Inactivo']) {
                const td=document.createElement('td');td.textContent=valor;tr.append(td);
            }
            const td=document.createElement('td');
            for(const [icono,titulo,accion,disabled] of [['pencil','Editar',()=>abrir(r),false],['trash','Eliminar',()=>eliminar(r),r.referencias>0||r.protegida]]) {
                const b=document.createElement('button');b.type='button';b.className='inv-icon-button';b.title=disabled?'Protegido o con referencias':titulo;
                b.setAttribute('aria-label',titulo+' '+r.nombre);b.disabled=disabled;b.innerHTML='<i class="bi bi-'+icono+'" aria-hidden="true"></i>';b.onclick=accion;td.append(b);
            }
            tr.append(td);tbody.append(tr);
        }
        if (!filas.length) {const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=5;td.textContent='No hay registros para mostrar.';tr.append(td);tbody.append(tr);}
        el('mensaje').textContent=filas.length+' de '+registros.length+' registros';
    }
    async function cargar() {
        const n=++secuencia;el('nuevo').disabled=true;el('filas').replaceChildren();el('mensaje').textContent='Cargando…';
        try {const data=await api(tipo);if(!area.isConnected||n!==secuencia)return;registros=data.registros;familias=data.familias;render();el('nuevo').disabled=false;}
        catch(e){if(area.isConnected&&n===secuencia)el('mensaje').textContent=e.message;}
    }
    function abrir(r=null) {
        editando=r; form.reset();el('titulo').textContent=(r?'Editar ':'Nueva/o ')+nombres[tipo];el('form-error').textContent='';
        el('nombre').value=r?.nombre??'';el('nombre').maxLength=tipo==='unidad'?80:100;
        const familia=el('familia');familia.replaceChildren(new Option('Sin familia',''));
        for(const f of familias.filter(x=>x.activo||x.id===r?.familia_id))familia.add(new Option(f.nombre,f.id));
        familia.value=String(r?.familia_id??'');familia.required=tipo==='categoria'&&!r;
        el('familia-campo').hidden=tipo!=='categoria';
        el('codigo-campo').hidden=!['unidad','deposito'].includes(tipo);el('codigo').value=r?.codigo??'';el('codigo').disabled=!!r;
        el('codigo').required=!r&&['unidad','deposito'].includes(tipo);el('codigo').maxLength=tipo==='unidad'?12:40;
        el('decimales-campo').hidden=tipo!=='unidad';el('decimales').value=String(r?.decimales??0);el('decimales').disabled=!!r;
        el('deposito-campo').hidden=tipo!=='deposito';el('deposito-tipo').value=r?.tipo??'tienda';el('deposito-tipo').disabled=!!r;
        el('activo-campo').hidden=!r;el('activo').checked=r?.activo??true;el('activo').disabled=!!r?.protegida;
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }
    form.addEventListener('submit',async e=>{
        e.preventDefault(); const r=editando, datos={nombre:el('nombre').value.trim()};
        if(tipo==='categoria')datos.familia_id=el('familia').value||null;
        if(r) {
            datos.activo=el('activo').checked;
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
    for(const b of area.querySelectorAll('[data-cat-tipo]'))b.onclick=()=>{tipo=b.dataset.catTipo;for(const x of area.querySelectorAll('[data-cat-tipo]'))x.setAttribute('aria-pressed',String(x===b));el('buscar').value='';cargar();};
    el('buscar').oninput=render;el('nuevo').onclick=()=>abrir();cargar();
}
