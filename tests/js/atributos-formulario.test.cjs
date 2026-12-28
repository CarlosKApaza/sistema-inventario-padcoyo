const {test} = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
const c = vm.createContext({});
vm.runInContext(fs.readFileSync(path.join(__dirname, '../../public/js/inventario/inventario.js'), 'utf8'), c);

test('normaliza etiquetas y conserva medidas literales', () => {
    assert.equal(vm.runInContext("prepararAtributosProducto([['Diámetro comercial','1/4\"'],['Número','6'],['','']])", c),
        'diametro_comercial=1/4"; numero=6');
});
test('rechaza claves duplicadas, incompletas y separadores', () => {
    assert.throws(() => vm.runInContext("prepararAtributosProducto([['Diámetro','6'],['diametro','8']])", c), /duplicado/);
    assert.throws(() => vm.runInContext("prepararAtributosProducto([['color','']])", c), /valor/);
    assert.throws(() => vm.runInContext("prepararAtributosProducto([['color','a;b']])", c), /valor/);
});
