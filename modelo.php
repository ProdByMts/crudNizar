<?php
// MODELO: es el único archivo que habla con la base de datos.
class Producto_model {
    private $conexion;

    public function __construct() {
        // Realiza la conexión a la base de datos
        // nombre BD y credenciales (en XAMPP: usuario root y contraseña vacía)
        $this->conexion = new PDO("mysql:host=localhost;dbname=distribuidora_nizar;charset=utf8mb4", "root", "");
    }

    // READ: trae todos los productos (con el nombre de su categoría)
    public function getProductos() {
        $query = "SELECT p.*, c.nombre AS categoria
                  FROM productos p
                  INNER JOIN categorias c ON c.id_categoria = p.id_categoria
                  ORDER BY p.id_producto";
        $statement = $this->conexion->query($query);
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);
        return $result;
    }

    // READ: trae UN producto por su id (devuelve una lista con 0 o 1 elementos)
    public function getProducto($id) {
        $query = "SELECT * FROM productos WHERE id_producto = :id";
        $statement = $this->conexion->prepare($query);
        $statement->bindParam(':id', $id);
        $statement->execute();
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);
        return $result;
    }

    // READ: trae las categorías (para llenar el <select> de los formularios)
    public function getCategorias() {
        $query = "SELECT id_categoria, nombre FROM categorias ORDER BY nombre";
        $statement = $this->conexion->query($query);
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);
        return $result;
    }

    // Revisa si ya existe OTRO producto con ese código (el código es UNIQUE).
    // Al insertar se pasa $id = 0; al actualizar se pasa el id del producto que se edita.
    public function existeCodigo($codigo, $id) {
        $query = "SELECT id_producto FROM productos WHERE codigo = :codigo AND id_producto <> :id";
        $statement = $this->conexion->prepare($query);
        $statement->bindParam(':codigo', $codigo);
        $statement->bindParam(':id', $id);
        $statement->execute();
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);
        return count($result) > 0;
    }

    // Cuenta cuántas líneas de venta usan este producto (si hay, no se puede eliminar).
    public function contarVentasProducto($id) {
        $query = "SELECT COUNT(*) AS total FROM detalle_venta WHERE id_producto = :id";
        $statement = $this->conexion->prepare($query);
        $statement->bindParam(':id', $id);
        $statement->execute();
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);
        return $result[0]['total'];
    }

    // CREATE: inserta un nuevo producto en la base de datos
    public function insertProducto($codigo, $nombre, $descripcion, $precioCosto, $precioVenta, $stock, $idCategoria, $vencimiento) {
        $query = "INSERT INTO productos (codigo, nombre, descripcion, precio_costo, precio_venta, stock, id_categoria, vencimiento)
                  VALUES (:codigo, :nombre, :descripcion, :precioCosto, :precioVenta, :stock, :idCategoria, :vencimiento)";
        $statement = $this->conexion->prepare($query);
        $statement->bindParam(':codigo', $codigo);
        $statement->bindParam(':nombre', $nombre);
        $statement->bindParam(':descripcion', $descripcion);
        $statement->bindParam(':precioCosto', $precioCosto);
        $statement->bindParam(':precioVenta', $precioVenta);
        $statement->bindParam(':stock', $stock);
        $statement->bindParam(':idCategoria', $idCategoria);
        $statement->bindParam(':vencimiento', $vencimiento);
        $result = $statement->execute();
        return $result;
    }

    // UPDATE: modifica un producto existente
    public function updateProducto($id, $codigo, $nombre, $descripcion, $precioCosto, $precioVenta, $stock, $idCategoria, $vencimiento) {
        $query = "UPDATE productos
                  SET codigo = :codigo, nombre = :nombre, descripcion = :descripcion,
                      precio_costo = :precioCosto, precio_venta = :precioVenta,
                      stock = :stock, id_categoria = :idCategoria, vencimiento = :vencimiento
                  WHERE id_producto = :id";
        $statement = $this->conexion->prepare($query);
        $statement->bindParam(':id', $id);
        $statement->bindParam(':codigo', $codigo);
        $statement->bindParam(':nombre', $nombre);
        $statement->bindParam(':descripcion', $descripcion);
        $statement->bindParam(':precioCosto', $precioCosto);
        $statement->bindParam(':precioVenta', $precioVenta);
        $statement->bindParam(':stock', $stock);
        $statement->bindParam(':idCategoria', $idCategoria);
        $statement->bindParam(':vencimiento', $vencimiento, PDO::PARAM_STR);
        $result = $statement->execute();
        return $result;
    }

    // DELETE: elimina un producto
    public function deleteProducto($id) {
        $query = "DELETE FROM productos WHERE id_producto = :id";
        $statement = $this->conexion->prepare($query);
        $statement->bindParam(':id', $id);
        $result = $statement->execute();
        return $result;
    }
}
?>
