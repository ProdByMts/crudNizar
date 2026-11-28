<?php
class Producto_model {
    private $conexion;

    public function __construct() {
        $this->conexion = new PDO(
            "mysql:host=localhost;dbname=distribuidora_nizar;charset=utf8mb4",
            "root",
            ""
        );
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function getProductos() {
        $sql = "SELECT p.*, c.nombre AS categoria
                FROM productos p
                INNER JOIN categorias c ON c.id_categoria = p.id_categoria
                ORDER BY p.id_producto";
        return $this->conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProducto($id) {
        $sql = "SELECT * FROM productos WHERE id_producto = :id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getCategorias() {
        $sql = "SELECT id_categoria, nombre FROM categorias ORDER BY nombre";
        return $this->conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function insertProducto($codigo, $nombre, $descripcion, $precioCosto, $precioVenta, $stock, $idCategoria) {
        $sql = "INSERT INTO productos
                (codigo, nombre, descripcion, precio_costo, precio_venta, stock, id_categoria)
                VALUES
                (:codigo, :nombre, :descripcion, :precioCosto, :precioVenta, :stock, :idCategoria)";
        $stmt = $this->conexion->prepare($sql);
        return $stmt->execute([
            ':codigo' => $codigo,
            ':nombre' => $nombre,
            ':descripcion' => $descripcion,
            ':precioCosto' => $precioCosto,
            ':precioVenta' => $precioVenta,
            ':stock' => $stock,
            ':idCategoria' => $idCategoria
        ]);
    }

    public function updateProducto($id, $codigo, $nombre, $descripcion, $precioCosto, $precioVenta, $stock, $idCategoria) {
        $sql = "UPDATE productos
                SET codigo = :codigo, nombre = :nombre, descripcion = :descripcion,
                    precio_costo = :precioCosto, precio_venta = :precioVenta,
                    stock = :stock, id_categoria = :idCategoria
                WHERE id_producto = :id";
        $stmt = $this->conexion->prepare($sql);
        return $stmt->execute([
            ':codigo' => $codigo,
            ':nombre' => $nombre,
            ':descripcion' => $descripcion,
            ':precioCosto' => $precioCosto,
            ':precioVenta' => $precioVenta,
            ':stock' => $stock,
            ':idCategoria' => $idCategoria,
            ':id' => $id
        ]);
    }

    public function deleteProducto($id) {
        $stmt = $this->conexion->prepare("DELETE FROM productos WHERE id_producto = :id");
        return $stmt->execute([':id' => $id]);
    }
}
?>
