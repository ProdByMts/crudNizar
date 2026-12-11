<?php
// ============================================================================
//  VENTAS (controlador): el proceso principal del negocio, de punta a punta.
//      ?action=nueva      punto de venta (carrito)            Administrador y Vendedor
//      ?action=guardar    confirmar la venta (POST)           Administrador y Vendedor
//      ?action=historial  lista de ventas con filtros         Administrador (todas) / Vendedor (solo las suyas)
//      ?action=detalle    comprobante de una venta            idem
//      ?action=anular     anular una venta (POST)             solo Administrador
//
//  Lo que pasa al confirmar una venta (todo dentro de UNA transacción):
//    PHP  -> sp_crear_venta      (valida cliente, medio de pago y documento)
//         -> sp_agregar_linea_venta (x cada producto; el PRECIO sale de la base, no del navegador)
//    BD   -> trigger T3 valida stock y descuento; trigger T1 descuenta el stock de la sala de venta,
//            escribe el kardex y suma el total de la venta.
// ============================================================================
define('DESDE_CONTROLADOR', true);
require_once __DIR__ . '/includes/auth.php';
iniciar_sesion();

class Ventas_controller {
    private $model;
    private $yo;

    public function __construct() {
        $this->model = new Venta_model();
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

    private function exigirPost() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valido()) {
            flash('error', 'La sesión expiró. Vuelve a intentarlo.');
            $this->redirigir('ventas.php?action=historial');
        }
    }

    // ---- Punto de venta ------------------------------------------------------------
    public function nueva(?array $form = null, array $errores = []) {
        $this->render('venta_nueva.php', [
            'productos' => $this->model->productosVendibles(),
            'clientes'  => $this->model->clientes(),
            'medios'    => $this->model->mediosPago(),
            'form'      => $form ?? ['id_cliente' => 0, 'id_medio_pago' => 1, 'tipo_documento' => 'Boleta', 'lineas' => []],
            'errores'   => $errores,
        ]);
    }

    public function guardar() {
        $this->exigirPost();
        [$lineas, $errores] = $this->leerLineas();
        $tipos = ['Boleta', 'Factura', 'Sin documento'];
        $form = [
            'id_cliente'     => (int) ($_POST['id_cliente'] ?? 0),
            'id_medio_pago'  => (int) ($_POST['id_medio_pago'] ?? 0),
            'tipo_documento' => in_array($_POST['tipo_documento'] ?? '', $tipos, true) ? $_POST['tipo_documento'] : 'Boleta',
            'lineas'         => $lineas,
        ];
        if ($form['id_cliente'] < 1 || $form['id_medio_pago'] < 1) {
            $errores[] = 'Elige el cliente y el medio de pago.';
        }
        if (!$errores) {
            try {
                // El vendedor es SIEMPRE el usuario con sesión: nunca se lee del formulario.
                $id = $this->model->registrar($form['id_cliente'], (int) $this->yo['id_empleado'],
                                              $form['id_medio_pago'], $form['tipo_documento'], $lineas);
                $venta = $this->model->cabecera($id);
                flash('ok', 'Venta #' . $id . ' registrada por ' . clp($venta['total']) . '. El stock y el kardex ya se actualizaron.');
                $this->redirigir('ventas.php?action=detalle&id=' . $id);
            } catch (PDOException $ex) {
                $errores[] = mensaje_de_error($ex);   // p. ej. "Stock insuficiente en sala de venta: quedan 3 unidad(es)."
            }
        }
        $this->nueva($form, $errores);   // vuelve al carrito con lo que ya había armado
    }

    // Valida el carrito que llegó del navegador (nunca se confía en él: la base vuelve a validar)
    private function leerLineas() {
        $lineas = [];
        $errores = [];
        $crudas = $_POST['lineas'] ?? [];
        if (!is_array($crudas)) {
            $crudas = [];
        }
        foreach ($crudas as $l) {
            if (!is_array($l)) {
                continue;
            }
            $id   = filter_var($l['id_producto'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $cant = filter_var($l['cantidad'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9999]]);
            $desc = filter_var(($l['descuento'] ?? '') === '' ? 0 : $l['descuento'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000000]]);
            if ($id === false || $cant === false || $desc === false) {
                $errores[] = 'Hay una línea con datos no válidos: la cantidad debe ser un entero desde 1 y el descuento 0 o más.';
                continue;
            }
            $lineas[] = ['id_producto' => $id, 'cantidad' => $cant, 'descuento' => $desc];
        }
        if (!$lineas && !$errores) {
            $errores[] = 'Agrega al menos un producto al carrito.';
        }
        if (count($lineas) > 80) {
            $errores[] = 'Una venta puede tener hasta 80 líneas.';
        }
        return [$lineas, array_values(array_unique($errores))];
    }

    // ---- Historial y detalle --------------------------------------------------------
    public function historial() {
        $hoy = date('Y-m-d');
        $desde  = $this->fecha($_GET['desde'] ?? '', date('Y-m-d', strtotime('-30 days')));
        $hasta  = $this->fecha($_GET['hasta'] ?? '', $hoy);
        $estado = in_array($_GET['estado'] ?? '', ['Emitida', 'Anulada'], true) ? $_GET['estado'] : '';
        $soloMias = $this->yo['cargo'] === 'Administrador' ? null : (int) $this->yo['id_empleado'];
        $ventas = $this->model->listar($desde, $hasta, $estado, $soloMias);
        $emitidas = array_filter($ventas, function ($v) { return $v['estado'] === 'Emitida'; });
        $this->render('ventas_lista.php', [
            'ventas'   => $ventas,
            'desde'    => $desde,
            'hasta'    => $hasta,
            'estado'   => $estado,
            'cantidad' => count($emitidas),
            'monto'    => array_sum(array_column($emitidas, 'total')),
            'soloMias' => $soloMias !== null,
        ]);
    }

    private function fecha($valor, $porDefecto) {
        $d = DateTime::createFromFormat('Y-m-d', (string) $valor);
        return ($d && $d->format('Y-m-d') === $valor) ? $valor : $porDefecto;
    }

    // Devuelve la venta o redirige. Un vendedor no puede abrir ventas de otro.
    private function ventaVisible($id) {
        $venta = $id > 0 ? $this->model->cabecera($id) : null;
        if (!$venta || ($this->yo['cargo'] !== 'Administrador' && (int) $venta['id_empleado'] !== (int) $this->yo['id_empleado'])) {
            flash('error', 'Esa venta no existe o no tienes permiso para verla.');
            $this->redirigir('ventas.php?action=historial');
        }
        return $venta;
    }

    public function detalle() {
        $id = (int) ($_GET['id'] ?? 0);
        $venta = $this->ventaVisible($id);
        $this->render('venta_detalle.php', [
            'venta'  => $venta,
            'lineas' => $this->model->lineas($id),
            'admin'  => $this->yo['cargo'] === 'Administrador',
        ]);
    }

    // ---- Anular (solo Administrador) ---------------------------------------------------
    public function anular() {
        $this->exigirPost();
        $id = (int) ($_POST['id_venta'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');
        try {
            $this->model->anular($id, (int) $this->yo['id_empleado'], $motivo);
            flash('ok', 'Venta #' . $id . ' anulada. Las unidades volvieron al stock de la sala de venta.');
        } catch (PDOException $ex) {
            flash('error', mensaje_de_error($ex));
        }
        $this->redirigir('ventas.php?action=detalle&id=' . $id);
    }
}

$action = $_GET['action'] ?? 'historial';
try {
    exigir_rol($action === 'anular' ? ['Administrador'] : ['Administrador', 'Vendedor']);
    $c = new Ventas_controller();
    switch ($action) {
        case 'nueva':    $c->nueva();     break;
        case 'guardar':  $c->guardar();   break;
        case 'detalle':  $c->detalle();   break;
        case 'anular':   $c->anular();    break;
        case 'historial':
        default:         $c->historial(); break;
    }
} catch (PDOException $ex) {
    http_response_code(500);
    require __DIR__ . '/includes/error_bd.php';
}
