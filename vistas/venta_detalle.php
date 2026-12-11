<?php
// VISTA: comprobante de una venta. Recibe $venta, $lineas y $admin.
if (!defined('DESDE_CONTROLADOR')) { header('Location: ../ventas.php'); exit; }

$titulo = 'Venta #' . (int) $venta['id_venta'];
$menu = 'ventas';
$total = (int) $venta['total'];
$neto  = (int) round($total / (1 + IVA));
$iva   = $total - $neto;
$costo = 0;
foreach ($lineas as $l) {
    $costo += $l['cantidad'] * $l['costo_unitario'];
}
$utilidad = $neto - $costo;
$comision = (int) round($total * $venta['comision_pct'] / 100);
$anulada  = $venta['estado'] === 'Anulada';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="encabezado">
    <div>
        <h1>Venta #<?= (int) $venta['id_venta'] ?>
            <span class="etiqueta <?= $anulada ? 'etiqueta-off' : 'etiqueta-ok' ?>"><?= e($venta['estado']) ?></span>
        </h1>
        <p class="sub"><?= e(fecha_hora($venta['fecha'])) ?> · atendida por <?= e($venta['vendedor']) ?></p>
    </div>
    <div class="botones sin-imprimir">
        <button type="button" class="boton boton-claro" onclick="window.print()">Imprimir</button>
        <a class="boton boton-claro" href="ventas.php?action=historial">&larr; Ventas</a>
        <a class="boton boton-oro" href="ventas.php?action=nueva">+ Nueva venta</a>
    </div>
</div>

<?php if ($anulada) : ?>
    <div class="aviso aviso-error">
        <strong>Venta anulada</strong> el <?= e(fecha_hora($venta['fecha_anulacion'])) ?>.
        Motivo: <?= e($venta['motivo_anulacion']) ?>. Las unidades volvieron al stock de la sala de venta.
    </div>
<?php endif; ?>

<section class="caja datos-comprobante" aria-label="Datos de la venta">
    <dl class="ficha">
        <div><dt>Cliente</dt><dd><?= e($venta['cliente']) ?> <small>(<?= e($venta['rut_cliente']) ?>)</small></dd></div>
        <div><dt>Documento</dt><dd><?= e($venta['tipo_documento']) ?></dd></div>
        <div><dt>Medio de pago</dt><dd><?= e($venta['medio_pago']) ?></dd></div>
    </dl>
</section>

<div class="tabla-caja">
    <table class="tabla">
        <thead>
            <tr>
                <th scope="col">Código</th>
                <th scope="col">Producto</th>
                <th scope="col" class="num">Cant.</th>
                <th scope="col" class="num">Precio</th>
                <th scope="col" class="num">Descuento</th>
                <th scope="col" class="num">Subtotal</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($lineas as $l) : ?>
            <tr>
                <td><code><?= e($l['codigo']) ?></code></td>
                <td><?= e($l['nombre']) ?></td>
                <td class="num"><?= (int) $l['cantidad'] ?></td>
                <td class="num"><?= e(clp($l['precio_unitario'])) ?></td>
                <td class="num"><?= (int) $l['descuento'] > 0 ? '-' . e(clp($l['descuento'])) : '—' ?></td>
                <td class="num"><?= e(clp($l['subtotal'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<dl class="totales totales-derecha">
    <div><dt>Neto</dt><dd><?= e(clp($neto)) ?></dd></div>
    <div><dt>IVA 19 %</dt><dd><?= e(clp($iva)) ?></dd></div>
    <div class="total"><dt>Total</dt><dd><?= e(clp($total)) ?></dd></div>
</dl>

<?php if ($admin && !$anulada) : ?>
    <section class="caja sin-imprimir" aria-labelledby="t-ganancia">
        <h2 id="t-ganancia" class="subtitulo">Ganancia de esta venta <small>(solo Administrador)</small></h2>
        <dl class="ficha">
            <div><dt>Venta neta</dt><dd><?= e(clp($neto)) ?></dd></div>
            <div><dt>Costo neto</dt><dd><?= e(clp($costo)) ?></dd></div>
            <div><dt>Utilidad neta</dt><dd><?= e(clp($utilidad)) ?></dd></div>
            <div><dt>Comisión <?= e($venta['medio_pago']) ?> (<?= e(number_format((float) $venta['comision_pct'], 2, ',', '.')) ?> %)</dt><dd>-<?= e(clp($comision)) ?></dd></div>
            <div class="total"><dt>Utilidad real</dt><dd><?= e(clp($utilidad - $comision)) ?></dd></div>
        </dl>
    </section>

    <section class="caja sin-imprimir" aria-labelledby="t-anular">
        <details>
            <summary id="t-anular">Anular esta venta</summary>
            <form method="POST" action="ventas.php?action=anular" class="formulario">
                <p class="sub">Las unidades vuelven al stock de la sala de venta y la anulación queda en el kardex. No se puede deshacer.</p>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id_venta" value="<?= (int) $venta['id_venta'] ?>">
                <label class="campo">Motivo de la anulación
                    <input type="text" name="motivo" required minlength="5" maxlength="200" placeholder="Ej.: el cliente se arrepintió antes de retirar">
                </label>
                <button type="submit" class="boton boton-peligro">Anular venta #<?= (int) $venta['id_venta'] ?></button>
            </form>
        </details>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
