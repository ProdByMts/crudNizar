<?php
// VISTA: una compra con sus líneas. Recibe $compra (de v_compras) y $lineas.
if (!defined('DESDE_CONTROLADOR')) { header('Location: ../compras.php'); exit; }

$titulo = 'Compra #' . (int) $compra['id_compra'];
$menu = 'compras';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="encabezado">
    <div>
        <h1>Compra #<?= (int) $compra['id_compra'] ?></h1>
        <p class="sub"><?= e($compra['tipo_documento']) ?> N° <?= e($compra['numero_documento']) ?> · <?= e(fecha_corta($compra['fecha'])) ?> · registrada por <?= e($compra['empleado']) ?></p>
    </div>
    <div class="botones sin-imprimir">
        <a class="boton boton-claro" href="compras.php?action=historial">&larr; Compras</a>
        <a class="boton boton-oro" href="compras.php?action=nueva">+ Registrar compra</a>
    </div>
</div>

<section class="caja" aria-label="Datos de la compra">
    <dl class="ficha">
        <div><dt>Proveedor</dt><dd><?= e($compra['proveedor']) ?> <small>(<?= e($compra['rut_proveedor']) ?>)</small></dd></div>
        <?php if ($compra['observacion']) : ?><div><dt>Observación</dt><dd><?= e($compra['observacion']) ?></dd></div><?php endif; ?>
    </dl>
</section>

<div class="tabla-caja">
    <table class="tabla">
        <thead>
            <tr>
                <th scope="col">Código</th>
                <th scope="col">Producto</th>
                <th scope="col" class="num">Cant.</th>
                <th scope="col" class="num">Costo neto unit.</th>
                <th scope="col" class="num">Total neto</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($lineas as $l) : ?>
            <tr>
                <td><code><?= e($l['codigo']) ?></code></td>
                <td><?= e($l['nombre']) ?></td>
                <td class="num"><?= (int) $l['cantidad'] ?></td>
                <td class="num"><?= e(clp($l['costo_unitario_neto'])) ?></td>
                <td class="num"><?= e(clp($l['total_neto'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<dl class="totales totales-derecha">
    <div><dt>Neto</dt><dd><?= e(clp($compra['neto'])) ?></dd></div>
    <div><dt>IVA 19 %</dt><dd><?= e(clp($compra['iva'])) ?></dd></div>
    <div class="total"><dt>Total pagado</dt><dd><?= e(clp($compra['total'])) ?></dd></div>
</dl>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
