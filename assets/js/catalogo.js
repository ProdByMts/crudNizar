// Filtro del catálogo: categoría + buscador + orden. Todo ocurre en el navegador (los productos
// ya vienen en la página), así que responde al instante. Sin JavaScript se ven todos los productos.
(function () {
    'use strict';

    var contenedor = document.getElementById('productos');
    if (!contenedor) { return; }

    var tarjetas  = Array.prototype.slice.call(contenedor.querySelectorAll('.prod'));
    var chips     = Array.prototype.slice.call(document.querySelectorAll('.chip'));
    var buscar    = document.getElementById('buscar');
    var orden     = document.getElementById('orden');
    var resultado = document.getElementById('resultado');
    var vacio     = document.getElementById('vacio');
    var total     = tarjetas.length;
    var estado    = { cat: '', q: '' };

    // Sin tildes y en minúscula, para que buscar "papel higienico" encuentre "higiénico"
    function normalizar(t) {
        return (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }
    tarjetas.forEach(function (t) { t.dataset.buscar = normalizar(t.dataset.texto); });

    function aplicar() {
        var palabras = normalizar(estado.q).split(/\s+/).filter(Boolean);
        var visibles = 0;

        tarjetas.forEach(function (t) {
            var okCat = estado.cat === '' || t.dataset.cat === estado.cat;
            var okTxt = palabras.every(function (p) { return t.dataset.buscar.indexOf(p) !== -1; });
            var mostrar = okCat && okTxt;
            t.hidden = !mostrar;
            if (mostrar) { visibles++; }
        });

        // Ordenar: se reubican las tarjetas en el contenedor
        var criterio = orden.value;
        var ordenadas = tarjetas.slice().sort(function (a, b) {
            if (criterio === 'precio-asc')  { return a.dataset.precio - b.dataset.precio || a.dataset.orden - b.dataset.orden; }
            if (criterio === 'precio-desc') { return b.dataset.precio - a.dataset.precio || a.dataset.orden - b.dataset.orden; }
            if (criterio === 'nombre')      { return a.dataset.nombre.localeCompare(b.dataset.nombre, 'es'); }
            return a.dataset.orden - b.dataset.orden;
        });
        ordenadas.forEach(function (t) { contenedor.appendChild(t); });

        vacio.hidden = visibles !== 0;
        resultado.textContent = visibles === total
            ? 'Mostrando los ' + total + ' productos'
            : 'Mostrando ' + visibles + ' de ' + total + ' productos';

        // Guardar el filtro en la dirección (se puede compartir el enlace)
        var params = new URLSearchParams();
        if (estado.cat) { params.set('cat', estado.cat); }
        if (estado.q)   { params.set('q', estado.q); }
        var url = location.pathname + (params.toString() ? '?' + params.toString() : '') + location.hash;
        try { history.replaceState(null, '', url); } catch (e) { /* abierto como archivo: se ignora */ }
    }

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            estado.cat = chip.dataset.cat;
            chips.forEach(function (c) { c.setAttribute('aria-pressed', c === chip ? 'true' : 'false'); });
            aplicar();
        });
    });
    buscar.addEventListener('input', function () { estado.q = buscar.value; aplicar(); });
    orden.addEventListener('change', aplicar);

    // Estado inicial desde la dirección: ?cat=3&q=papel
    var inicial = new URLSearchParams(location.search);
    if (inicial.get('q')) { estado.q = inicial.get('q'); buscar.value = estado.q; }
    if (inicial.get('cat')) {
        var chip = chips.filter(function (c) { return c.dataset.cat === inicial.get('cat'); })[0];
        if (chip) { chip.click(); return; }
    }
    aplicar();
})();
