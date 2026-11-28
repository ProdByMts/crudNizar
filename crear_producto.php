<?php
// Si se abre esta vista directamente, redirigir al controlador para cargar las categorías.
if (!defined('NIZAR_CARGA_FORMULARIO')) {
    header('Location: controlador.php?action=agregar');
    exit;
}

$registro = $registro ?? null;
$categorias = $categorias ?? [];
$modoEdicion = is_array($registro) && !empty($registro['id_producto']);
function valorProducto($registro, $campo) {
    return htmlspecialchars((string)($registro[$campo] ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $modoEdicion ? 'Editar producto' : 'Agregar producto' ?></title>
</head>
<body>
    <h1><?= $modoEdicion ? 'Editar producto' : 'Agregar producto' ?></h1>

    <?php if (!empty($error)): ?>
        <p style="color:red"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form action="controlador.php?action=<?= $modoEdicion ? 'actualizar' : 'insertar' ?>" method="POST">
        <?php if ($modoEdicion): ?>
            <input type="hidden" name="id_producto" value="<?= (int)$registro['id_producto'] ?>">
        <?php endif; ?>

        <label for="codigo">Código:</label>
        <input type="text" id="codigo" name="codigo" maxlength="20" value="<?= valorProducto($registro, 'codigo') ?>" required>
        <br>

        <label for="nombre">Nombre:</label>
        <input type="text" id="nombre" name="nombre" maxlength="100" value="<?= valorProducto($registro, 'nombre') ?>" required>
        <br>

        <label for="descripcion">Descripción:</label>
        <input type="text" id="descripcion" name="descripcion" maxlength="200" value="<?= valorProducto($registro, 'descripcion') ?>">
        <br>

        <label for="precio_costo">Precio costo (CLP):</label>
        <input type="number" id="precio_costo" name="precio_costo" min="0" step="1" value="<?= valorProducto($registro, 'precio_costo') ?>" required>
        <br>

        <label for="precio_venta">Precio venta (CLP):</label>
        <input type="number" id="precio_venta" name="precio_venta" min="0" step="1" value="<?= valorProducto($registro, 'precio_venta') ?>" required>
        <br>

        <label for="stock">Stock:</label>
        <input type="number" id="stock" name="stock" min="0" step="1" value="<?= valorProducto($registro, 'stock') ?>" required>
        <br><br>

        <label for="id_categoria">Categoría:</label>
        <select id="id_categoria" name="id_categoria" required>
            <option value="">Seleccione una categoría</option>
            <?php foreach ($categorias as $categoria): ?>
                <option value="<?= (int)$categoria['id_categoria'] ?>"
                    <?= ((string)($registro['id_categoria'] ?? '') === (string)$categoria['id_categoria']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($categoria['nombre'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (empty($categorias)): ?>
            <p style="color:red">No se encontraron categorías. Verifica que hayas importado el SQL en la base de datos distribuidora_nizar y que la tabla categorias tenga registros.</p>
        <?php endif; ?>
        <br><br>

        <button type="submit"><?= $modoEdicion ? 'Actualizar' : 'Guardar' ?></button>
    </form>

    <br>
    <a href="controlador.php?action=listar">Volver al listado</a>
</body>
</html>
