<?php
require_once 'modelo.php';
$productoModel = new Producto_model();
$productos = $productoModel->getProductos();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de productos - NIZAR</title>
</head>
<body>
    <h1>Lista de productos - NIZAR</h1>

    <?php if (isset($_GET['mensaje'])): ?>
        <p style="color:green">
            <?php
            $mensajes = [
                'agregado' => 'Producto agregado correctamente.',
                'actualizado' => 'Producto actualizado correctamente.',
                'eliminado' => 'Producto eliminado correctamente.'
            ];
            echo htmlspecialchars($mensajes[$_GET['mensaje']] ?? '', ENT_QUOTES, 'UTF-8');
            ?>
        </p>
    <?php endif; ?>

    <a href="controlador.php?action=agregar">Agregar producto</a>
    <br><br>

    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Código</th>
                <th>Nombre</th>
                <th>Descripción</th>
                <th>Precio costo</th>
                <th>Precio venta</th>
                <th>Stock</th>
                <th>Categoría</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($productos as $producto): ?>
            <tr>
                <td><?= htmlspecialchars($producto['codigo'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($producto['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= number_format((int)$producto['precio_costo'], 0, ',', '.') ?></td>
                <td><?= number_format((int)$producto['precio_venta'], 0, ',', '.') ?></td>
                <td><?= (int)$producto['stock'] ?></td>
                <td><?= htmlspecialchars($producto['categoria'], ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                    <a href="controlador.php?action=editar&id=<?= (int)$producto['id_producto'] ?>">Editar</a>
                    |
                    <a href="controlador.php?action=eliminar&id=<?= (int)$producto['id_producto'] ?>"
                       onclick="return confirm('¿Seguro que deseas eliminar este producto?');">Eliminar</a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$productos): ?>
            <tr><td colspan="8">No hay productos registrados.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
