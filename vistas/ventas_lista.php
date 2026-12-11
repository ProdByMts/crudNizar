<?php
// VISTA: historial de ventas. Recibe $ventas, $desde, $hasta, $estado, $cantidad, $monto y $soloMias.
if (!defined('DESDE_CONTROLADOR')) { header('Location: ../ventas.php'); exit; }

$titulo = 'Ventas';
$menu = 'ventas';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="encabezado">
    <div>
        <h1>Ventas</h1>
        <p class="sub"><?= $soloMias ? 'Estas son tus ventas.' : 'Todas las ventas del local.' ?> Una venta no se borra: si hay un error se anula y queda el registro.</p>
    </div>
    <a class="boton boton-oro" href="ventas.php?action=nueva">+ Nueva venta</a>
</div>

<form method="GET" action="ventas.php" class="filtros">
    <input type="hidden" name="action" value="historial">
    <label class="campo">Desde <input type="date" name="desde" value="<?= e($desde) ?>"></label>
    <label class="campo">Hasta <input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
    <label class="campo">Estado
        <select name="estado">
            <option value="">Todas</option>
            <option value="Emitida" <?= $estado === 'Emitida' ? 'selected' : '' ?>>Emitidas</option>
            <option value="Anulada" <?= $estado === 'Anulada' ? 'selected' : '' ?>>Anuladas</option>
        </select>
    </label>
    <button type="submit" class="boton boton-tinta">Filtrar</button>
</form>

<ul class="resumen" aria-label="Resumen del período">
    <li><strong><?= (int) $cantidad ?></strong> ventas emitidas</li>
    <li><strong><?= e(clp($monto)) ?></strong> vendido (IVA incluido)</li>
</ul>

<div class="tabla-caja">
    <table class="tabla">
        <thead>
            <tr>
                <th scope="col">N°</th>
                <th scope="col">Fecha</th>
                <th scope="col">Cliente</th>
                <?php if (!$soloMias) : ?><th scope="col">Vendedor</th><?php endif; ?>
                <th scope="col">Pago</th>
                <th scope="col">Documento</th>
                <th scope="col" class="num">Total</th>
                <th scope="col">Estado</th>
                <th scope="col"><span class="solo-lector">Ver</span></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($ventas as $v) : ?>
            <tr class="<?= $v['estado'] === 'Anulada' ? 'fila-oculta' : '' ?>">
                <td><code>#<?= (int) $v['id_venta'] ?></code></td>
                <td><?= e(fecha_hora($v['fecha'])) ?></td>
                <td><?= e($v['cliente']) ?></td>
                <?php if (!$soloMias) : ?><td><?= e($v['vendedor']) ?></td><?php endif; ?>
                <td><?= e($v['medio_pago']) ?></td>
                <td><?= e($v['tipo_documento']) ?></td>
                <td class="num"><?= e(clp($v['total'])) ?></td>
                <td><span class="etiqueta <?= $v['estado'] === 'Emitida' ? 'etiqueta-ok' : 'etiqueta-off' ?>"><?= e($v['estado']) ?></span></td>
                <td class="acciones"><a href="ventas.php?action=detalle&amp;id=<?= (int) $v['id_venta'] ?>">Ver</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$ventas) : ?>
            <tr><td colspan="9" class="vacio">No hay ventas en este período.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
