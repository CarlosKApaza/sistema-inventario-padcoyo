const {test} = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
const c = vm.createContext({normalizarConsulta: v => String(v ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim()});
vm.runInContext(fs.readFileSync(path.join(__dirname, '../../public/js/inventario/inventario.js'), 'utf8'), c);
c.productos = [
    {id:1,nombre:'Cemento',categoria_id:1,categoria:{familia_id:1},marca_id:1,stock_actual:50,stock_minimo:10,existencias:[{deposito_id:1,deposito:{nombre:'Tienda Principal'},cantidad:50}]},
    {id:2,nombre:'Fierro',categoria_id:2,categoria:{familia_id:1},marca_id:2,stock_actual:3,stock_minimo:5,existencias:[{deposito_id:2,cantidad:3}]},
    {id:3,nombre:'Manguera',categoria_id:3,categoria:{familia_id:2},marca_id:2,stock_actual:null,existencias:[{deposito_id:1,cantidad:null}],atributos:{diametro:'6 mm'}},
    {id:4,nombre:'Legado',categoria_id:4,categoria:{familia_id:null},marca_id:null,stock_actual:0,ubicacion_estante:'Tienda Principal',existencias:[]},
    {id:5,nombre:'Cerámica',stock_actual:4,stock_minimo:null,existencias:[{deposito_id:1,cantidad:0},{deposito_id:2,cantidad:4}]}
];
function ids(q='', filtros={}) {
    c.q=q; c.filtros=filtros;
    return Array.from(vm.runInContext('productos.filter(p=>coincideFiltrosInventario(p,q,filtros)).map(p=>p.id)', c));
}
test('combina familias, categorias y marcas sin perder productos sin clasificacion', () => {
    assert.deepEqual(ids(),[1,2,3,4,5]);
    assert.deepEqual(ids('',{familia:['1'],marca:['2']}),[2]);
    assert.deepEqual(ids('',{categoria:['1','3'],marca:['1','2']}),[1,3]);
    assert.deepEqual(ids('',{familia:['sin_registro'],marca:['sin_registro']}),[4,5]);
});
test('ubicacion usa relaciones, no texto legado ni cantidad positiva', () => {
    assert.deepEqual(ids('',{ubicacion:['1']}),[1,3,5]);
    assert.deepEqual(ids('',{ubicacion:['1','2']}),[1,2,3,5]);
    assert.deepEqual(ids('',{ubicacion:['sin_registro']}),[4]);
    assert.deepEqual(ids('tienda principal'),[1,4]);
});
test('stock desconocido, cero, bajo y disponible se distinguen', () => {
    assert.deepEqual(ids('',{stock:['pendiente']}),[3]);
    assert.deepEqual(ids('',{stock:['agotado']}),[4]);
    assert.deepEqual(ids('',{stock:['bajo']}),[2]);
    assert.deepEqual(ids('',{stock:['disponible']}),[1,5]);
    assert.deepEqual(ids('6 mm',{stock:['pendiente'],ubicacion:['1']}),[3]);
    assert.deepEqual(ids('ceramica',{stock:['disponible']}),[5]);
});
