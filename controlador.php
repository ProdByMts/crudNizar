<?php
// CONTROLADOR: recibe lo que pide el usuario (?action=...), usa el modelo y muestra la vista.
require_once 'modelo.php';

class Producto_controller {
    private $model;

    public function __construct() {
        $this->model = new Producto_model();
    }

    // Muestra la lista (la vista trae los datos con el modelo)
    public function listarProductos() {
        require_once 'producto_view.php';
    }

    // Muestra el formulario vacío para crear
    public function mostrarFormulario() {
        require_once 'crear_producto.php';
    }

    // Muestra el formulario lleno para editar (la vista lee el id desde la URL)
    public function mostrarEditarFormulario() {
        require_once 'editar_producto.php';
    }

    // CREATE: obtiene los datos del formulario y los inserta en la base de datos
    public function agregarProducto() {
        $codigo = $_POST['codigo'];
        $nombre = $_POST['nombre'];
        $descripcion = $_POST['descripcion'];
        $precioCosto = $_POST['precio_costo'];
        $precioVenta = $_POST['precio_venta'];
        $stock = $_POST['stock'];
        $idCategoria = $_POST['id_categoria'];
        $vencimiento = !empty($_POST['vencimiento'])
            ? $_POST['vencimiento'] 
            : null;

        // Primero revisamos que el código no esté repetido (0 = no estamos editando nadie)
        if ($this->model->existeCodigo($codigo, 0)) {
            echo "Error: ya existe un producto con el código " . $codigo;
        } else {
            $resultado = $this->model->insertProducto($codigo, $nombre, $descripcion, $precioCosto, $precioVenta, $stock, $idCategoria, $vencimiento);

            if ($resultado) {
                echo "Producto agregado correctamente";
            } else {
                echo "Error al agregar el producto";
            }
        }
        echo "<br><a href='controlador.php?action=listar'>Volver al listado</a>";
    }

    // UPDATE: obtiene los datos del formulario de edición y actualiza el producto
    public function editarProducto() {
        $id = $_POST['id_producto'];
        $codigo = $_POST['codigo'];
        $nombre = $_POST['nombre'];
        $descripcion = $_POST['descripcion'];
        $precioCosto = $_POST['precio_costo'];
        $precioVenta = $_POST['precio_venta'];
        $stock = $_POST['stock'];
        $idCategoria = $_POST['id_categoria'];
        $vencimiento = $_POST['vencimiento'];

        // Revisamos que el código no lo tenga OTRO producto (por eso pasamos $id)
        if ($this->model->existeCodigo($codigo, $id)) {
            echo "Error: otro producto ya tiene el código " . $codigo;
        } else {
            $resultado = $this->model->updateProducto($id, $codigo, $nombre, $descripcion, $precioCosto, $precioVenta, $stock, $idCategoria, $vencimiento);

            if ($resultado) {
                echo "Producto actualizado correctamente";
            } else {
                echo "Error al actualizar el producto";
            }
        }
        echo "<br><a href='controlador.php?action=listar'>Volver al listado</a>";
    }

    // DELETE: elimina un producto (si no tiene ventas asociadas)
    public function eliminarProducto($id) {
        if ($this->model->contarVentasProducto($id) > 0) {
            echo "No se puede eliminar: el producto tiene ventas registradas";
        } else {
            $resultado = $this->model->deleteProducto($id);

            if ($resultado) {
                echo "Producto eliminado correctamente";
            } else {
                echo "Error al eliminar el producto";
            }
        }
        echo "<br><a href='controlador.php?action=listar'>Volver al listado</a>";
    }
}

// Uso del controlador
$productoController = new Producto_controller();

// Acciones según las rutas
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    switch ($action) {
        case 'listar':
            $productoController->listarProductos();
            break;
        case 'agregar':
            $productoController->mostrarFormulario();
            break;
        case 'insertar':
            $productoController->agregarProducto();
            break;
        case 'editar':
            $productoController->mostrarEditarFormulario();
            break;
        case 'actualizar':
            $productoController->editarProducto();
            break;
        case 'eliminar':
            $id = $_GET['id'];
            $productoController->eliminarProducto($id);
            break;
    }
} else {
    $productoController->listarProductos();
}
?>
