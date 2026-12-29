const {test} = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
const c = vm.createContext({normalizarConsulta: v => String(v ?? '').toLowerCase().trim()});
vm.runInContext(fs.readFileSync(path.join(__dirname, '../../public/js/inventario/inventario.js'), 'utf8'), c);
function paginar(n,p,t) {
    const r=vm.runInContext('paginarInventario(Array.from({length:'+n+'},(_,i)=>i+1),'+p+','+t+')',c);
    return JSON.parse(JSON.stringify(r));
}
test('pagina completa y ultima pagina parcial',()=>{
    assert.deepEqual(paginar(25,3,10),{pagina:3,paginas:3,desde:21,hasta:25,filas:[21,22,23,24,25]});
    assert.equal(paginar(25,1,10).filas.length,10);
});
test('recalcula limites al filtrar o eliminar y admite resultado vacio',()=>{
    assert.deepEqual(paginar(4,7,10),{pagina:1,paginas:1,desde:1,hasta:4,filas:[1,2,3,4]});
    assert.deepEqual(paginar(0,4,10),{pagina:1,paginas:1,desde:0,hasta:0,filas:[]});
});
test('opciones 10 25 50 y normalizacion de limites',()=>{
    assert.equal(paginar(55,2,50).filas.length,5);
    assert.equal(paginar(55,2,25).desde,26);
    assert.equal(paginar(55,0,17).filas.length,25);
});
