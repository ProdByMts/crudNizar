<?php
// ============================================================================
//  MODELO: es el único archivo que habla con la base de datos.
//  Tiene dos clases:
//    Producto_model : lo que usa el CRUD del administrador (crear, leer, actualizar, borrar)
//    Catalogo_model : lo que usa la página pública (solo lectura)
// ============================================================================
require_once __DIR__ . '/config.php';

// Abre UNA sola conexión PDO y la reutiliza (patrón "singleton" simple).
function conectar() {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // los errores de SQL lanzan excepción
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,                  // consultas preparadas reales
            ]
        );
    }
    return $pdo;
}

// ----------------------------------------------------------------------------
//  CRUD de productos (panel de administración)
// ----------------------------------------------------------------------------
class Producto_model {
    private $conexion;

    public function __construct() {
        $this->conexion = conectar();
    }

    // READ: trae todos los productos (con el nombre de su categoría)
    public function getProductos() {
        $query = "SELECT p.*, c.nombre AS categoria
                  FROM productos p
                  INNER JOIN categorias c ON c.id_categoria = p.id_categoria
                  ORDER BY p.id_producto";
        return $this->conexion->query($query)->fetchAll();
    }

    // READ: trae UN producto por su id (devuelve una lista con 0 o 1 elementos)
    public function getProducto($id) {
        $statement = $this->conexion->prepare("SELECT * FROM productos WHERE id_producto = :id");
        $statement->execute([':id' => $id]);
        return $statement->fetchAll();
    }

    // READ: trae las categorías (para llenar el <select> de los formularios)
    public function getCategorias() {
        return $this->conexion->query("SELECT id_categoria, nombre FROM categorias ORDER BY nombre")->fetchAll();
    }

    // ¿Ya existe OTRO producto con ese código? (el código es UNIQUE)
    // Al insertar se pasa $id = 0; al actualizar, el id del producto que se edita.
    public function existeCodigo($codigo, $id) {
        $statement = $this->conexion->prepare("SELECT 1 FROM productos WHERE codigo = :codigo AND id_producto <> :id");
        $statement->execute([':codigo' => $codigo, ':id' => $id]);
        return $statement->fetch() !== false;
    }

    // Lo mismo para el código de barras (opcional, pero si viene no puede repetirse)
    public function existeCodigoBarra($codigoBarra, $id) {
        $statement = $this->conexion->prepare("SELECT 1 FROM productos WHERE codigo_barra = :cb AND id_producto <> :id");
        $statement->execute([':cb' => $codigoBarra, ':id' => $id]);
        return $statement->fetch() !== false;
    }

    public function existeCategoria($idCategoria) {
        $statement = $this->conexion->prepare("SELECT 1 FROM categorias WHERE id_categoria = :id");
        $statement->execute([':id' => $idCategoria]);
        return $statement->fetch() !== false;
    }

    // Cuenta cuántos registros (ventas, compras y movimientos de kardex) usan este producto.
    // Si hay alguno, NO se puede borrar: se perdería el historial. Se puede ocultar del catálogo.
    public function contarUsos($id) {
        $query = "SELECT (SELECT COUNT(*) FROM detalle_venta           WHERE id_producto = :id1)
                       + (SELECT COUNT(*) FROM detalle_compra          WHERE id_producto = :id2)
                       + (SELECT COUNT(*) FROM movimientos_inventario  WHERE id_producto = :id3) AS total";
        $statement = $this->conexion->prepare($query);
        $statement->execute([':id1' => $id, ':id2' => $id, ':id3' => $id]);
        return (int) $statement->fetch()['total'];
    }

    // CREATE: inserta un nuevo producto y devuelve su id.
    // $d es un arreglo con las claves: codigo, codigo_barra, nombre, marca, descripcion,
    // precio_costo, precio_venta, stock, id_categoria, vencimiento, imagen, activo
    public function insertProducto(array $d) {
        $query = "INSERT INTO productos
                    (codigo, codigo_barra, nombre, marca, descripcion, precio_costo, precio_venta,
                     stock, id_categoria, vencimiento, imagen, activo)
                  VALUES
                    (:codigo, :codigo_barra, :nombre, :marca, :descripcion, :precio_costo, :precio_venta,
                     :stock, :id_categoria, :vencimiento, :imagen, :activo)";
        $this->conexion->prepare($query)->execute($this->parametros($d));
        return (int) $this->conexion->lastInsertId();
    }

