<?php
// ============================================================================
//  CONTROLADOR: recibe lo que pide el usuario (?action=...), usa el modelo y muestra la vista.
//  Sigue el diagrama de proceso (procesoDiagram.png):
//     listar -> crear / editar / eliminar -> ¿datos válidos? -> ¿código único y FK existentes?
//            -> INSERT/UPDATE/DELETE -> mensaje de éxito o de error
// ============================================================================
define('DESDE_CONTROLADOR', true);   // las vistas revisan esto para no abrirse sueltas
require_once __DIR__ . '/includes/auth.php';   // login, roles y sesión (la sesión también guarda el token anti-CSRF)
iniciar_sesion();

class Producto_controller {
    private $model;

    // Mensajes que se muestran después de una acción (llegan por la URL como ?ok=... o ?error=...)
    private const MENSAJES = [
        'agregado'      => 'Producto agregado correctamente.',
        'actualizado'   => 'Producto actualizado correctamente.',
        'eliminado'     => 'Producto eliminado correctamente.',
        'oculto'        => 'El producto quedó oculto: ya no aparece en el catálogo público.',
        'en_uso'        => 'No se puede eliminar: el producto tiene ventas, compras o movimientos registrados. Puedes ocultarlo del catálogo.',
        'no_encontrado' => 'Ese producto no existe.',
        'csrf'          => 'La sesión expiró. Vuelve a intentarlo.',
        'error_bd'      => 'La base de datos rechazó la operación. Revisa los datos e inténtalo de nuevo.',
    ];

    public function __construct() {
        $this->model = new Producto_model();
    }

    // Muestra una vista pasándole variables (así las vistas no necesitan hablar con la base de datos)
    private function render($vista, array $datos = []) {
        extract($datos);
        require __DIR__ . '/' . $vista;
    }

    private function redirigir($tipo, $codigo) {
        header('Location: controlador.php?action=listar&' . $tipo . '=' . $codigo);
        exit;
    }

    // ---- Pantallas ---------------------------------------------------------

    // Lista de productos
    public function listarProductos() {
        $mensaje = null;
        foreach (['ok', 'error'] as $tipo) {
            if (isset($_GET[$tipo]) && isset(self::MENSAJES[$_GET[$tipo]])) {
                $mensaje = ['tipo' => $tipo, 'texto' => self::MENSAJES[$_GET[$tipo]]];
            }
        }
        $this->render('producto_view.php', [
            'productos' => $this->model->getProductos(),
            'mensaje'   => $mensaje,
        ]);
    }

    // Formulario vacío para crear
    public function mostrarFormulario() {
        $this->render('crear_producto.php', [
            'categorias' => $this->model->getCategorias(),
            'form'       => $this->formularioVacio(),
            'errores'    => [],
        ]);
    }

    // Formulario lleno para editar. Si no viene id, muestra solo el selector de producto.
    public function mostrarEditarFormulario() {
        $id = (int) ($_GET['id'] ?? 0);
        $lista = $id > 0 ? $this->model->getProducto($id) : [];
        $this->render('editar_producto.php', [
            'productos'  => $this->model->getProductos(),
            'categorias' => $this->model->getCategorias(),
            'id'         => $id,
            'form'       => $lista ? $lista[0] : null,
            'errores'    => [],
        ]);
    }

    // Pantalla "¿Confirma eliminación?" del diagrama
    public function confirmarEliminar() {
        $id = (int) ($_GET['id'] ?? 0);
        $lista = $this->model->getProducto($id);
        if (!$lista) {
            $this->redirigir('error', 'no_encontrado');
        }
        $this->render('confirmar_eliminar.php', [
            'producto' => $lista[0],
            'usos'     => $this->model->contarUsos($id),
        ]);
    }

    // ---- Acciones que cambian la base de datos (solo por POST) ---------------

    // CREATE
    public function agregarProducto() {
        $this->exigirPost();
        $form = $this->leerFormulario();
        $errores = $this->validar($form, 0);
        [$imagen, $errorImagen] = $this->guardarImagen($form['codigo']);
        if ($errorImagen) {
            $errores[] = $errorImagen;
        }

        if ($errores) {   // ¿Datos válidos? NO -> volver al formulario con los errores
            $this->render('crear_producto.php', [
                'categorias' => $this->model->getCategorias(),
                'form'       => $form,
                'errores'    => $errores,
            ]);
            return;
        }
        try {
            $this->model->insertProducto($this->paraGuardar($form, $imagen));
        } catch (PDOException $ex) {
            $this->redirigir('error', 'error_bd');
        }
        $this->redirigir('ok', 'agregado');
    }

