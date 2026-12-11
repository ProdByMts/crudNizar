<?php
// VISTA: panel del Administrador. Recibe $yo y $datos (desde, hasta, porMedio, kpi, masVendidos, stockBajo, cuantosBajos, ultimas).
if (!defined('DESDE_CONTROLADOR')) { header('Location: ../panel.php'); exit; }
extract($datos);
$titulo = 'Panel';
$menu = 'panel';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="encabezado">
    <div>
        <h1>Hola, <?= e(explode(' ', $yo['nombre'])[0]) ?></h1>
        <p class="sub">Resumen del negocio entre el <?= e(fecha_corta($desde)) ?> y el <?= e(fecha_corta($hasta)) ?> (solo ventas emitidas).</p>
    </div>
    <a class="boton boton-oro" href="ventas.php?action=nueva">+ Nueva venta</a>
</div>

<form method="GET" action="panel.php" class="filtros">
    <label class="campo">Desde <input type="date" name="desde" value="<?= e($desde) ?>"></label>
    <label class="campo">Hasta <input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
    <button type="submit" class="boton boton-tinta">Ver período</button>
</form>

<ul class="kpis" aria-label="Indicadores del período">
    <li class="kpi"><span class="kpi-valor"><?= (int) $kpi['ventas'] ?></span><span class="kpi-nombre">ventas emitidas</span></li>
    <li class="kpi"><span class="kpi-valor"><?= e(clp($kpi['total'])) ?></span><span class="kpi-nombre">vendido (IVA incl.)</span></li>
    <li class="kpi"><span class="kpi-valor"><?= e(clp($kpi['ticket'])) ?></span><span class="kpi-nombre">ticket promedio</span></li>
    <li class="kpi"><span class="kpi-valor"><?= e(clp($kpi['utilidad'])) ?></span><span class="kpi-nombre">utilidad neta</span></li>
    <li class="kpi kpi-destacado"><span class="kpi-valor"><?= e(clp($kpi['utilidad_real'])) ?></span><span class="kpi-nombre">utilidad real (sin comisiones)</span></li>
</ul>

<div class="dos-columnas">
    <section aria-labelledby="t-medios">
        <h2 id="t-medios" class="subtitulo">Por medio de pago</h2>
        <div class="tabla-caja">
            <table class="tabla">
                <thead>
                    <tr>
                        <th scope="col">Medio</th>
                        <th scope="col" class="num">Ventas</th>
                        <th scope="col" class="num">Total</th>
                        <th scope="col" class="num">Comisión</th>
                        <th scope="col" class="num">Utilidad real</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($porMedio as $m) : ?>
                    <tr>
                        <td><?= e($m['medio_pago']) ?></td>
                        <td class="num"><?= (int) $m['ventas'] ?></td>
                        <td class="num"><?= e(clp($m['total_bruto'])) ?></td>
                        <td class="num"><?= e(clp($m['comision'])) ?></td>
                        <td class="num"><?= e(clp($m['utilidad_real'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$porMedio) : ?><tr><td colspan="5" class="vacio">No hay ventas en este período.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="nota">Utilidad real = venta neta − costo neto − comisión del medio de pago. Calculado por el procedimiento <code>sp_resumen_ventas</code>.</p>
    </section>

    <section aria-labelledby="t-top">
        <h2 id="t-top" class="subtitulo">Más vendidos</h2>
        <div class="tabla-caja">
            <table class="tabla">
                <thead><tr><th scope="col">Producto</th><th scope="col" class="num">Unidades</th><th scope="col" class="num">Total</th></tr></thead>
                <tbody>
                <?php foreach ($masVendidos as $p) : ?>
                    <tr><td><?= e($p['nombre']) ?><small class="marca"><?= e($p['codigo']) ?></small></td>
                        <td class="num"><?= (int) $p['unidades'] ?></td><td class="num"><?= e(clp($p['total'])) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$masVendidos) : ?><tr><td colspan="3" class="vacio">Sin ventas en el período.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="dos-columnas">
    <section aria-labelledby="t-bajo">
        <h2 id="t-bajo" class="subtitulo">Stock bajo <small>(<?= (int) STOCK_BAJO ?> unidades o menos · <?= (int) $cuantosBajos ?> productos)</small></h2>
        <div class="tabla-caja">
            <table class="tabla">
                <thead><tr><th scope="col">Producto</th><th scope="col" class="num">Stock</th></tr></thead>
                <tbody>
                <?php foreach ($stockBajo as $p) : ?>
                    <tr><td><?= e($p['nombre']) ?><small class="marca"><?= e($p['codigo']) ?></small></td>
                        <td class="num"><span class="etiqueta etiqueta-alerta"><?= (int) $p['stock'] ?></span></td></tr>
                <?php endforeach; ?>
                <?php if (!$stockBajo) : ?><tr><td colspan="2" class="vacio">Ningún producto con stock bajo.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($cuantosBajos > count($stockBajo)) : ?>
            <p class="nota">Se muestran los 8 con menos stock. <a href="controlador.php?action=listar">Ver todos los productos</a>.</p>
        <?php endif; ?>
    </section>

    <section aria-labelledby="t-ult">
        <h2 id="t-ult" class="subtitulo">Últimas ventas</h2>
        <div class="tabla-caja">
            <table class="tabla">
                <thead><tr><th scope="col">N°</th><th scope="col">Cliente</th><th scope="col" class="num">Total</th><th scope="col">Estado</th></tr></thead>
                <tbody>
                <?php foreach ($ultimas as $v) : ?>
                    <tr class="<?= $v['estado'] === 'Anulada' ? 'fila-oculta' : '' ?>">
                        <td><a href="ventas.php?action=detalle&amp;id=<?= (int) $v['id_venta'] ?>"><code>#<?= (int) $v['id_venta'] ?></code></a><small class="marca"><?= e(fecha_hora($v['fecha'])) ?></small></td>
                        <td><?= e($v['cliente']) ?></td>
                        <td class="num"><?= e(clp($v['total'])) ?></td>
                        <td><span class="etiqueta <?= $v['estado'] === 'Emitida' ? 'etiqueta-ok' : 'etiqueta-off' ?>"><?= e($v['estado']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$ultimas) : ?><tr><td colspan="4" class="vacio">Aún no hay ventas.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
