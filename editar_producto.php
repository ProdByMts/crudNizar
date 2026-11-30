Editar producto
 · PHP
<?php
// Esta vista permite ELEGIR un producto (por id o nombre) y luego editarlo.
require_once 'modelo.php';
$productoModel = new Producto_model();
 
// Si no viene id en la dirección, usamos 0 (ningún producto elegido)
$id = $_GET['id'] ?? 0;
 
$productos = $productoModel->getProductos();   // lista para el selector
$lista = $productoModel->getProducto($id);     // el producto elegido (vacío si id = 0)
$categorias = $productoModel->getCategorias(); // lista para el desplegable de categoría
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Editar Producto</title>
</head>
<body>
    <h1>Editar Producto</h1>
 
    <!-- Selector: elige el producto a editar -->
    <form method="GET" action="controlador.php">
        <input type="hidden" name="action" value="editar">
        <label for="id">Elige el producto a editar:</label>
        <select name="id" id="id" required>
            <option value="">seleccione</option>
            <?php foreach ($productos as $p) : ?>
                <option value="<?php echo $p['id_producto']; ?>"
                    <?php if ($p['id_producto'] == $id) { echo "selected"; } ?>>
                    <?php echo $p['id_producto'] . ' - ' . $p['nombre']; ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="submit" value="Cargar producto">
    </form>
    <br>
 
    <?php if ($id == 0) : ?>
        <p>Elige un producto de la lista para editarlo.</p>
    <?php elseif (count($lista) == 0) : ?>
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
 
            <label for="vencimiento">Vencimiento:</label>
            <input type="date" name="vencimiento" value="<?php echo $producto['vencimiento']; ?>"><br>
 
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
 