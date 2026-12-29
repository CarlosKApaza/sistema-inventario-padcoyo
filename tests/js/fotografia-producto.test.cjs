const {test} = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
const c = vm.createContext({});
vm.runInContext(fs.readFileSync(path.join(__dirname, '../../public/js/inventario/inventario.js'), 'utf8'), c);

test('fotografía admite formatos y tamaño del backend', () => {
    for (const type of ['image/jpeg', 'image/png', 'image/webp']) {
        assert.equal(vm.runInContext('validarFotoProducto('+JSON.stringify({type,size:5*1024*1024})+')', c), '');
    }
    assert.match(vm.runInContext("validarFotoProducto({type:'image/gif',size:100})", c), /JPG/);
    assert.match(vm.runInContext("validarFotoProducto({type:'image/png',size:5242881})", c), /5 MB/);
    assert.equal(vm.runInContext('validarFotoProducto(null)', c), '');
});