    // UPDATE: modifica un producto existente.
    // Si no se sube una imagen nueva ($d['imagen'] = null) se conserva la que ya tenía.
    public function updateProducto($id, array $d) {
        $query = "UPDATE productos
                  SET codigo = :codigo, codigo_barra = :codigo_barra, nombre = :nombre, marca = :marca,
                      descripcion = :descripcion, precio_costo = :precio_costo, precio_venta = :precio_venta,
                      stock = :stock, id_categoria = :id_categoria, vencimiento = :vencimiento,
                      imagen = COALESCE(:imagen, imagen), activo = :activo
                  WHERE id_producto = :id";
        $parametros = $this->parametros($d);
        $parametros[':id'] = $id;
        return $this->conexion->prepare($query)->execute($parametros);
    }

    // Oculta (activo = 0) o vuelve a mostrar un producto en el catálogo público
    public function setActivo($id, $activo) {
        $statement = $this->conexion->prepare("UPDATE productos SET activo = :activo WHERE id_producto = :id");
        return $statement->execute([':activo' => $activo ? 1 : 0, ':id' => $id]);
    }

    // DELETE: elimina un producto
    public function deleteProducto($id) {
        $statement = $this->conexion->prepare("DELETE FROM productos WHERE id_producto = :id");
        return $statement->execute([':id' => $id]);
    }

    // Arma los parámetros de INSERT/UPDATE en un solo lugar (así no se repiten 12 líneas)
    private function parametros(array $d) {
        return [
            ':codigo'       => $d['codigo'],
            ':codigo_barra' => $d['codigo_barra'],
            ':nombre'       => $d['nombre'],
            ':marca'        => $d['marca'],
            ':descripcion'  => $d['descripcion'],
            ':precio_costo' => $d['precio_costo'],
            ':precio_venta' => $d['precio_venta'],
            ':stock'        => $d['stock'],
            ':id_categoria' => $d['id_categoria'],
            ':vencimiento'  => $d['vencimiento'],
            ':imagen'       => $d['imagen'],
            ':activo'       => $d['activo'],
        ];
    }
}

// ----------------------------------------------------------------------------
//  Consultas de solo lectura para la página pública
// ----------------------------------------------------------------------------
class Catalogo_model {
    private $conexion;

    public function __construct() {
        $this->conexion = conectar();
    }

    // Categorías que tienen al menos un producto visible, con su cantidad
    public function categorias() {
        $query = "SELECT c.id_categoria, c.nombre, c.descripcion, COUNT(p.id_producto) AS total
                  FROM categorias c
                  LEFT JOIN productos p ON p.id_categoria = c.id_categoria AND p.activo = 1
                  GROUP BY c.id_categoria, c.nombre, c.descripcion
                  HAVING total > 0
                  ORDER BY c.id_categoria";
        return $this->conexion->query($query)->fetchAll();
    }

    // Productos visibles (activo = 1), en el mismo orden del catálogo en PDF
    public function productos() {
        $query = "SELECT id_producto, codigo, nombre, marca, descripcion, precio_venta, stock, id_categoria, imagen
                  FROM productos
                  WHERE activo = 1
                  ORDER BY id_categoria, id_producto";
        return $this->conexion->query($query)->fetchAll();
    }

    // Promociones activas y vigentes (si no tienen fechas, siempre están vigentes)
    public function promociones() {
        $query = "SELECT * FROM promociones
                  WHERE activa = 1
                    AND (fecha_inicio IS NULL OR fecha_inicio <= CURDATE())
                    AND (fecha_fin    IS NULL OR fecha_fin    >= CURDATE())
                  ORDER BY destacada DESC, id_promocion";
        return $this->conexion->query($query)->fetchAll();
    }

    // Servicios (impresión, fotocopias, escáner, plastificado) agrupados por tipo
    public function servicios() {
        $query = "SELECT * FROM servicios WHERE activo = 1
                  ORDER BY FIELD(tipo, 'Impresión', 'Fotocopia', 'Escáner', 'Plastificado'), id_servicio";
        return $this->conexion->query($query)->fetchAll();
    }
}
