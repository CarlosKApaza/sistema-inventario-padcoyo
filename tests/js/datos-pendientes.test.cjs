const {test} = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');

function cargar() {
    const c = vm.createContext({carrito: [], datosProductosGlobal: [], document: {getElementById: () => null}});
    for (const archivo of ['inventario/inventario.js', 'pos/productos.js', 'pos/carrito.js']) {
        vm.runInContext(fs.readFileSync(path.join(__dirname, '../../public/js', archivo), 'utf8'), c);
    }
    return c;
}

test('inventario distingue valores pendientes de ceros', () => {
    const c = cargar();
    assert.equal(vm.runInContext('precioInventario(null)', c), 'Por confirmar');
    assert.equal(vm.runInContext("precioInventario('')", c), 'Por confirmar');
    assert.equal(vm.runInContext('precioInventario(0)', c), 'Bs. 0.00');
    assert.equal(vm.runInContext('estadoStockInventario({stock_actual:null}).texto', c), 'Por inventariar');
    assert.equal(vm.runInContext('estadoStockInventario({stock_actual:0}).texto', c), '0');
    assert.equal(vm.runInContext('estadoStockInventario({stock_actual:1,stock_minimo:null}).clase', c), 'bg-secondary');
    assert.equal(vm.runInContext('estadoStockInventario({stock_actual:1,stock_minimo:2}).clase', c), 'bg-warning text-dark');
});

test('POS bloquea precio o stock pendientes y precio cero', () => {
    const c = cargar();
    vm.runInContext("datosProductosGlobal = [{id:1,precio_venta:null,stock_actual:10},{id:2,precio_venta:12.5,stock_actual:null},{id:3,precio_venta:0,stock_actual:10},{id:4,precio_venta:12.5,stock_actual:0}]", c);
    for (const id of [1,2,3,4]) {
        assert.equal(vm.runInContext('agregarAlCarrito('+id+',1)', c), false);
    }
    assert.equal(vm.runInContext('stockProductoPOS(obtenerProductoPOS(2))', c), null);
    assert.equal(vm.runInContext('stockProductoPOS(obtenerProductoPOS(4))', c), 0);
    assert.equal(vm.runInContext('mensajePrecioPOS(obtenerProductoPOS(3))', c), 'Precio cero (no vendible)');
    assert.equal(vm.runInContext('carrito.length', c), 0);
});

test('modo cotizacion admite stock pendiente sin admitir precio o unidad pendientes', () => {
    const c=cargar();
    vm.runInContext("datosProductosGlobal=[{id:1,nombre:'Cemento',unidad_medida:'BL',precio_venta:90,stock_actual:null},{id:2,unidad_medida:null,precio_venta:12,stock_actual:null},{id:3,unidad_medida:'BL',precio_venta:null,stock_actual:null}]",c);
    assert.equal(vm.runInContext('agregarAlCarrito(1,2)',c),false);
    vm.runInContext('cambiarModoCotizacionPOS({checked:true})',c);
    assert.equal(vm.runInContext('agregarAlCarrito(1,2)',c),true);
    assert.equal(vm.runInContext('agregarAlCarrito(2,1)',c),false);
    assert.equal(vm.runInContext('agregarAlCarrito(3,1)',c),false);
    assert.equal(vm.runInContext('stockProductoPOS(obtenerProductoPOS(1))',c),null);
    vm.runInContext('cambiarModoCotizacionPOS({checked:false})',c);
    assert.equal(vm.runInContext('modoCotizacionPOS',c),true);
    vm.runInContext('vaciarCarrito(); cambiarModoCotizacionPOS({checked:false})',c);
    assert.equal(vm.runInContext('agregarAlCarrito(1,1)',c),false);
});
