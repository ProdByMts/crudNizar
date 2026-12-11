<?php
// VISTA: punto de venta. Recibe $productos, $clientes, $medios, $form y $errores.
if (!defined('DESDE_CONTROLADOR')) { header('Location: ../ventas.php'); exit; }

$titulo = 'Nueva venta';
$menu = 'vender';

// Datos que lee carrito.js (el precio que se muestra es solo de referencia: la base usa el suyo al guardar)
$datosJs = array_map(function ($p) {
    return ['id' => (int) $p['id_producto'], 'codigo' => $p['codigo'], 'barra' => $p['codigo_barra'],
            'nombre' => $p['nombre'], 'marca' => $p['marca'], 'precio' => (int) $p['precio_venta'], 'stock' => (int) $p['stock']];
}, $productos);
$flags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="encabezado">
    <div>
        <h1>Nueva venta</h1>
        <p class="sub">Busca el producto por código, código de barras o nombre. El stock se descuenta de la sala de venta al confirmar.</p>
    </div>
    <a class="boton boton-claro" href="ventas.php?action=historial">Ver ventas</a>
</div>

<?php if ($errores) : ?>
    <div class="aviso aviso-error" role="alert">
        No se pudo registrar la venta:
        <ul><?php foreach ($errores as $err) : ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="POST" action="ventas.php?action=guardar" id="form-carrito" class="pos" data-modo="venta" novalidate
      data-iniciales="<?= e(json_encode($form['lineas'], $flags)) ?>">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <section class="caja pos-buscar" aria-labelledby="t-prod">
        <h2 id="t-prod">1. Agrega productos</h2>
        <label class="campo">Buscar producto
            <input type="search" id="buscar-producto" placeholder="Código, código de barras o nombre…" autocomplete="off" autofocus>
        </label>
        <ul id="resultados" class="resultados" aria-label="Resultados de la búsqueda" hidden></ul>
        <p class="ayuda">Enter agrega el primer resultado. Un código exacto (o el lector de barras) lo agrega solo.</p>
    </section>

    <section class="caja pos-carrito" aria-labelledby="t-car">
        <h2 id="t-car">2. Carrito</h2>
        <div class="tabla-caja tabla-caja-chica">
            <table class="tabla tabla-carrito">
                <thead>
                    <tr>
                        <th scope="col">Producto</th>
                        <th scope="col" class="num">Cant.</th>
                        <th scope="col" class="num">Precio</th>
                        <th scope="col" class="num">Desc. $</th>
                        <th scope="col" class="num">Subtotal</th>
                        <th scope="col"><span class="solo-lector">Quitar</span></th>
                    </tr>
                </thead>
                <tbody id="lineas"></tbody>
            </table>
        </div>
        <p id="carrito-vacio" class="vacio">Aún no agregaste productos.</p>
        <p id="carrito-error" class="margen alerta" role="alert" hidden></p>

        <dl class="totales" aria-live="polite">
            <div><dt>Neto</dt><dd id="t-neto">$0</dd></div>
            <div><dt>IVA 19 %</dt><dd id="t-iva">$0</dd></div>
            <div class="total"><dt>Total a pagar</dt><dd id="t-total">$0</dd></div>
        </dl>

        <h2 class="subtitulo">3. Cobro</h2>
        <label class="campo">Cliente
            <select name="id_cliente" id="id_cliente">
                <?php foreach ($clientes as $i => $c) : ?>
                    <option value="<?= (int) $c['id_cliente'] ?>" <?= ((int) $form['id_cliente'] === (int) $c['id_cliente'] || ($i === 0 && !$form['id_cliente'])) ? 'selected' : '' ?>>
                        <?= e($c['nombre']) ?> (<?= e($c['rut']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="fila">
            <label class="campo">Medio de pago
                <select name="id_medio_pago">
                    <?php foreach ($medios as $m) : ?>
                        <option value="<?= (int) $m['id_medio_pago'] ?>" <?= (int) $form['id_medio_pago'] === (int) $m['id_medio_pago'] ? 'selected' : '' ?>>
                            <?= e($m['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="campo">Documento
                <select name="tipo_documento">
                    <?php foreach (['Boleta', 'Factura', 'Sin documento'] as $t) : ?>
                        <option <?= $form['tipo_documento'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <small>La factura necesita un cliente con RUT.</small>
            </label>
        </div>
        <button type="submit" class="boton boton-oro boton-ancho" id="btn-confirmar">Confirmar venta</button>
    </section>
</form>

<script type="application/json" id="datos-productos"><?= json_encode($datosJs, $flags) ?></script>
<script src="assets/js/carrito.js" defer></script>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
