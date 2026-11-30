<?php
// Incluir el archivo que contiene la definición de la clase Producto_model
require_once 'modelo.php';

// Crear una instancia del modelo
$productoModel = new Producto_model();

// Obtener la lista de productos utilizando el método getProductos
$productos = $productoModel->getProductos();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Lista de Productos</title>
</head>
<body>
    <h1>Lista de Productos - NIZAR</h1>

    <a href="controlador.php?action=agregar">Agregar producto</a>
    <br><br>

    <table border="1">
        <tr>
            <th>Código</th>
            <th>Nombre</th>
            <th>Descripción</th>
            <th>Precio costo</th>
            <th>Precio venta</th>
            <th>Stock</th>
            <th>Categoría</th>
            <th>vencimiento</th>
            <th>Acciones</th>
        </tr>
        <?php foreach ($productos as $producto) : ?>
        <tr>
            <td><?php echo $producto['codigo']; ?></td>
            <td><?php echo $producto['nombre']; ?></td>
            <td><?php echo $producto['descripcion']; ?></td>
            <td><?php echo $producto['precio_costo']; ?></td>
            <td><?php echo $producto['precio_venta']; ?></td>
            <td><?php echo $producto['stock']; ?></td>
            <td><?php echo $producto['categoria']; ?></td>
            <td><?php echo $producto['vencimiento']; ?></td>
            <td>
                
                <a href="controlador.php?action=editar&id=<?php echo $producto['id_producto']; ?>">Editar</a>
                <a href="controlador.php?action=eliminar&id=<?php echo $producto['id_producto']; ?>">Eliminar</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
