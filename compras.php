<?php
// ============================================================================
//  COMPRAS A PROVEEDORES (controlador). Solo Administrador.
//      ?action=historial  lista de compras (neto, IVA y total salen de la vista v_compras)
//      ?action=nueva      formulario con carrito de productos
//      ?action=guardar    registra la compra (POST)
//      ?action=detalle    una compra con sus líneas
//
//  Al guardar (todo en UNA transacción):
//    PHP -> sp_crear_compra -> sp_agregar_linea_compra (x cada producto)
//    BD  -> trigger T2: suma el stock, deja el último costo neto en el producto y escribe el kardex.
// ============================================================================
define('DESDE_CONTROLADOR', true);
require_once __DIR__ . '/includes/auth.php';
iniciar_sesion();

class Compras_controller {
    private $model;
    private $yo;

    public function __construct() {
        $this->model = new Compra_model();
        $this->yo = usuario_actual();
    }

    private function render($vista, array $datos = []) {
        extract($datos);
        require __DIR__ . '/vistas/' . $vista;
    }

    private function redirigir($url) {
        header('Location: ' . $url);
        exit;
    }

    public function historial() {
        $this->render('compras_lista.php', ['compras' => $this->model->listar()]);
    }

    public function nueva(?array $form = null, array $errores = []) {
        $this->render('compra_nueva.php', [
            'productos'   => $this->model->productos(),
            'proveedores' => $this->model->proveedores(),
            'form'        => $form ?? ['id_proveedor' => 0, 'prov_rut' => '', 'prov_nombre' => '', 'fecha' => date('Y-m-d'),
                                       'tipo_documento' => 'Factura', 'numero_documento' => '', 'observacion' => '', 'lineas' => []],
            'errores'     => $errores,
        ]);
    }

    public function guardar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valido()) {
            flash('error', 'La sesión expiró. Vuelve a intentarlo.');
            $this->redirigir('compras.php?action=historial');
        }
        $form = [
            'id_proveedor'     => (int) ($_POST['id_proveedor'] ?? 0),
            'prov_rut'         => trim($_POST['prov_rut'] ?? ''),
            'prov_nombre'      => trim($_POST['prov_nombre'] ?? ''),
            'fecha'            => trim($_POST['fecha'] ?? ''),
            'tipo_documento'   => $_POST['tipo_documento'] ?? 'Factura',
            'numero_documento' => trim($_POST['numero_documento'] ?? ''),
            'observacion'      => trim($_POST['observacion'] ?? ''),
            'lineas'           => [],
        ];
        $errores = [];

        // Proveedor: uno existente o uno nuevo (RUT con dígito verificador válido)
        $proveedorNuevo = null;
        if ($form['prov_rut'] !== '' || $form['prov_nombre'] !== '') {
            if (!rut_valido($form['prov_rut'])) {
                $errores[] = 'El RUT del proveedor nuevo no es válido (revisa el dígito verificador).';
            } elseif ($form['prov_nombre'] === '' || mb_strlen($form['prov_nombre']) > 120) {
                $errores[] = 'Escribe el nombre del proveedor nuevo (máximo 120 caracteres).';
            } elseif ($this->model->existeRutProveedor(rut_formatear($form['prov_rut']))) {
                $errores[] = 'Ya existe un proveedor con ese RUT: elígelo de la lista.';
            } else {
                $proveedorNuevo = ['rut' => rut_formatear($form['prov_rut']), 'nombre' => $form['prov_nombre']];
            }
        } elseif ($form['id_proveedor'] < 1) {
            $errores[] = 'Elige un proveedor o registra uno nuevo.';
        }

        $fecha = DateTime::createFromFormat('Y-m-d', $form['fecha']);
        if (!$fecha || $fecha->format('Y-m-d') !== $form['fecha']) {
            $errores[] = 'La fecha de la compra no es válida.';
        }
        if (!in_array($form['tipo_documento'], ['Factura', 'Boleta', 'Guía de despacho'], true)) {
            $form['tipo_documento'] = 'Factura';
        }
        if ($form['numero_documento'] === '' || mb_strlen($form['numero_documento']) > 20) {
            $errores[] = 'Escribe el número del documento (máximo 20 caracteres).';
        }
        if (mb_strlen($form['observacion']) > 200) {
            $errores[] = 'La observación puede tener hasta 200 caracteres.';
        }

        // Líneas
        $crudas = is_array($_POST['lineas'] ?? null) ? $_POST['lineas'] : [];
        foreach ($crudas as $l) {
            if (!is_array($l)) {
                continue;
            }
            $id    = filter_var($l['id_producto'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $cant  = filter_var($l['cantidad'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
            $costo = filter_var($l['costo'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000000]]);
            if ($id === false || $cant === false || $costo === false) {
                $errores[] = 'Hay una línea con datos no válidos: cantidad y costo neto deben ser enteros desde 1.';
                continue;
            }
            $form['lineas'][] = ['id_producto' => $id, 'cantidad' => $cant, 'costo' => $costo];
        }
        if (!$form['lineas'] && !in_array('Hay una línea con datos no válidos: cantidad y costo neto deben ser enteros desde 1.', $errores, true)) {
            $errores[] = 'Agrega al menos un producto a la compra.';
        }

        if (!$errores) {
            try {
                $id = $this->model->registrar($form['id_proveedor'], $proveedorNuevo, (int) $this->yo['id_empleado'],
                    $form['fecha'], $form['tipo_documento'], $form['numero_documento'], $form['observacion'], $form['lineas']);
                flash('ok', 'Compra #' . $id . ' registrada. El stock, el costo de cada producto y el kardex ya se actualizaron.');
                $this->redirigir('compras.php?action=detalle&id=' . $id);
            } catch (PDOException $ex) {
                $errores[] = mensaje_de_error($ex);
            }
        }
        $this->nueva($form, array_values(array_unique($errores)));
    }

    public function detalle() {
        $id = (int) ($_GET['id'] ?? 0);
        $compra = $id > 0 ? $this->model->cabecera($id) : null;
        if (!$compra) {
            flash('error', 'Esa compra no existe.');
            $this->redirigir('compras.php?action=historial');
        }
        $this->render('compra_detalle.php', ['compra' => $compra, 'lineas' => $this->model->lineas($id)]);
    }
}

$action = $_GET['action'] ?? 'historial';
try {
    exigir_rol(['Administrador']);
    $c = new Compras_controller();
    switch ($action) {
        case 'nueva':   $c->nueva();   break;
        case 'guardar': $c->guardar(); break;
        case 'detalle': $c->detalle(); break;
        case 'historial':
        default:        $c->historial(); break;
    }
} catch (PDOException $ex) {
    http_response_code(500);
    require __DIR__ . '/includes/error_bd.php';
}
