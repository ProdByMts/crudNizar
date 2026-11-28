<?php
// Esta vista lee el id desde la URL (?id=3), trae ese producto y las categorías
require_once 'modelo.php';
$productoModel = new Producto_model();

$id = $_GET['id'];
$lista = $productoModel->getProducto($id);
$categorias = $productoModel->getCategorias();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Editar Producto</title>
</head>
<body>
    <h1>Editar Producto</h1>

    <?php if (count($lista) == 0) : ?>
        <p>Producto no encontrado</p>
    <?php else : ?>
        <?php $producto = $lista[0]; ?>

        <!-- Vinculamos el formulario con la acción actualizar del controlador -->
        <form action="controlador.php?action=actualizar" method="POST">
            <!-- Campo oculto: así el controlador sabe QUÉ producto actualizar -->
            <input type="hidden" name="id_producto" value="<?php echo $producto['id_producto']; ?>">

            <label for="codigo">Código:</label>
            <input type="text" name="codigo" value="<?php echo $producto['codigo']; ?>" required><br>

            <label for="nombre">Nombre:</label>
            <input type="text" name="nombre" value="<?php echo $producto['nombre']; ?>" required><br>

            <label for="descripcion">Descripción:</label>
            <input type="text" name="descripcion" value="<?php echo $producto['descripcion']; ?>"><br>

            <label for="precio_costo">Precio costo (CLP):</label>
            <input type="number" name="precio_costo" value="<?php echo $producto['precio_costo']; ?>" required><br>

            <label for="precio_venta">Precio venta (CLP):</label>
            <input type="number" name="precio_venta" value="<?php echo $producto['precio_venta']; ?>" required><br>

            <label for="stock">Stock:</label>
            <input type="number" name="stock" value="<?php echo $producto['stock']; ?>" required><br>

            <p>
                <label for="id_categoria">Categoría</label><br>
                <select id="id_categoria" name="id_categoria" required>
                    <?php foreach ($categorias as $categoria) : ?>
                        <option value="<?php echo $categoria['id_categoria']; ?>"
                            <?php if ($categoria['id_categoria'] == $producto['id_categoria']) { echo "selected"; } ?>>
                            <?php echo $categoria['nombre']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <input type="submit" value="Actualizar">
        </form>
    <?php endif; ?>

    <br>
    <a href="controlador.php?action=listar">Volver al listado</a>
</body>
</html>
