<?php
// VISTA: "¿Confirma eliminación?" del diagrama de proceso.
// Recibe $producto y $usos (cuántos registros de ventas, compras y kardex lo usan).
if (!defined('DESDE_CONTROLADOR')) { header('Location: controlador.php'); exit; }

$titulo = 'Eliminar producto';
$menu = 'productos';
require __DIR__ . '/includes/admin_header.php';
?>
<div class="encabezado">
    <div>
        <h1>Eliminar producto</h1>
    </div>
</div>

<section class="confirmar" aria-labelledby="pregunta">
    <?php if ($producto['imagen']) : ?>
        <img src="<?= e($producto['imagen']) ?>" alt="" width="96" height="96">
    <?php endif; ?>
    <div>
        <h2 id="pregunta">
            <?= $usos > 0 ? 'Este producto ya tiene historial' : '¿Eliminar este producto?' ?>
        </h2>
        <p class="producto-nombre"><code><?= e($producto['codigo']) ?></code> <?= e($producto['nombre']) ?></p>

        <?php if ($usos > 0) : ?>
            <p>Aparece en <strong><?= (int) $usos ?></strong> registro(s) de ventas, compras o movimientos de inventario.
               Si lo eliminaras se perdería ese historial, así que el sistema no lo permite.</p>
            <p>Lo que sí puedes hacer es <strong>ocultarlo</strong>: deja de verse en el catálogo público, pero el historial se conserva.</p>
            <form action="controlador.php?action=ocultar" method="POST" class="botones">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id_producto" value="<?= (int) $producto['id_producto'] ?>">
                <button type="submit" class="boton boton-oro">Ocultar del catálogo</button>
                <a class="boton boton-claro" href="controlador.php?action=listar">Volver sin cambios</a>
            </form>
        <?php else : ?>
            <p>Esta acción no se puede deshacer. El producto no tiene ventas, compras ni movimientos registrados.</p>
            <form action="controlador.php?action=eliminar" method="POST" class="botones">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id_producto" value="<?= (int) $producto['id_producto'] ?>">
                <button type="submit" class="boton boton-peligro">Sí, eliminar</button>
                <a class="boton boton-claro" href="controlador.php?action=listar">No, cancelar</a>
            </form>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
