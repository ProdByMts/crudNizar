<?php
// VISTA: lista de productos. La abre el controlador (?action=listar) y le pasa $productos y $mensaje.
if (!defined('DESDE_CONTROLADOR')) { header('Location: controlador.php'); exit; }

$titulo = 'Productos';
$sinCosto = 0;
$sinStock = 0;
$ocultos = 0;
foreach ($productos as $p) {
    if ((int) $p['precio_costo'] === 0) { $sinCosto++; }
    if ((int) $p['stock'] === 0)        { $sinStock++; }
    if (!(int) $p['activo'])            { $ocultos++; }
}
require __DIR__ . '/includes/admin_header.php';
?>
<div class="encabezado">
    <div>
        <h1>Productos</h1>
        <p class="sub">Aquí cargas y corriges lo que se ve en el catálogo público.</p>
    </div>
    <a class="boton boton-oro" href="controlador.php?action=agregar">+ Agregar producto</a>
</div>

<?php if ($mensaje) : ?>
    <div class="aviso aviso-<?= $mensaje['tipo'] === 'ok' ? 'ok' : 'error' ?>" role="<?= $mensaje['tipo'] === 'ok' ? 'status' : 'alert' ?>">
        <?= e($mensaje['texto']) ?>
    </div>
<?php endif; ?>

<ul class="resumen" aria-label="Resumen del inventario">
    <li><strong><?= count($productos) ?></strong> productos</li>
    <li><strong><?= $sinCosto ?></strong> sin costo cargado</li>
    <li><strong><?= $sinStock ?></strong> con stock 0</li>
    <li><strong><?= $ocultos ?></strong> ocultos</li>
</ul>

<div class="herramientas">
    <label class="campo campo-buscar">
        <span class="solo-lector">Buscar producto</span>
        <input type="search" id="buscar-tabla" placeholder="Buscar por código, nombre, marca o categoría…" autocomplete="off">
    </label>
    <span id="contador-tabla" class="contador" aria-live="polite"></span>
</div>

<div class="tabla-caja">
    <table class="tabla" id="tabla-productos">
        <thead>
            <tr>
                <th scope="col">Foto</th>
                <th scope="col">Código</th>
                <th scope="col">Producto</th>
                <th scope="col">Categoría</th>
                <th scope="col" class="num">Costo neto</th>
                <th scope="col" class="num">Venta</th>
                <th scope="col" class="num">Margen</th>
                <th scope="col" class="num">Stock</th>
                <th scope="col">Vence</th>
                <th scope="col">Estado</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($productos as $producto) :
            $margen = margen_pct($producto['precio_venta'], $producto['precio_costo']);
            $buscar = mb_strtolower($producto['codigo'] . ' ' . $producto['nombre'] . ' ' . $producto['marca'] . ' ' . $producto['categoria']);
        ?>
            <tr data-buscar="<?= e($buscar) ?>" class="<?= (int) $producto['activo'] ? '' : 'fila-oculta' ?>">
                <td>
                    <?php if ($producto['imagen']) : ?>
                        <img class="mini" src="<?= e($producto['imagen']) ?>" alt="" loading="lazy" width="44" height="44">
                    <?php endif; ?>
                </td>
                <td><code><?= e($producto['codigo']) ?></code></td>
                <td>
                    <?= e($producto['nombre']) ?>
                    <?php if ($producto['marca']) : ?><small class="marca"><?= e($producto['marca']) ?></small><?php endif; ?>
                </td>
                <td><?= e($producto['categoria']) ?></td>
                <td class="num"><?= (int) $producto['precio_costo'] === 0 ? '<span class="falta">sin cargar</span>' : e(clp($producto['precio_costo'])) ?></td>
                <td class="num"><?= e(clp($producto['precio_venta'])) ?></td>
                <td class="num"><?= $margen === null ? '<span class="falta">—</span>' : e(number_format($margen, 1, ',', '.')) . ' %' ?></td>
                <td class="num"><?= (int) $producto['stock'] ?></td>
                <td><?= $producto['vencimiento'] ? e(date('d-m-Y', strtotime($producto['vencimiento']))) : '<span class="falta">—</span>' ?></td>
                <td><span class="etiqueta <?= (int) $producto['activo'] ? 'etiqueta-ok' : 'etiqueta-off' ?>"><?= (int) $producto['activo'] ? 'Visible' : 'Oculto' ?></span></td>
                <td class="acciones">
                    <a href="controlador.php?action=editar&amp;id=<?= (int) $producto['id_producto'] ?>">Editar</a>
                    <a class="peligro" href="controlador.php?action=confirmar_eliminar&amp;id=<?= (int) $producto['id_producto'] ?>">Eliminar</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