    // UPDATE
    public function editarProducto() {
        $this->exigirPost();
        $id = (int) ($_POST['id_producto'] ?? 0);
        if (!$this->model->getProducto($id)) {
            $this->redirigir('error', 'no_encontrado');
        }
        $form = $this->leerFormulario();
        $form['id_producto'] = $id;
        $errores = $this->validar($form, $id);
        [$imagen, $errorImagen] = $this->guardarImagen($form['codigo']);
        if ($errorImagen) {
            $errores[] = $errorImagen;
        }

        if ($errores) {
            $actual = $this->model->getProducto($id)[0];
            $form['imagen'] = $actual['imagen'];
            $this->render('editar_producto.php', [
                'productos'  => $this->model->getProductos(),
                'categorias' => $this->model->getCategorias(),
                'id'         => $id,
                'form'       => $form,
                'errores'    => $errores,
            ]);
            return;
        }
        try {
            $this->model->updateProducto($id, $this->paraGuardar($form, $imagen));
        } catch (PDOException $ex) {
            $this->redirigir('error', 'error_bd');
        }
        $this->redirigir('ok', 'actualizado');
    }

    // DELETE (después de que el usuario confirmó)
    public function eliminarProducto() {
        $this->exigirPost();
        $id = (int) ($_POST['id_producto'] ?? 0);
        if (!$this->model->getProducto($id)) {
            $this->redirigir('error', 'no_encontrado');
        }
        if ($this->model->contarUsos($id) > 0) {
            $this->redirigir('error', 'en_uso');
        }
        try {
            $this->model->deleteProducto($id);
        } catch (PDOException $ex) {
            $this->redirigir('error', 'error_bd');
        }
        $this->redirigir('ok', 'eliminado');
    }

    // Ocultar del catálogo público (alternativa a eliminar cuando el producto ya tiene historial)
    public function ocultarProducto() {
        $this->exigirPost();
        $id = (int) ($_POST['id_producto'] ?? 0);
        if (!$this->model->getProducto($id)) {
            $this->redirigir('error', 'no_encontrado');
        }
        $this->model->setActivo($id, false);
        $this->redirigir('ok', 'oculto');
    }

    // ---- Apoyo ---------------------------------------------------------------

