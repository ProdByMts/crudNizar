// ============================================================================
//  CARRITO del punto de venta (ventas.php) y de las compras (compras.php).
//  Es solo la comodidad de la pantalla: busca productos, arma las líneas y muestra los totales.
//  NADA de lo que se calcula aquí es confiable para la base de datos: al confirmar, PHP vuelve
//  a validar cada dato y los procedimientos/triggers toman el precio y el stock reales.
//
//  El formulario (#form-carrito) trae data-modo="venta" o "compra". Cada línea se envía como
//  lineas[N][id_producto], lineas[N][cantidad] y lineas[N][descuento] (venta) o [costo] (compra).
// ============================================================================
(function () {
    'use strict';

    var form = document.getElementById('form-carrito');
    if (!form) { return; }

    var modo = form.dataset.modo === 'compra' ? 'compra' : 'venta';
    var IVA = 0.19;
    var productos = JSON.parse(document.getElementById('datos-productos').textContent);
    var iniciales = [];
    try { iniciales = JSON.parse(form.dataset.iniciales || '[]'); } catch (e) { iniciales = []; }

    var cuerpo = document.getElementById('lineas');
    var vacio = document.getElementById('carrito-vacio');
    var mensaje = document.getElementById('carrito-error');
    var buscar = document.getElementById('buscar-producto');
    var lista = document.getElementById('resultados');
    var boton = document.getElementById('btn-confirmar');
    var porId = {};
    var contador = 0;     // da un número distinto a cada línea para los name="lineas[N][...]"

    function normalizar(t) {
        return (t || '').toString().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    }
    function clp(n) { return '$' + Math.round(n).toLocaleString('es-CL'); }
    function entero(valor) { var n = parseInt(valor, 10); return isNaN(n) ? 0 : n; }

    productos.forEach(function (p) {
        porId[p.id] = p;
        p.texto = normalizar([p.codigo, p.barra, p.nombre, p.marca].join(' '));
    });

    // ---- Búsqueda -----------------------------------------------------------------
    function resultados(texto) {
        var palabras = normalizar(texto).split(/\s+/).filter(Boolean);
        if (!palabras.length) { return []; }
        return productos.filter(function (p) {
            return palabras.every(function (w) { return p.texto.indexOf(w) !== -1; });
        }).slice(0, 8);
    }

    function mostrarResultados() {
        var lista_ = resultados(buscar.value);
        lista.innerHTML = '';
        lista.hidden = !buscar.value.trim();
        if (!lista_.length) {
            if (buscar.value.trim()) {
                var li = document.createElement('li');
                li.className = 'sin-resultados';
                li.textContent = 'No hay productos con ese texto.';
                lista.appendChild(li);
            }
            return;
        }
        lista_.forEach(function (p) {
            var sinStock = modo === 'venta' && p.stock <= 0;
            var li = document.createElement('li');
            var b = document.createElement('button');
            b.type = 'button';
            b.dataset.id = p.id;
            b.disabled = sinStock;
            var dato = modo === 'venta' ? clp(p.precio) + ' · stock ' + p.stock : 'costo ' + (p.costo ? clp(p.costo) : 'sin cargar') + ' · stock ' + p.stock;
            b.innerHTML = '<span class="r-nombre"></span><span class="r-dato"></span>';
            b.querySelector('.r-nombre').textContent = p.codigo + ' · ' + p.nombre;
            b.querySelector('.r-dato').textContent = sinStock ? 'Sin stock' : dato;
            li.appendChild(b);
            lista.appendChild(li);
        });
    }

    function agregarDesdeBusqueda(id) {
        agregar(id, 1);
        buscar.value = '';
        mostrarResultados();
        buscar.focus();
    }

    buscar.addEventListener('input', function () {
        var t = normalizar(buscar.value).trim();
        // Código o código de barras exacto (lector de barras): se agrega solo
        var exacto = t && productos.filter(function (p) {
            return normalizar(p.codigo) === t || (p.barra && normalizar(p.barra) === t);
        });
        if (exacto && exacto.length === 1 && !(modo === 'venta' && exacto[0].stock <= 0) && /[0-9]/.test(t) && t.length >= 6) {
            agregarDesdeBusqueda(exacto[0].id);
            return;
        }
        mostrarResultados();
    });
    buscar.addEventListener('keydown', function (ev) {
        if (ev.key === 'Enter') {
            ev.preventDefault();      // Enter no envía el formulario: agrega el primer resultado
            var primero = lista.querySelector('button:not([disabled])');
            if (primero) { agregarDesdeBusqueda(parseInt(primero.dataset.id, 10)); }
        } else if (ev.key === 'Escape') {
            buscar.value = '';
            mostrarResultados();
        }
    });
    lista.addEventListener('click', function (ev) {
        var b = ev.target.closest('button[data-id]');
        if (b) { agregarDesdeBusqueda(parseInt(b.dataset.id, 10)); }
    });

    // ---- Líneas del carrito --------------------------------------------------------
    function filaDe(id) { return cuerpo.querySelector('tr[data-id="' + id + '"]'); }

    function agregar(id, cantidad, extra) {
        var p = porId[id];
        if (!p) { return; }
        var fila = filaDe(id);
        if (fila) {                   // si ya está, sube la cantidad
            var c = fila.querySelector('.in-cant');
            c.value = entero(c.value) + (cantidad || 1);
            recalcular();
            return;
        }
        var n = contador++;
        fila = document.createElement('tr');
        fila.dataset.id = id;
        var nombre = p.nombre + (p.marca ? ' · ' + p.marca : '');
        var celdas =
            '<td><span class="l-nombre"></span><small class="marca l-codigo"></small>' +
            '<input type="hidden" name="lineas[' + n + '][id_producto]" value="' + id + '"></td>' +
            '<td class="num"><input type="number" class="in-cant" name="lineas[' + n + '][cantidad]" min="1" max="9999" step="1" inputmode="numeric"></td>';
        if (modo === 'venta') {
            celdas +=
                '<td class="num l-precio"></td>' +
                '<td class="num"><input type="number" class="in-desc" name="lineas[' + n + '][descuento]" min="0" step="1" inputmode="numeric" value="0"></td>';
        } else {
            celdas += '<td class="num"><input type="number" class="in-costo" name="lineas[' + n + '][costo]" min="1" step="1" inputmode="numeric"></td>';
        }
        celdas += '<td class="num l-subtotal"></td>' +
            '<td><button type="button" class="quitar" title="Quitar"><span aria-hidden="true">&times;</span></button></td>';
        fila.innerHTML = celdas;
        fila.querySelector('.l-nombre').textContent = nombre;
        fila.querySelector('.l-codigo').textContent = p.codigo + (modo === 'venta' ? ' · stock ' + p.stock : '');
        fila.querySelector('.in-cant').value = cantidad || 1;
        fila.querySelector('.in-cant').setAttribute('aria-label', 'Cantidad de ' + p.nombre);
        fila.querySelector('.quitar').setAttribute('aria-label', 'Quitar ' + p.nombre);
        if (modo === 'venta') {
            fila.querySelector('.l-precio').textContent = clp(p.precio);
            fila.querySelector('.in-desc').value = (extra && extra.descuento) || 0;
            fila.querySelector('.in-desc').setAttribute('aria-label', 'Descuento en pesos de ' + p.nombre);
        } else {
            fila.querySelector('.in-costo').value = (extra && extra.costo) || p.costo || '';
            fila.querySelector('.in-costo').setAttribute('aria-label', 'Costo neto unitario de ' + p.nombre);
        }
        cuerpo.appendChild(fila);
        recalcular();
    }

    cuerpo.addEventListener('input', recalcular);
    cuerpo.addEventListener('click', function (ev) {
        var q = ev.target.closest('.quitar');
        if (q) { q.closest('tr').remove(); recalcular(); buscar.focus(); }
    });

    // ---- Totales --------------------------------------------------------------------
    function recalcular() {
        var filas = cuerpo.querySelectorAll('tr');
        var suma = 0;
        var pasado = false;
        filas.forEach(function (fila) {
            var p = porId[fila.dataset.id];
            var cant = entero(fila.querySelector('.in-cant').value);
            var sub;
            if (modo === 'venta') {
                sub = cant * p.precio - entero(fila.querySelector('.in-desc').value);
                var sobra = cant > p.stock;
                fila.classList.toggle('linea-alerta', sobra);
                if (sobra) { pasado = true; }
                fila.querySelector('.l-codigo').textContent = p.codigo + ' · stock ' + p.stock + (sobra ? ' · ¡no alcanza!' : '');
            } else {
                sub = cant * entero(fila.querySelector('.in-costo').value);
            }
            fila.querySelector('.l-subtotal').textContent = clp(sub);
            suma += sub;
        });
        var neto, iva, total;
        if (modo === 'venta') {            // el precio de venta ya trae IVA
            total = suma; neto = Math.round(total / (1 + IVA)); iva = total - neto;
        } else {                           // el costo de compra es neto
            neto = suma; iva = Math.round(neto * IVA); total = neto + iva;
        }
        document.getElementById('t-neto').textContent = clp(neto);
        document.getElementById('t-iva').textContent = clp(iva);
        document.getElementById('t-total').textContent = clp(total);
        vacio.hidden = filas.length > 0;
        if (mensaje) { mensaje.hidden = true; }
        form.dataset.pasado = pasado ? '1' : '';
    }

    // ---- Enviar -----------------------------------------------------------------------
    form.addEventListener('submit', function (ev) {
        var error = '';
        if (!cuerpo.querySelectorAll('tr').length) {
            error = 'Agrega al menos un producto al carrito.';
        } else if (form.dataset.pasado === '1') {
            error = 'Hay productos con más unidades que el stock de la sala de venta. Baja la cantidad.';
        } else if (modo === 'compra') {
            var sinCosto = Array.prototype.some.call(cuerpo.querySelectorAll('.in-costo'), function (i) { return entero(i.value) < 1; });
            if (sinCosto) { error = 'Escribe el costo neto de cada producto (mayor que 0).'; }
        }
        if (error) {
            ev.preventDefault();
            mensaje.textContent = error;
            mensaje.hidden = false;
            return;
        }
        if (boton) { boton.disabled = true; boton.textContent = 'Guardando…'; }   // evita enviar dos veces
    });

    // ---- Inicio: devuelve las líneas si el servidor mostró un error y volvió al formulario ---------
    iniciales.forEach(function (l) {
        agregar(parseInt(l.id_producto, 10), parseInt(l.cantidad, 10) || 1, { descuento: l.descuento, costo: l.costo });
    });
    recalcular();
})();
