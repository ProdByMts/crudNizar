<?php
// VISTA: panel del Vendedor. Recibe $yo y $datos (hoy, ultimas).
if (!defined('DESDE_CONTROLADOR')) { header('Location: ../panel.php'); exit; }
extract($datos);
$titulo = 'Panel';
$menu = 'panel';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="encabezado">
    <div>
        <h1>Hola, <?= e(explode(' ', $yo['nombre'])[0]) ?></h1>
        <p class="sub">Tu resumen de hoy, <?= e(date('d-m-Y')) ?>.</p>
    </div>
    <a class="boton boton-oro" href="ventas.php?action=nueva">+ Nueva venta</a>
</div>

<ul class="kpis kpis-2" aria-label="Tus ventas de hoy">
    <li class="kpi"><span class="kpi-valor"><?= (int) $hoy['ventas'] ?></span><span class="kpi-nombre">ventas tuyas hoy</span></li>
    <li class="kpi kpi-destacado"><span class="kpi-valor"><?= e(clp($hoy['total'])) ?></span><span class="kpi-nombre">vendido hoy</span></li>
</ul>

<section aria-labelledby="t-ult">
    <h2 id="t-ult" class="subtitulo">Tus últimas ventas</h2>
    <div class="tabla-caja">
        <table class="tabla">
            <thead><tr><th scope="col">N°</th><th scope="col">Fecha</th><th scope="col">Cliente</th><th scope="col" class="num">Total</th><th scope="col">Estado</th></tr></thead>
            <tbody>
            <?php foreach ($ultimas as $v) : ?>
                <tr class="<?= $v['estado'] === 'Anulada' ? 'fila-oculta' : '' ?>">
                    <td><a href="ventas.php?action=detalle&amp;id=<?= (int) $v['id_venta'] ?>"><code>#<?= (int) $v['id_venta'] ?></code></a></td>
                    <td><?= e(fecha_hora($v['fecha'])) ?></td>
                    <td><?= e($v['cliente']) ?></td>
                    <td class="num"><?= e(clp($v['total'])) ?></td>
                    <td><span class="etiqueta <?= $v['estado'] === 'Emitida' ? 'etiqueta-ok' : 'etiqueta-off' ?>"><?= e($v['estado']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$ultimas) : ?><tr><td colspan="5" class="vacio">Aún no registras ventas.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