    // Las acciones que modifican datos solo se aceptan por POST y con token válido
    private function exigirPost() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir('error', 'csrf');
        }
        if (!csrf_valido()) {
            $this->redirigir('error', 'csrf');
        }
    }

    private function formularioVacio() {
        return ['codigo' => '', 'codigo_barra' => '', 'nombre' => '', 'marca' => '', 'descripcion' => '',
                'precio_costo' => '0', 'precio_venta' => '', 'stock' => '0', 'id_categoria' => '',
                'vencimiento' => '', 'imagen' => null, 'activo' => 1];
    }

    // Lee el formulario (tal como lo escribió el usuario, sin convertir todavía)
    private function leerFormulario() {
        $f = [];
        foreach (['codigo', 'codigo_barra', 'nombre', 'marca', 'descripcion',
                  'precio_costo', 'precio_venta', 'stock', 'id_categoria', 'vencimiento'] as $campo) {
            $f[$campo] = trim($_POST[$campo] ?? '');
        }
        $f['activo'] = isset($_POST['activo']) ? 1 : 0;
        $f['imagen'] = null;
        return $f;
    }

    // ¿Datos válidos?  Devuelve la lista de errores (vacía = todo bien)
    private function validar(array $f, $idActual) {
        $errores = [];

        if ($f['codigo'] === '') {
            $errores[] = 'El código es obligatorio.';
        } elseif (!preg_match('/^[A-Za-z0-9._-]{1,20}$/', $f['codigo'])) {
            $errores[] = 'El código solo puede tener letras, números, punto, guion y guion bajo (máximo 20).';
        } elseif ($this->model->existeCodigo($f['codigo'], $idActual)) {
            $errores[] = 'Ya existe otro producto con el código ' . $f['codigo'] . '.';
        }

        if ($f['codigo_barra'] !== '') {
            if (!preg_match('/^[0-9]{6,14}$/', $f['codigo_barra'])) {
                $errores[] = 'El código de barras debe tener entre 6 y 14 dígitos.';
            } elseif ($this->model->existeCodigoBarra($f['codigo_barra'], $idActual)) {
                $errores[] = 'Ya existe otro producto con ese código de barras.';
            }
        }

        if ($f['nombre'] === '' || mb_strlen($f['nombre']) > 120) {
            $errores[] = 'El nombre es obligatorio (máximo 120 caracteres).';
        }
        if (mb_strlen($f['marca']) > 40) {
            $errores[] = 'La marca puede tener hasta 40 caracteres.';
        }
        if (mb_strlen($f['descripcion']) > 200) {
            $errores[] = 'La descripción puede tener hasta 200 caracteres.';
        }

        foreach (['precio_costo' => 'El precio de costo', 'precio_venta' => 'El precio de venta', 'stock' => 'El stock'] as $campo => $nombre) {
            if (filter_var($f[$campo], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000000]]) === false) {
                $errores[] = $nombre . ' debe ser un número entero, 0 o mayor.';
            }
        }

        // ¿FK existente? La categoría debe existir
        if (filter_var($f['id_categoria'], FILTER_VALIDATE_INT) === false || !$this->model->existeCategoria((int) $f['id_categoria'])) {
            $errores[] = 'Elige una categoría válida.';
        }

        if ($f['vencimiento'] !== '') {
            $fecha = DateTime::createFromFormat('Y-m-d', $f['vencimiento']);
            if (!$fecha || $fecha->format('Y-m-d') !== $f['vencimiento']) {
                $errores[] = 'La fecha de vencimiento no es válida.';
            }
        }
        return $errores;
    }

    // Convierte el formulario ya validado en lo que espera el modelo.
    // Los campos opcionales vacíos pasan a NULL (así MySQL no rechaza una fecha vacía '').
    private function paraGuardar(array $f, $imagen) {
        $o = function ($v) { return $v === '' ? null : $v; };
        return [
            'codigo'       => $f['codigo'],
            'codigo_barra' => $o($f['codigo_barra']),
            'nombre'       => $f['nombre'],
            'marca'        => $o($f['marca']),
            'descripcion'  => $o($f['descripcion']),
            'precio_costo' => (int) $f['precio_costo'],
            'precio_venta' => (int) $f['precio_venta'],
            'stock'        => (int) $f['stock'],
            'id_categoria' => (int) $f['id_categoria'],
            'vencimiento'  => $o($f['vencimiento']),
            'imagen'       => $imagen,
            'activo'       => $f['activo'],
        ];
    }

    // Sube la foto del producto (opcional). Devuelve [ruta o null, mensaje de error o null].
    // Nunca borra fotos antiguas: varias variantes de un producto pueden compartir la misma imagen.
    private function guardarImagen($codigo) {
        $archivo = $_FILES['imagen_archivo'] ?? null;
        if (!$archivo || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        // PHP corta el archivo antes si supera upload_max_filesize (en XAMPP suele ser 40 MB, pero puede ser 2 MB)
        if ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE) {
            return [null, 'La imagen pesa más de 2 MB.'];
        }
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            return [null, 'No se pudo subir la imagen (error ' . $archivo['error'] . ').'];
        }
        if ($archivo['size'] > 2 * 1024 * 1024) {
            return [null, 'La imagen pesa más de 2 MB.'];
        }
        $tipos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
        if (!isset($tipos[$mime]) || @getimagesize($archivo['tmp_name']) === false) {
            return [null, 'La imagen debe ser JPG, PNG o WebP.'];
        }
        $nombre = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $codigo)) . '-' . bin2hex(random_bytes(4)) . '.' . $tipos[$mime];
        $carpeta = __DIR__ . '/assets/img/productos/';
        if (!is_dir($carpeta) || !move_uploaded_file($archivo['tmp_name'], $carpeta . $nombre)) {
            return [null, 'No se pudo guardar la imagen en el servidor.'];
        }
        return ['assets/img/productos/' . $nombre, null];
    }
}

// ---- Rutas: según ?action=... se llama al método correspondiente -------------
$action = $_GET['action'] ?? 'listar';

try {
    // PERMISOS: cualquier empleado con sesión puede VER la lista de productos (el Vendedor la consulta para vender);
    // crear, editar, ocultar y eliminar son solo del Administrador.
    if (!in_array($action, ['agregar', 'insertar', 'editar', 'actualizar', 'confirmar_eliminar', 'eliminar', 'ocultar'], true)) {
        $action = 'listar';
        exigir_login();
    } else {
        exigir_rol(['Administrador']);
    }
    $productoController = new Producto_controller();   // aquí se abre la conexión: si MySQL está apagado, cae en el catch
    switch ($action) {
        case 'agregar':            $productoController->mostrarFormulario();       break;
        case 'insertar':           $productoController->agregarProducto();         break;
        case 'editar':             $productoController->mostrarEditarFormulario(); break;
        case 'actualizar':         $productoController->editarProducto();          break;
        case 'confirmar_eliminar': $productoController->confirmarEliminar();       break;
        case 'eliminar':           $productoController->eliminarProducto();        break;
        case 'ocultar':            $productoController->ocultarProducto();         break;
        case 'listar':
        default:                   $productoController->listarProductos();         break;
    }
} catch (PDOException $ex) {
    http_response_code(500);
    require __DIR__ . '/includes/error_bd.php';
}
