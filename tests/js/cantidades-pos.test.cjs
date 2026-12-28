const {test} = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
function cargar() {
    const contexto = vm.createContext({carrito: [], datosProductosGlobal: [], document: {getElementById: () => null}});
    for (const archivo of ['productos.js', 'carrito.js']) {
        vm.runInContext(fs.readFileSync(path.join(__dirname, '../../public/js/pos', archivo), 'utf8'), contexto);
    }
    return contexto;
}
test('cantidad fraccionaria exacta, stock y unidad indivisible', () => {
    const c = cargar();
    vm.runInContext("datosProductosGlobal = [{id:1, nombre:'Clavo', codigo:'C', precio_venta:12.5, stock_actual:'25.500', unidad_normalizada:{decimales:3}},{id:2, nombre:'Bolsa', precio_venta:80, stock_actual:10, unidad_normalizada:{decimales:0}}]", c);
    assert.equal(vm.runInContext('agregarAlCarrito(1, 0.1) && agregarAlCarrito(1, 0.2)', c), true);
    assert.equal(vm.runInContext('carrito[0].cantidad', c), 0.3);
    assert.equal(vm.runInContext('cantidadDisponiblePOS(obtenerProductoPOS(1))', c), 25.2);
    assert.equal(vm.runInContext('agregarAlCarrito(2, 1.5)', c), false);
    assert.equal(vm.runInContext('agregarAlCarrito(1, 26)', c), false);
});
test('subtotal redondeado por línea en centavos', () => {
    const c = cargar();
    assert.equal(vm.runInContext('subtotalCentavosPOS(12.5, 0.75)', c), 938);
    assert.equal(vm.runInContext("calcularResumenCarrito([{precio:12.5,cantidad:.25},{precio:12.5,cantidad:.75}], 'porcentaje', 0).total", c), 1251);
});
