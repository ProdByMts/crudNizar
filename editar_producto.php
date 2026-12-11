<?php
// VISTA: elegir un producto y editarlo. La abre el controlador (?action=editar&id=...).
// Recibe $productos (para el selector), $categorias, $id, $form (el producto elegido o null) y $errores.
if (!defined('DESDE_CONTROLADOR')) { header('Location: controlador.php'); exit; }

$titulo = 'Editar producto';
$menu = 'productos';
require __DIR__ . '/includes/admin_header.php';
?>
<div class="encabezado">
    <div>
        <h1>Editar producto</h1>
        <p class="sub">Elige un producto y modifica sus datos.</p>
    </div>
</div>

<!-- Selector: elige el producto a editar -->
<form class="selector" method="GET" action="controlador.php">
    <input type="hidden" name="action" value="editar">
    <label class="campo">Producto a editar
        <select name="id" required onchange="this.form.submit()">
            <option value="">Seleccione…</option>
            <?php foreach ($productos as $p) : ?>
                <option value="<?= (int) $p['id_producto'] ?>" <?= (int) $p['id_producto'] === (int) $id ? 'selected' : '' ?>>
                    <?= e($p['codigo'] . ' · ' . $p['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <noscript><button type="submit" class="boton boton-claro">Cargar producto</button></noscript>
</form>

<?php if ((int) $id === 0) : ?>
    <p class="vacio">Elige un producto de la lista para editarlo.</p>
<?php elseif ($form === null) : ?>
    <div class="aviso aviso-error" role="alert">Producto no encontrado.</div>
<?php else : ?>
    <!-- El formulario se vincula con la acción "actualizar" del controlador -->
    <form class="formulario" action="controlador.php?action=actualizar" method="POST" enctype="multipart/form-data" novalidate>
        <!-- Campo oculto: así el controlador sabe QUÉ producto actualizar -->
        <input type="hidden" name="id_producto" value="<?= (int) $id ?>">
        <?php require __DIR__ . '/includes/_form_producto.php'; ?>
        <div class="botones">
            <button type="submit" class="boton boton-oro">Guardar cambios</button>
            <a class="boton boton-claro" href="controlador.php?action=listar">Cancelar</a>
        </div>
    </form>
<?php endif; ?>
<?php require __DIR__ . '/includes/admin_footer.php'; ?>
