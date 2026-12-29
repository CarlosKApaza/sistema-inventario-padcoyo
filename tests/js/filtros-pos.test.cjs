const {test} = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
const c = vm.createContext({normalizarConsulta: v => String(v ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim()});
vm.runInContext(fs.readFileSync(path.join(__dirname, '../../public/js/pos/productos.js'), 'utf8'), c);
const productos = [
    {id:1,nombre:'Cemento IP-30',categoria_id:2,marca_id:1,categoria:{familia_id:1,nombre:'Cementos'}},
    {id:2,nombre:'Cemento IP-40',categoria_id:2,marca_id:2,categoria:{familia_id:1,nombre:'Cementos'}},
    {id:3,nombre:'Manguera',categoria_id:3,marca_id:2,categoria:{familia_id:2,nombre:'Mangueras'},atributos:{diametro:'6 mm'}},
    {id:4,nombre:'Producto legado',categoria_id:4,marca_id:null,categoria:{familia_id:null,nombre:'Sin familia'}},
];
function ids(q='',f={}) {
    c.lista = productos;
    c.consulta = q;
    c.filtros = {familia:[],categoria:[],marca:[],...f};
    return Array.from(vm.runInContext('lista.filter(p=>coincideFiltrosPOS(p,consulta,filtros)).map(p=>p.id)', c));
}
test('familia, categoria y marca se combinan sin perder legados al limpiar', () => {
    assert.deepEqual(ids(),[1,2,3,4]);
    assert.deepEqual(ids('',{familia:['1']}),[1,2]);
    assert.deepEqual(ids('',{familia:['1'],marca:['2']}),[2]);
    assert.deepEqual(ids('',{familia:['2'],categoria:['2']}),[]);
    assert.deepEqual(ids(),[1,2,3,4]);
});
test('seleccion multiple por grupo y busqueda contextual', () => {
    assert.deepEqual(ids('',{marca:['1','2'],categoria:['2','3']}),[1,2,3]);
    assert.deepEqual(ids('cemento ip-40',{familia:['1']}),[2]);
    assert.deepEqual(ids('6 mm',{marca:['2']}),[3]);
});
