<?php
// VISTA: registrar una compra. Recibe $productos, $proveedores, $form y $errores.
if (!defined('DESDE_CONTROLADOR')) { header('Location: ../compras.php'); exit; }

$titulo = 'Registrar compra';
$menu = 'compras';
$datosJs = array_map(function ($p) {
    return ['id' => (int) $p['id_producto'], 'codigo' => $p['codigo'], 'barra' => $p['codigo_barra'],
            'nombre' => $p['nombre'], 'marca' => $p['marca'], 'costo' => (int) $p['precio_costo'], 'stock' => (int) $p['stock']];
}, $productos);
$flags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="encabezado">
    <div>
        <h1>Registrar compra</h1>
        <p class="sub">Copia los datos de la factura del proveedor. El costo de cada producto es el valor NETO (sin IVA).</p>
    </div>
    <a class="boton boton-claro" href="compras.php?action=historial">Ver compras</a>
</div>

<?php if ($errores) : ?>
    <div class="aviso aviso-error" role="alert">
        No se pudo registrar la compra:
        <ul><?php foreach ($errores as $err) : ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="POST" action="compras.php?action=guardar" id="form-carrito" class="pos" data-modo="compra" novalidate
      data-iniciales="<?= e(json_encode($form['lineas'], $flags)) ?>">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <section class="caja pos-buscar" aria-labelledby="t-doc">
        <h2 id="t-doc">1. Documento</h2>
        <label class="campo">Proveedor
            <select name="id_proveedor">
                <option value="0">— Elige un proveedor —</option>
                <?php foreach ($proveedores as $p) : ?>
                    <option value="<?= (int) $p['id_proveedor'] ?>" <?= (int) $form['id_proveedor'] === (int) $p['id_proveedor'] ? 'selected' : '' ?>>
                        <?= e($p['nombre']) ?> (<?= e($p['rut']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <details <?= ($form['prov_rut'] !== '' || $form['prov_nombre'] !== '') ? 'open' : '' ?>>
            <summary>¿Proveedor nuevo?</summary>
            <div class="fila">
                <label class="campo">RUT <input type="text" name="prov_rut" value="<?= e($form['prov_rut']) ?>" maxlength="12" placeholder="12.345.678-5"></label>
                <label class="campo">Nombre <input type="text" name="prov_nombre" value="<?= e($form['prov_nombre']) ?>" maxlength="120"></label>
            </div>
            <small class="ayuda">Si llenas estos campos se crea el proveedor y se ignora la lista de arriba.</small>
        </details>
        <div class="fila">
            <label class="campo">Fecha del documento
                <input type="date" name="fecha" value="<?= e($form['fecha']) ?>" max="<?= e(date('Y-m-d')) ?>" required>
            </label>
            <label class="campo">Tipo
                <select name="tipo_documento">
                    <?php foreach (['Factura', 'Boleta', 'Guía de despacho'] as $t) : ?>
                        <option <?= $form['tipo_documento'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <label class="campo">N° del documento
            <input type="text" name="numero_documento" value="<?= e($form['numero_documento']) ?>" maxlength="20" required>
        </label>
        <label class="campo">Observación (opcional)
            <input type="text" name="observacion" value="<?= e($form['observacion']) ?>" maxlength="200">
        </label>

        <h2 class="subtitulo" id="t-prod">2. Agrega productos</h2>
        <label class="campo">Buscar producto
            <input type="search" id="buscar-producto" placeholder="Código, código de barras o nombre…" autocomplete="off">
        </label>
        <ul id="resultados" class="resultados" aria-label="Resultados de la búsqueda" hidden></ul>
    </section>

    <section class="caja pos-carrito" aria-labelledby="t-car">
        <h2 id="t-car">3. Productos de la compra</h2>
        <div class="tabla-caja tabla-caja-chica">
            <table class="tabla tabla-carrito">
                <thead>
                    <tr>
                        <th scope="col">Producto</th>
                        <th scope="col" class="num">Cant.</th>
                        <th scope="col" class="num">Costo neto</th>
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
        <button type="submit" class="boton boton-oro boton-ancho" id="btn-confirmar">Guardar compra</button>
    </section>
</form>

<script type="application/json" id="datos-productos"><?= json_encode($datosJs, $flags) ?></script>
<script src="assets/js/carrito.js" defer></script>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
