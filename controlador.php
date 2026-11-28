<?php
require_once 'modelo.php';

// Permite que crear_producto.php se cargue solamente desde el controlador.
define('NIZAR_CARGA_FORMULARIO', true);

class Producto_controller {
    private $model;

    public function __construct() {
        $this->model = new Producto_model();
    }

    public function cargarProductos() {
        $productos = $this->model->getProductos();
        include 'producto_view.php';
    }

    public function mostrarFormulario() {
        $categorias = $this->model->getCategorias();
        $registro = null;
        include 'crear_producto.php';
    }

    public function agregarProducto() {
        $datos = $this->obtenerDatosFormulario();
        try {
            $this->model->insertProducto(...array_values($datos));
            header('Location: controlador.php?action=listar&mensaje=agregado');
            exit;
        } catch (PDOException $e) {
            $error = 'No se pudo agregar el producto. Verifica que el código no esté repetido. Detalle: ' . $e->getMessage();
            $categorias = $this->model->getCategorias();
            $registro = null;
            include 'crear_producto.php';
        }
    }

    public function mostrarEditarFormulario($id) {
        $registro = $this->model->getProducto($id);
        if (!$registro) {
            echo "Producto no encontrado. <a href='controlador.php?action=listar'>Volver al listado</a>";
            return;
        }
        $categorias = $this->model->getCategorias();
        include 'crear_producto.php';
    }

    public function editarProducto() {
        $id = (int)($_POST['id_producto'] ?? 0);
        $datos = $this->obtenerDatosFormulario();
        try {
            $this->model->updateProducto($id, ...array_values($datos));
            header('Location: controlador.php?action=listar&mensaje=actualizado');
            exit;
        } catch (PDOException $e) {
            echo "No se pudo actualizar el producto: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            echo "<br><a href='controlador.php?action=editar&id=" . $id . "'>Volver</a>";
        }
    }

    private function obtenerDatosFormulario() {
        return [
            'codigo' => trim($_POST['codigo'] ?? ''),
            'nombre' => trim($_POST['nombre'] ?? ''),
            'descripcion' => trim($_POST['descripcion'] ?? ''),
            'precioCosto' => (int)($_POST['precio_costo'] ?? 0),
            'precioVenta' => (int)($_POST['precio_venta'] ?? 0),
            'stock' => (int)($_POST['stock'] ?? 0),
            'idCategoria' => (int)($_POST['id_categoria'] ?? 0)
        ];
    }

    public function eliminarProducto($id) {
        try {
            $this->model->deleteProducto($id);
            header('Location: controlador.php?action=listar&mensaje=eliminado');
            exit;
        } catch (PDOException $e) {
            echo "No se pudo eliminar el producto: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            echo "<br><a href='controlador.php?action=listar'>Volver al listado</a>";
        }
    }
}

$controller = new Producto_controller();
$action = $_GET['action'] ?? 'listar';

switch ($action) {
    case 'listar':
        $controller->cargarProductos();
        break;
    case 'agregar':
        $controller->mostrarFormulario();
        break;
    case 'insertar':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->agregarProducto();
        } else {
            header('Location: controlador.php?action=agregar');
        }
        break;
    case 'editar':
        $controller->mostrarEditarFormulario((int)($_GET['id'] ?? 0));
        break;
    case 'actualizar':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->editarProducto();
        } else {
            header('Location: controlador.php?action=listar');
        }
        break;
    case 'eliminar':
        $controller->eliminarProducto((int)($_GET['id'] ?? 0));
        break;
    default:
        http_response_code(404);
        echo "Acción no válida.";
}
?>
