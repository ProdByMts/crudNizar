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

// ============================================================================
//  A PARTIR DE AQUÍ: módulos del Taller Integrador (login, ventas, compras, reportes).
//  Las reglas de negocio importantes NO están en PHP sino en la base de datos:
//  procedimientos almacenados (sql/03) y triggers (sql/02). PHP solo los llama.
// ============================================================================

// Llama a un procedimiento con parámetros de entrada. Devuelve las filas si el procedimiento
// devuelve una tabla (como sp_resumen_ventas) o un arreglo vacío si no devuelve nada.
function llamar_sp($nombre, array $parametros = []) {
    $pdo = conectar();
    $marcas = implode(', ', array_fill(0, count($parametros), '?'));
    $st = $pdo->prepare("CALL $nombre($marcas)");
    $st->execute(array_values($parametros));
    $filas = $st->columnCount() > 0 ? $st->fetchAll() : [];
    $st->closeCursor();
    return $filas;
}

// Mensaje para el usuario a partir de una excepción de la base de datos.
// Los errores de negocio (SIGNAL SQLSTATE '45000' de triggers y procedimientos) traen un texto
// pensado para personas: se muestra tal cual. Cualquier otro error SQL se esconde (no filtrar tablas).
function mensaje_de_error(PDOException $ex) {
    if (($ex->errorInfo[0] ?? '') === '45000' && !empty($ex->errorInfo[2])) {
        return $ex->errorInfo[2];
    }
    return 'La base de datos rechazó la operación. Revisa los datos e inténtalo de nuevo.';
}

// ----------------------------------------------------------------------------
//  Login: buscar al empleado por usuario
// ----------------------------------------------------------------------------
class Auth_model {
    private $conexion;

    public function __construct() {
        $this->conexion = conectar();
    }

