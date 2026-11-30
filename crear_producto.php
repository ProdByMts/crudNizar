<?php
// Esta vista trae las categorías desde el modelo para llenar el <select>
require_once 'modelo.php';
$productoModel = new Producto_model();
$categorias = $productoModel->getCategorias();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Agregar Producto</title>
</head>
<body>
    <h1>Agregar Producto</h1>

    <!-- Se declara que la acción se vincula con el controlador, con la acción insertar -->
    <form action="controlador.php?action=insertar" method="POST">
        <label for="codigo">Código:</label>
        <input type="text" name="codigo" required><br>

        <label for="nombre">Nombre:</label>
        <input type="text" name="nombre" required><br>

        <label for="descripcion">Descripción:</label>
        <input type="text" name="descripcion"><br>

        <label for="precio_costo">Precio costo (CLP):</label>
        <input type="number" name="precio_costo" required><br>

        <label for="precio_venta">Precio venta (CLP):</label>
        <input type="number" name="precio_venta" required><br>

        <label for="stock">Stock:</label>
        <input type="number" name="stock" required><br>

        <label for="vencimiento">Vencimiento:</label>
        <input type="date" id="vencimiento" name="vencimiento">

        <p>
            <label for="id_categoria">Categoría</label><br>
            <select id="id_categoria" name="id_categoria" required>
                <option value="">seleccione</option>
                <?php foreach ($categorias as $categoria) : ?>
                    <option value="<?php echo $categoria['id_categoria']; ?>"><?php echo $categoria['nombre']; ?></option>
                <?php endforeach; ?>
            </select>
        </p>

        <input type="submit" value="Guardar">
    </form>

    <br>
    <a href="controlador.php?action=listar">Volver al listado</a>
</body>
</html>
