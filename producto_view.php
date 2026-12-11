<?php
// VISTA: lista de productos. La abre el controlador (?action=listar) y le pasa $productos y $mensaje.
if (!defined('DESDE_CONTROLADOR')) { header('Location: controlador.php'); exit; }

$titulo = 'Productos';
$menu = 'productos';
$esAdmin = es_admin();   // el Vendedor ve el catálogo pero no costos, márgenes ni botones de edición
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
        <p class="sub"><?= $esAdmin ? 'Aquí cargas y corriges lo que se ve en el catálogo público.' : 'Consulta de precios y stock (solo lectura).' ?></p>
    </div>
    <?php if ($esAdmin) : ?><a class="boton boton-oro" href="controlador.php?action=agregar">+ Agregar producto</a><?php endif; ?>
</div>

<?php if ($mensaje) : ?>
    <div class="aviso aviso-<?= $mensaje['tipo'] === 'ok' ? 'ok' : 'error' ?>" role="<?= $mensaje['tipo'] === 'ok' ? 'status' : 'alert' ?>">
        <?= e($mensaje['texto']) ?>
    </div>
<?php endif; ?>

<ul class="resumen" aria-label="Resumen del inventario">
    <li><strong><?= count($productos) ?></strong> productos</li>
    <?php if ($esAdmin) : ?><li><strong><?= $sinCosto ?></strong> sin costo cargado</li><?php endif; ?>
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
                <?php if ($esAdmin) : ?><th scope="col" class="num">Costo neto</th><?php endif; ?>
                <th scope="col" class="num">Venta</th>
                <?php if ($esAdmin) : ?><th scope="col" class="num">Margen</th><?php endif; ?>
                <th scope="col" class="num">Stock</th>
                <th scope="col">Vence</th>
                <th scope="col">Estado</th>
                <?php if ($esAdmin) : ?><th scope="col">Acciones</th><?php endif; ?>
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
                <?php if ($esAdmin) : ?><td class="num"><?= (int) $producto['precio_costo'] === 0 ? '<span class="falta">sin cargar</span>' : e(clp($producto['precio_costo'])) ?></td><?php endif; ?>
                <td class="num"><?= e(clp($producto['precio_venta'])) ?></td>
                <?php if ($esAdmin) : ?><td class="num"><?= $margen === null ? '<span class="falta">—</span>' : e(number_format($margen, 1, ',', '.')) . ' %' ?></td><?php endif; ?>
                <td class="num"><?= (int) $producto['stock'] ?></td>
                <td><?= $producto['vencimiento'] ? e(date('d-m-Y', strtotime($producto['vencimiento']))) : '<span class="falta">—</span>' ?></td>
                <td><span class="etiqueta <?= (int) $producto['activo'] ? 'etiqueta-ok' : 'etiqueta-off' ?>"><?= (int) $producto['activo'] ? 'Visible' : 'Oculto' ?></span></td>
                <?php if ($esAdmin) : ?>
                <td class="acciones">
                    <a href="controlador.php?action=editar&amp;id=<?= (int) $producto['id_producto'] ?>">Editar</a>
                    <a class="peligro" href="controlador.php?action=confirmar_eliminar&amp;id=<?= (int) $producto['id_producto'] ?>">Eliminar</a>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
