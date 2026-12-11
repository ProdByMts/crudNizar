<?php
// VISTA: kardex. Recibe $productos, $id (producto elegido o 0) y $movimientos.
if (!defined('DESDE_CONTROLADOR')) { header('Location: ../kardex.php'); exit; }

$titulo = 'Kardex';
$menu = 'kardex';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="encabezado">
    <div>
        <h1>Kardex</h1>
        <p class="sub">Todas las entradas y salidas de un producto, con su saldo. Se escribe solo al comprar, vender o anular.</p>
    </div>
</div>

<form method="GET" action="kardex.php" class="filtros">
    <label class="campo campo-ancho">Producto
        <select name="id" onchange="this.form.submit()">
            <option value="0">— Elige un producto —</option>
            <?php foreach ($productos as $p) : ?>
                <option value="<?= (int) $p['id_producto'] ?>" <?= $id === (int) $p['id_producto'] ? 'selected' : '' ?>><?= e($p['codigo']) ?> · <?= e($p['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <noscript><button type="submit" class="boton boton-tinta">Ver</button></noscript>
</form>

<?php if ($id > 0) : ?>
<div class="tabla-caja">
    <table class="tabla">
        <thead>
            <tr>
                <th scope="col">Fecha</th>
                <th scope="col">Bodega</th>
                <th scope="col">Movimiento</th>
                <th scope="col" class="num">Entrada</th>
                <th scope="col" class="num">Salida</th>
                <th scope="col" class="num">Saldo</th>
                <th scope="col">Detalle</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($movimientos as $m) : ?>
            <tr>
                <td><?= e(fecha_hora($m['fecha'])) ?></td>
                <td><?= e($m['bodega']) ?></td>
                <td><?= e($m['tipo']) ?><?= $m['centro_destino'] ? ' → ' . e($m['centro_destino']) : '' ?></td>
                <td class="num"><?= (int) $m['entrada'] > 0 ? (int) $m['entrada'] : '' ?></td>
                <td class="num"><?= (int) $m['salida'] > 0 ? (int) $m['salida'] : '' ?></td>
                <td class="num"><strong><?= (int) $m['saldo'] ?></strong></td>
                <td><?= e($m['observacion']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$movimientos) : ?><tr><td colspan="7" class="vacio">Este producto aún no tiene movimientos.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
