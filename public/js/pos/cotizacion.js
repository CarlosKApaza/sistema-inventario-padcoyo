function abrirModalCotizar() {
    // 1. Validamos si el carrito está vacío primero
    if (!carrito || carrito.length === 0) {
        alert("⚠️ El carrito está vacío. Agrega algunos productos antes de cotizar.");
        return;
    }

    // 2. Abrimos el modal de forma limpia usando la instancia en vivo
    document.getElementById('cotizar-cliente-nombre').value = '';
    document.getElementById('cotizar-cliente-contacto').value = '';

    const modalInstancia = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCotizacionCliente'));
    modalInstancia.show();
}


// funcion para generar la cotizacion sin afectar ld BD
function procesarGenerarCotizacion() {
    const nombreCliente = document.getElementById('cotizar-cliente-nombre').value.trim() || "Cliente Particular";
    const contactoCliente = document.getElementById('cotizar-cliente-contacto').value.trim() || "No registrado";

    const modalInstancia = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCotizacionCliente'));
    modalInstancia.hide();

    const hoy = new Date();
    const fechaEmision = hoy.toLocaleDateString('es-BO', { day: '2-digit', month: '2-digit', year: 'numeric' });

    const fechaLimite = new Date();
    fechaLimite.setDate(hoy.getDate() + 2);
    const fechaVencimiento = fechaLimite.toLocaleDateString('es-BO', { day: '2-digit', month: '2-digit', year: 'numeric' });

    const nroCotizacion = "COT-" + hoy.getFullYear() + "-" + Math.floor(1000 + Math.random() * 9000);

    let totalNeto = carrito.reduce((sum, item) => sum + (item.precio * item.cantidad), 0);

    let filasProductosHTML = "";
    carrito.forEach((item, index) => {
        let subtotal = item.precio * item.cantidad;
        filasProductosHTML += `
            <tr class="producto-fila" style="border-bottom: 1px solid #ddd; ${index % 2 === 0 ? '' : 'background-color: #f9f9f9;'}">
                <td class="celda-cantidad" contenteditable="true" style="padding: 10px; font-size: 10pt; font-weight: bold; text-align: center; background-color: #fffde7;">${item.cantidad}</td>
                
                <td style="padding: 10px; font-size: 10pt; text-align: center; color: #4a5568; font-weight: 500;">${item.codigo || 'S/C'}</td>
                
                <td style="padding: 10px; font-size: 10pt; text-align: left;"><strong>${item.nombre}</strong></td>
                
                <td style="padding: 10px; font-size: 10pt; text-align: right;">Bs. <span class="celda-precio" contenteditable="true" style="font-weight: 500; background-color: #fffde7; padding: 2px 4px; border-radius: 3px;">${item.precio.toFixed(2)}</span></td>
                
                <td style="padding: 10px; font-size: 10pt; text-align: right; font-weight: bold;">Bs. <span class="celda-importe">${subtotal.toFixed(2)}</span></td>
            </tr>
        `;
    });

    const urlLogo = window.location.origin + '/img/icono%20padcoyo.jpeg';

    const ventanaImpresion = window.open('', '_blank');
    ventanaImpresion.document.write(`
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <title>Cotización ${nroCotizacion}</title>
            <style>
                body { font-family: Arial, sans-serif; color: #000; margin: 0; padding: 20px; }
                .no-print { background: #f1f5f9; padding: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; border: 1px solid #cbd5e1; font-family: sans-serif;}
                
                /* 🔥 TRUCO MAESTRO: Forzamos al navegador a imprimir los fondos negros y cremas */
                @media print {
                    body { margin: 0; padding: 0; }
                    .no-print { display: none; }
                    * {
                        -webkit-print-color-adjust: exact !important;
                        print-color-adjust: exact !important;
                    }
                    .celda-cantidad, .celda-precio { background-color: transparent !important; }
                }
            </style>
        </head>
        <body>
            <div class="no-print" contenteditable="false">
                <span style="font-size: 10pt; font-weight: 500; color: #475569;">
                    ✏️ <strong>Presupuesto Interactivo:</strong> Modifica las cantidades o precios en las celdas marcadas. ¡El total se recalcula solo!
                </span>
                <button onclick="window.print();" style="background: #000; color: white; border: none; padding: 8px 20px; font-weight: bold; cursor: pointer; border-radius: 4px;">🖨️ Imprimir PDF / Guardar</button>
            </div>

            <div style="max-width: 800px; margin: 0 auto;">
                
                <div style="display: flex; justify-content: space-between; border-bottom: 2px solid #000; padding-bottom: 15px; margin-bottom: 15px;">
                    <div style="width: 25%; display: flex; align-items: center;">
                        <img src="${urlLogo}" alt="Logo Epico y Familia" style="max-width: 100%; height: auto;">
                    </div>
                    <div style="width: 45%; font-size: 9pt; line-height: 1.4; padding-left: 20px;" contenteditable="true">
                        <strong>Emisor:</strong><br>
                        EPICO & FAMILIA<br>
                        Proveedor de Material de Construcción<br>
                        Avenida Libertadores de America, Padcoyo<br>
                        Propietario: Epifanio Apaza Quispe<br>
                        Cel: +591 71196057
                    </div>
                    <div style="width: 30%; text-align: right; font-size: 9pt; line-height: 1.4;" contenteditable="true">
                        <strong>FOLIO COTIZACIÓN:</strong><br>
                        <span style="font-size: 11pt;">${nroCotizacion}</span><br><br>
                        <strong>Fecha Emisión:</strong> ${fechaEmision}<br>
                        <strong>Válido Hasta:</strong> ${fechaVencimiento}
                    </div>
                </div>

                <div style="background: #000 !important; color: #fff !important; padding: 6px 10px; font-weight: bold; font-size: 10pt; text-transform: uppercase;">
                    Cliente / Receptor
                </div>
                <div style="border: 1px solid #000; padding: 10px; font-size: 9pt; margin-bottom: 20px; line-height: 1.5;" contenteditable="true">
                    <strong>NOMBRE:</strong> ${nombreCliente}<br>
                    <strong>CONTACTO:</strong> ${contactoCliente}<br>
                    <strong>DOMICILIO:</strong> A coordinar entrega
                </div>

                <table style="width: 100%; border-collapse: collapse; font-size: 9pt; text-align: center; margin-bottom: 20px;">
                    <thead style="background: #000 !important; color: #fff !important;">
                        <tr>
                            <th style="padding: 8px; width: 10%;">CANTIDAD</th>
                            <th style="padding: 8px; width: 15%;">CÓDIGO</th>
                            <th style="padding: 8px; text-align: left; width: 42%;">CONCEPTO(S) / DESCRIPCIÓN</th>
                            <th style="padding: 8px; width: 15%;">P. UNITARIO</th>
                            <th style="padding: 8px; width: 18%;">IMPORTE</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${filasProductosHTML}
                    </tbody>
                </table>

                <div style="display: flex; justify-content: flex-end; margin-bottom: 30px;">
                    <table style="width: 45%; font-size: 10pt; border-collapse: collapse;">
                        <tr>
                            <td style="padding: 5px; text-align: right; border-top: 1px solid #000;"><strong>Subtotal Neto:</strong></td>
                            <td style="padding: 5px; text-align: right; border-top: 1px solid #000; font-weight: bold;" id="total-subtotal">Bs. ${totalNeto.toFixed(2)}</td>
                        </tr>
                        <tr>
                            <td style="padding: 5px; text-align: right;"><strong>Descuento:</strong></td>
                            <td style="padding: 5px; text-align: right;" contenteditable="true">Bs. 0.00</td>
                        </tr>
                        <tr style="background: #000 !important; color: #fff !important;">
                            <td style="padding: 8px; text-align: right;"><strong>TOTAL A PAGAR:</strong></td>
                            <td style="padding: 8px; text-align: right;"><strong id="total-pagar">Bs. ${totalNeto.toFixed(2)}</strong></td>
                        </tr>
                    </table>
                </div>

                <div style="font-size: 8pt; color: #333; line-height: 1.4; border-top: 1px dashed #999; padding-top: 10px;" contenteditable="true">
                    <strong>TÉRMINOS Y CONDICIONES:</strong><br>
                    1. Los precios indicados en esta cotización están expresados en Bolivianos (Bs.) y garantizados por un periodo máximo de <strong>2 días calendario</strong>.<br>
                    2. La reserva de stock de materiales de alta rotación solo se asegura una vez confirmado el pago inicial.<br>
                    3. Este documento es un presupuesto informativo y no representa una factura fiscal ni un comprobante definitivo de compra.
                </div>
            </div>

            <script>
                document.addEventListener('input', function (e) {
                    if (e.target.classList.contains('celda-cantidad') || e.target.classList.contains('celda-precio')) {
                        let totalGeneral = 0;
                        document.querySelectorAll('.producto-fila').forEach(fila => {
                            let cantidad = parseFloat(fila.querySelector('.celda-cantidad').innerText.replace(/,/g, '')) || 0;
                            let precio = parseFloat(fila.querySelector('.celda-precio').innerText.replace(/,/g, '')) || 0;
                            let importe = cantidad * precio;
                            totalGeneral += importe;
                            fila.querySelector('.celda-importe').innerText = importe.toFixed(2);
                        });
                        document.getElementById('total-subtotal').innerText = 'Bs. ' + totalGeneral.toFixed(2);
                        document.getElementById('total-pagar').innerText = 'Bs. ' + totalGeneral.toFixed(2);
                    }
                });
            </script>
        </body>
        </html>
    `);
    ventanaImpresion.document.close();
}
