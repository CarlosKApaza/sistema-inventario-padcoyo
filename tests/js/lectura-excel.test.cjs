const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const vm=require('node:vm');
const path=require('node:path');
const ctx=vm.createContext({});
vm.runInContext(fs.readFileSync(path.join(__dirname,'../../public/js/inventario/lectura-excel.js'),'utf8'),ctx);
test('validación con observaciones confirma base y conteos sin prometer escritura',()=>{
    const s=ctx.resumenValidacionExcel({validacion:{base_datos:'padcoyo_2027',acciones:{nuevo:74,actualizar:0,revisar:1}},resumen:{hojas_con_errores:0}});
    assert.equal(s.tono,'warning');
    assert.match(s.titulo,/completada/);
    assert.match(s.texto,/padcoyo_2027/);
    assert.match(s.texto,/74 altas propuestas/);
    assert.match(s.texto,/No se guardó ningún producto/);
});
test('validación limpia y errores de hoja tienen estados distintos',()=>{
    const r={validacion:{base_datos:'prueba',acciones:{nuevo:1,actualizar:0,revisar:0}},resumen:{hojas_con_errores:0}};
    assert.equal(ctx.resumenValidacionExcel(r).tono,'success');
    r.resumen.hojas_con_errores=1;
    assert.equal(ctx.resumenValidacionExcel(r).tono,'warning');
});
test('combina familia revisión y acción sin confundir pendientes con errores',()=>{
    const fila={hoja:'Ferretería',accion:'nuevo',errores:[],pendientes:['stock pendiente']};
    assert.equal(ctx.coincideRevisionExcel(fila,'Ferretería','pendientes','nuevo'),true);
    assert.equal(ctx.coincideRevisionExcel(fila,'Limpieza','pendientes','nuevo'),false);
    assert.equal(ctx.coincideRevisionExcel(fila,'','errores','nuevo'),false);
    assert.equal(ctx.coincideRevisionExcel(fila,'','todas','revisar'),false);
    fila.errores=['unidad inválida'];fila.accion='revisar';
    assert.equal(ctx.coincideRevisionExcel(fila,'','errores','revisar'),true);
    assert.equal(ctx.coincideRevisionExcel(fila,'','pendientes','revisar'),false);
});
