const {test} = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
const c = vm.createContext({});
vm.runInContext(fs.readFileSync(path.join(__dirname, '../../public/js/inventario/inventario.js'),'utf8'),c);
function run(expr) { return JSON.parse(JSON.stringify(vm.runInContext(expr,c))); }
test('resumen global distingue cero, pendiente, bajo y disponible',()=>{
    assert.deepEqual(run("calcularResumenInventario([{stock_actual:0},{stock_actual:null},{stock_actual:'3.5',stock_minimo:4},{stock_actual:5,stock_minimo:null}])"),{productos:4,bajo:1,agotado:1,pendiente:1});
    assert.deepEqual(run('calcularResumenInventario([])'),{productos:0,bajo:0,agotado:0,pendiente:0});
});
test('confirmacion exige unidad, cantidades conocidas, ubicaciones unicas y validas',()=>{
    c.fila={id:'1',cantidad:'0',valida:true};
    assert.equal(run('permiteConfirmarExistencias([fila],true)'),true);
    assert.equal(run('permiteConfirmarExistencias([fila],false)'),false);
    assert.equal(run('permiteConfirmarExistencias([],true)'),false);
    assert.equal(run('permiteConfirmarExistencias([fila,fila],true)'),false);
    assert.equal(run("permiteConfirmarExistencias([{...fila,cantidad:''}],true)"),false);
    assert.equal(run("permiteConfirmarExistencias([{...fila,id:''}],true)"),false);
    assert.equal(run("permiteConfirmarExistencias([{...fila,valida:false}],true)"),false);
});