    public function porUsuario($usuario) {
        $st = $this->conexion->prepare(
            "SELECT id_empleado, nombre, cargo, usuario, password_hash, activo
               FROM empleados WHERE usuario = :u LIMIT 1");
        $st->execute([':u' => $usuario]);
        return $st->fetch() ?: null;
    }

    // Empleado conectado: debe seguir activo y con acceso al sistema (usuario cargado)
    public function porId($id) {
        $st = $this->conexion->prepare(
            "SELECT id_empleado, nombre, cargo, usuario
               FROM empleados WHERE id_empleado = :id AND activo = 1 AND usuario IS NOT NULL");
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function hashActual($id) {
        $st = $this->conexion->prepare("SELECT password_hash FROM empleados WHERE id_empleado = :id");
        $st->execute([':id' => $id]);
        return $st->fetchColumn() ?: null;
    }

    public function guardarHash($id, $hash) {
        $st = $this->conexion->prepare("UPDATE empleados SET password_hash = :h WHERE id_empleado = :id");
        return $st->execute([':h' => $hash, ':id' => $id]);
    }
}

// ----------------------------------------------------------------------------
//  Administración de empleados y sus accesos (solo Administrador)
// ----------------------------------------------------------------------------
class Usuario_model {
    private $conexion;

    public function __construct() {
        $this->conexion = conectar();
    }

    public function listar() {
        return $this->conexion->query(
            "SELECT id_empleado, rut, nombre, cargo, correo, telefono, usuario, activo
               FROM empleados ORDER BY activo DESC, FIELD(cargo, 'Administrador', 'Vendedor', 'Bodeguero', 'Repartidor'), nombre"
        )->fetchAll();
    }

    public function porId($id) {
        $st = $this->conexion->prepare(
            "SELECT id_empleado, rut, nombre, cargo, correo, telefono, usuario, activo FROM empleados WHERE id_empleado = :id");
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function existeRut($rut) {
        $st = $this->conexion->prepare("SELECT 1 FROM empleados WHERE rut = :r");
        $st->execute([':r' => $rut]);
        return $st->fetch() !== false;
    }

    public function existeUsuario($usuario) {
        $st = $this->conexion->prepare("SELECT 1 FROM empleados WHERE usuario = :u");
        $st->execute([':u' => $usuario]);
        return $st->fetch() !== false;
    }

    // CREATE: $d trae rut, nombre, cargo, correo, telefono, usuario (o null) y password_hash (o null)
    public function crear(array $d) {
        $st = $this->conexion->prepare(
            "INSERT INTO empleados (rut, nombre, cargo, correo, telefono, usuario, password_hash)
             VALUES (:rut, :nombre, :cargo, :correo, :telefono, :usuario, :hash)");
        $st->execute([
            ':rut' => $d['rut'], ':nombre' => $d['nombre'], ':cargo' => $d['cargo'],
            ':correo' => $d['correo'], ':telefono' => $d['telefono'],
            ':usuario' => $d['usuario'], ':hash' => $d['password_hash'],
        ]);
        return (int) $this->conexion->lastInsertId();
    }

    public function setActivo($id, $activo) {
        $st = $this->conexion->prepare("UPDATE empleados SET activo = :a WHERE id_empleado = :id");
        return $st->execute([':a' => $activo ? 1 : 0, ':id' => $id]);
    }

    // ¿Cuántos administradores activos con acceso hay? (para no dejar el sistema sin administrador)
    public function contarAdminsActivos() {
        return (int) $this->conexion->query(
            "SELECT COUNT(*) FROM empleados WHERE cargo = 'Administrador' AND activo = 1 AND usuario IS NOT NULL")->fetchColumn();
    }
}

// ----------------------------------------------------------------------------
//  Ventas: punto de venta, historial, detalle y anulación
// ----------------------------------------------------------------------------
class Venta_model {
    private $conexion;

    public function __construct() {
        $this->conexion = conectar();
    }

    // Productos que se pueden vender (visibles). El carrito los busca por código, código de barras o nombre.
    public function productosVendibles() {
        return $this->conexion->query(
            "SELECT id_producto, codigo, codigo_barra, nombre, marca, precio_venta, stock
               FROM productos WHERE activo = 1 ORDER BY nombre")->fetchAll();
    }

    public function clientes() {
        return $this->conexion->query(
            "SELECT id_cliente, rut, nombre FROM clientes ORDER BY (rut = '" . RUT_MOSTRADOR . "') DESC, nombre")->fetchAll();
    }

    public function mediosPago() {
        return $this->conexion->query(
            "SELECT id_medio_pago, nombre, comision_pct FROM medios_pago
              WHERE centro_negocio = 'NIZAR' ORDER BY id_medio_pago")->fetchAll();
    }

    // Registra una venta completa. TODO en una transacción: si falla una línea (por ejemplo, sin stock)
    // no queda ni la cabecera ni las líneas anteriores. Devuelve el id de la venta.
    //   $lineas: arreglo de ['id_producto' => int, 'cantidad' => int, 'descuento' => int]
    // Lo que pasa dentro de la base de datos:
    //   sp_crear_venta -> sp_agregar_linea_venta (x cada producto) -> triggers T3 (valida) y T1 (stock, kardex, total)
    public function registrar($idCliente, $idEmpleado, $idMedioPago, $tipoDocumento, array $lineas) {
        $pdo = $this->conexion;
        $pdo->beginTransaction();
        try {
            // El id de la venta vuelve por un parámetro OUT (@id_venta), que se lee enseguida
            $st = $pdo->prepare("CALL sp_crear_venta(?, ?, ?, ?, NULL, @id_venta)");
            $st->execute([$idCliente, $idEmpleado, $idMedioPago, $tipoDocumento]);
            $st->closeCursor();
            $idVenta = (int) $pdo->query("SELECT @id_venta")->fetchColumn();
            foreach ($lineas as $l) {
                llamar_sp('sp_agregar_linea_venta', [$idVenta, $l['id_producto'], $l['cantidad'], $l['descuento']]);
            }
            $pdo->commit();
            return $idVenta;
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    // Anula una venta: sp_anular_venta devuelve el stock y escribe el kardex (también en una transacción)
    public function anular($idVenta, $idEmpleado, $motivo) {
        $pdo = $this->conexion;
        $pdo->beginTransaction();
        try {
            llamar_sp('sp_anular_venta', [$idVenta, $idEmpleado, $motivo]);
            $pdo->commit();
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    // Historial. Un vendedor solo ve sus propias ventas ($idEmpleado); el administrador ve todas (null).
    public function listar($desde, $hasta, $estado, $idEmpleado = null) {
        $sql = "SELECT v.id_venta, v.fecha, v.total, v.estado, v.tipo_documento,
                       c.nombre AS cliente, e.nombre AS vendedor, m.nombre AS medio_pago
                  FROM ventas v
                  JOIN clientes    c ON c.id_cliente    = v.id_cliente
                  JOIN empleados   e ON e.id_empleado   = v.id_empleado
                  JOIN medios_pago m ON m.id_medio_pago = v.id_medio_pago
                 WHERE v.fecha >= :desde AND v.fecha < DATE_ADD(:hasta, INTERVAL 1 DAY)";
        $p = [':desde' => $desde, ':hasta' => $hasta];
        if ($estado === 'Emitida' || $estado === 'Anulada') {
            $sql .= " AND v.estado = :estado";
            $p[':estado'] = $estado;
        }
        if ($idEmpleado !== null) {
            $sql .= " AND v.id_empleado = :emp";
            $p[':emp'] = $idEmpleado;
        }
        $sql .= " ORDER BY v.fecha DESC, v.id_venta DESC LIMIT 300";
        $st = $this->conexion->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public function cabecera($id) {
        $st = $this->conexion->prepare(
            "SELECT v.*, c.nombre AS cliente, c.rut AS rut_cliente, e.nombre AS vendedor,
                    m.nombre AS medio_pago, m.comision_pct
               FROM ventas v
               JOIN clientes    c ON c.id_cliente    = v.id_cliente
               JOIN empleados   e ON e.id_empleado   = v.id_empleado
               JOIN medios_pago m ON m.id_medio_pago = v.id_medio_pago
              WHERE v.id_venta = :id");
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function lineas($id) {
        $st = $this->conexion->prepare(
            "SELECT d.id_detalle, d.cantidad, d.precio_unitario, d.descuento, d.costo_unitario,
                    d.cantidad * d.precio_unitario - d.descuento AS subtotal,
                    p.codigo, p.nombre
               FROM detalle_venta d JOIN productos p ON p.id_producto = d.id_producto
              WHERE d.id_venta = :id ORDER BY d.id_detalle");
        $st->execute([':id' => $id]);
        return $st->fetchAll();
    }
}

// ----------------------------------------------------------------------------
//  Compras a proveedores (solo Administrador)
// ----------------------------------------------------------------------------
class Compra_model {
    private $conexion;

    public function __construct() {
        $this->conexion = conectar();
    }

    public function proveedores() {
        return $this->conexion->query("SELECT id_proveedor, rut, nombre FROM proveedores ORDER BY nombre")->fetchAll();
    }

    public function existeRutProveedor($rut) {
        $st = $this->conexion->prepare("SELECT 1 FROM proveedores WHERE rut = :r");
        $st->execute([':r' => $rut]);
        return $st->fetch() !== false;
    }

    // Todos los productos (incluso ocultos): se les puede comprar aunque ya no se muestren en el catálogo
    public function productos() {
        return $this->conexion->query(
            "SELECT id_producto, codigo, codigo_barra, nombre, marca, precio_costo, stock
               FROM productos ORDER BY nombre")->fetchAll();
    }

    // Registra una compra completa en una transacción.
    //   $proveedorNuevo: null o ['rut' => ..., 'nombre' => ...] (se crea el proveedor en la misma transacción)
    //   $lineas: arreglo de ['id_producto' => int, 'cantidad' => int, 'costo' => int]
    // Dentro de la base de datos: sp_crear_compra -> sp_agregar_linea_compra (x cada producto) -> trigger T2
    public function registrar($idProveedor, $proveedorNuevo, $idEmpleado, $fecha, $tipoDocumento, $numero, $observacion, array $lineas) {
        $pdo = $this->conexion;
        $pdo->beginTransaction();
        try {
            if ($proveedorNuevo) {
                $st = $pdo->prepare("INSERT INTO proveedores (rut, nombre) VALUES (:rut, :nombre)");
                $st->execute([':rut' => $proveedorNuevo['rut'], ':nombre' => $proveedorNuevo['nombre']]);
                $idProveedor = (int) $pdo->lastInsertId();
            }
            $st = $pdo->prepare("CALL sp_crear_compra(?, ?, ?, ?, ?, ?, @id_compra)");
            $st->execute([$idProveedor, $idEmpleado, $fecha, $tipoDocumento, $numero, $observacion]);
            $st->closeCursor();
            $idCompra = (int) $pdo->query("SELECT @id_compra")->fetchColumn();
            foreach ($lineas as $l) {
                llamar_sp('sp_agregar_linea_compra', [$idCompra, $l['id_producto'], $l['cantidad'], $l['costo']]);
            }
            $pdo->commit();
            return $idCompra;
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    // Las compras salen de la vista v_compras (neto, IVA y total se calculan, no se guardan)
    public function listar() {
        return $this->conexion->query("SELECT * FROM v_compras ORDER BY fecha DESC, id_compra DESC LIMIT 300")->fetchAll();
    }

    public function cabecera($id) {
        $st = $this->conexion->prepare("SELECT * FROM v_compras WHERE id_compra = :id");
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function lineas($id) {
        $st = $this->conexion->prepare(
            "SELECT d.cantidad, d.costo_unitario_neto, d.cantidad * d.costo_unitario_neto AS total_neto,
                    p.codigo, p.nombre
               FROM detalle_compra d JOIN productos p ON p.id_producto = d.id_producto
              WHERE d.id_compra = :id ORDER BY d.id_detalle_compra");
        $st->execute([':id' => $id]);
        return $st->fetchAll();
    }
}

// ----------------------------------------------------------------------------
//  Reportes: panel del administrador y kardex
// ----------------------------------------------------------------------------
class Reporte_model {
    private $conexion;

    public function __construct() {
        $this->conexion = conectar();
    }

    // Resumen por medio de pago: lo calcula el procedimiento almacenado sp_resumen_ventas
    public function resumenVentas($desde, $hasta) {
        return llamar_sp('sp_resumen_ventas', [$desde, $hasta]);
    }

    public function masVendidos($desde, $hasta, $limite = 5) {
        $st = $this->conexion->prepare(
            "SELECT p.codigo, p.nombre, SUM(d.cantidad) AS unidades,
                    SUM(d.cantidad * d.precio_unitario - d.descuento) AS total
               FROM detalle_venta d
               JOIN ventas v    ON v.id_venta    = d.id_venta AND v.estado = 'Emitida'
               JOIN productos p ON p.id_producto = d.id_producto
              WHERE v.fecha >= :desde AND v.fecha < DATE_ADD(:hasta, INTERVAL 1 DAY)
              GROUP BY p.id_producto, p.codigo, p.nombre
              ORDER BY unidades DESC, total DESC
              LIMIT " . (int) $limite);
        $st->execute([':desde' => $desde, ':hasta' => $hasta]);
        return $st->fetchAll();
    }

    public function stockBajo($umbral, $limite = 8) {
        $st = $this->conexion->prepare(
            "SELECT codigo, nombre, stock FROM productos
              WHERE activo = 1 AND stock <= :u ORDER BY stock, nombre LIMIT " . (int) $limite);
        $st->execute([':u' => $umbral]);
        return $st->fetchAll();
    }

    public function contarStockBajo($umbral) {
        $st = $this->conexion->prepare("SELECT COUNT(*) FROM productos WHERE activo = 1 AND stock <= :u");
        $st->execute([':u' => $umbral]);
        return (int) $st->fetchColumn();
    }

    public function ultimasVentas($limite = 6, $idEmpleado = null) {
        $sql = "SELECT v.id_venta, v.fecha, v.total, v.estado, c.nombre AS cliente, e.nombre AS vendedor
                  FROM ventas v JOIN clientes c ON c.id_cliente = v.id_cliente
                                JOIN empleados e ON e.id_empleado = v.id_empleado";
        $p = [];
        if ($idEmpleado !== null) {
            $sql .= " WHERE v.id_empleado = :emp";
            $p[':emp'] = $idEmpleado;
        }
        $st = $this->conexion->prepare($sql . " ORDER BY v.fecha DESC, v.id_venta DESC LIMIT " . (int) $limite);
        $st->execute($p);
        return $st->fetchAll();
    }

    // Ventas emitidas de hoy de un vendedor (para su panel)
    public function ventasDeHoy($idEmpleado) {
        $st = $this->conexion->prepare(
            "SELECT COUNT(*) AS ventas, COALESCE(SUM(total), 0) AS total
               FROM ventas WHERE id_empleado = :emp AND estado = 'Emitida' AND DATE(fecha) = CURDATE()");
        $st->execute([':emp' => $idEmpleado]);
        return $st->fetch();
    }

    public function productosParaKardex() {
        return $this->conexion->query("SELECT id_producto, codigo, nombre FROM productos ORDER BY nombre")->fetchAll();
    }

    // Kardex de un producto, con el saldo acumulado que calcula la vista v_kardex
    public function kardex($idProducto) {
        $st = $this->conexion->prepare(
            "SELECT * FROM v_kardex WHERE id_producto = :id ORDER BY fecha DESC, id_movimiento DESC LIMIT 300");
        $st->execute([':id' => $idProducto]);
        return $st->fetchAll();
    }
}
