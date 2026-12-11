<?php
// VISTA: historial de compras. Recibe $compras (vista v_compras: el neto, el IVA y el total se calculan).
if (!defined('DESDE_CONTROLADOR')) { header('Location: ../compras.php'); exit; }

$titulo = 'Compras';
$menu = 'compras';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="encabezado">
    <div>
        <h1>Compras</h1>
        <p class="sub">Lo que NIZAR compra a sus proveedores. Cada compra suma stock y actualiza el costo de los productos.</p>
    </div>
    <a class="boton boton-oro" href="compras.php?action=nueva">+ Registrar compra</a>
</div>

<div class="tabla-caja">
    <table class="tabla">
        <thead>
            <tr>
                <th scope="col">N°</th>
                <th scope="col">Fecha</th>
                <th scope="col">Proveedor</th>
                <th scope="col">Documento</th>
                <th scope="col" class="num">Líneas</th>
                <th scope="col" class="num">Neto</th>
                <th scope="col" class="num">IVA</th>
                <th scope="col" class="num">Total</th>
                <th scope="col"><span class="solo-lector">Ver</span></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($compras as $c) : ?>
            <tr>
                <td><code>#<?= (int) $c['id_compra'] ?></code></td>
                <td><?= e(fecha_corta($c['fecha'])) ?></td>
                <td><?= e($c['proveedor']) ?><small class="marca"><?= e($c['rut_proveedor']) ?></small></td>
                <td><?= e($c['tipo_documento']) ?> N° <?= e($c['numero_documento']) ?></td>
                <td class="num"><?= (int) $c['lineas'] ?></td>
                <td class="num"><?= e(clp($c['neto'])) ?></td>
                <td class="num"><?= e(clp($c['iva'])) ?></td>
                <td class="num"><?= e(clp($c['total'])) ?></td>
                <td class="acciones"><a href="compras.php?action=detalle&amp;id=<?= (int) $c['id_compra'] ?>">Ver</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$compras) : ?>
            <tr><td colspan="9" class="vacio">Aún no hay compras registradas.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
