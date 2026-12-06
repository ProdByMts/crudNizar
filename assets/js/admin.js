// Panel de administración: (1) buscador de la tabla de productos y (2) margen estimado en el formulario.
(function () {
    'use strict';

    function normalizar(t) {
        return (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    // ---- 1. Buscador de la tabla ------------------------------------------------
    var buscador = document.getElementById('buscar-tabla');
    var tabla = document.getElementById('tabla-productos');
    if (buscador && tabla) {
        var filas = Array.prototype.slice.call(tabla.tBodies[0].rows);
        var contador = document.getElementById('contador-tabla');
        var filtrar = function () {
            var palabras = normalizar(buscador.value).split(/\s+/).filter(Boolean);
            var visibles = 0;
            filas.forEach(function (fila) {
                var texto = normalizar(fila.dataset.buscar);
                var ok = palabras.every(function (p) { return texto.indexOf(p) !== -1; });
                fila.hidden = !ok;
                if (ok) { visibles++; }
            });
            contador.textContent = visibles === filas.length ? '' : visibles + ' de ' + filas.length + ' productos';
        };
        buscador.addEventListener('input', filtrar);
    }

    // ---- 2. Margen neto estimado en el formulario ---------------------------------
    // Margen = (precio de venta / 1,19 - costo neto) / (precio de venta / 1,19), como pidió el dueño en D6.
    var costo = document.getElementById('precio_costo');
    var venta = document.getElementById('precio_venta');
    var aviso = document.getElementById('margen');
    if (costo && venta && aviso) {
        var iva = parseFloat(aviso.dataset.iva) || 0.19;
        var calcular = function () {
            var c = parseInt(costo.value, 10);
            var v = parseInt(venta.value, 10);
            aviso.classList.remove('alerta');
            if (!(v > 0) || !(c > 0)) {
                aviso.textContent = c === 0 ? 'Costo en 0: el margen no se puede calcular hasta que cargues el costo.' : '';
                return;
            }
            var neto = v / (1 + iva);
            var margen = (neto - c) * 100 / neto;
            aviso.textContent = 'Margen neto estimado: ' + margen.toFixed(1).replace('.', ',') + ' % ' +
                '(venta neta $' + Math.round(neto).toLocaleString('es-CL') + ' - costo $' + c.toLocaleString('es-CL') + ')';
            if (margen < 0) { aviso.classList.add('alerta'); aviso.textContent += ' · ¡Estás vendiendo bajo el costo!'; }
        };
        costo.addEventListener('input', calcular);
        venta.addEventListener('input', calcular);
        calcular();
    }
})();
