<?php
// ============================================================================
//  USUARIOS (controlador): empleados y sus accesos al sistema.
//      ?action=listar | nuevo | guardar | estado | clave | guardar_clave    solo Administrador
//      ?action=mi_clave | guardar_mi_clave                                  cualquier empleado con sesión
//
//  Las contraseñas NUNCA se guardan: se guarda hash_clave() (Argon2id o bcrypt con sal propia).
//  No hay "recuperar contraseña": si alguien la olvida, el administrador le asigna una nueva.
// ============================================================================
define('DESDE_CONTROLADOR', true);
require_once __DIR__ . '/includes/auth.php';
iniciar_sesion();

class Usuarios_controller {
    private $model;
    private $yo;
    const CARGOS = ['Administrador', 'Vendedor', 'Bodeguero', 'Repartidor'];
    const CON_ACCESO = ['Administrador', 'Vendedor'];

    public function __construct() {
        $this->model = new Usuario_model();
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

    private function exigirPost($volver = 'usuarios.php?action=listar') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valido()) {
            flash('error', 'La sesión expiró. Vuelve a intentarlo.');
            $this->redirigir($volver);
        }
    }

    // ---- Lista y alta de empleados -----------------------------------------------------
    public function listar() {
        $this->render('usuarios_lista.php', ['empleados' => $this->model->listar(), 'yoId' => (int) $this->yo['id_empleado']]);
    }

    public function nuevo(?array $form = null, array $errores = []) {
        $this->render('usuario_nuevo.php', [
            'form' => $form ?? ['rut' => '', 'nombre' => '', 'cargo' => 'Vendedor', 'correo' => '', 'telefono' => '', 'usuario' => ''],
            'errores' => $errores,
            'cargos' => self::CARGOS,
        ]);
    }

    public function guardar() {
        $this->exigirPost();
        $form = [];
        foreach (['rut', 'nombre', 'cargo', 'correo', 'telefono', 'usuario'] as $campo) {
            $form[$campo] = trim($_POST[$campo] ?? '');
        }
        $form['usuario'] = strtolower($form['usuario']);
        $clave = (string) ($_POST['clave'] ?? '');
        $clave2 = (string) ($_POST['clave2'] ?? '');
        $errores = [];

        if (!rut_valido($form['rut'])) {
            $errores[] = 'El RUT no es válido (revisa el dígito verificador).';
        } elseif ($this->model->existeRut(rut_formatear($form['rut']))) {
            $errores[] = 'Ya existe un empleado con ese RUT.';
        }
        if ($form['nombre'] === '' || mb_strlen($form['nombre']) > 100) {
            $errores[] = 'El nombre es obligatorio (máximo 100 caracteres).';
        }
        if (!in_array($form['cargo'], self::CARGOS, true)) {
            $errores[] = 'Elige un cargo válido.';
        }
        if ($form['correo'] !== '' && (!filter_var($form['correo'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['correo']) > 100)) {
            $errores[] = 'El correo no es válido.';
        }
        if ($form['telefono'] !== '' && !preg_match('/^[0-9 +()-]{6,20}$/', $form['telefono'])) {
            $errores[] = 'El teléfono solo puede tener números, espacios, +, ( ) y guion.';
        }

        $conAcceso = in_array($form['cargo'], self::CON_ACCESO, true);
        if ($conAcceso) {
            if (!preg_match('/^[a-z0-9._-]{3,30}$/', $form['usuario'])) {
                $errores[] = 'El usuario debe tener de 3 a 30 caracteres: letras minúsculas, números, punto, guion o guion bajo.';
            } elseif ($this->model->existeUsuario($form['usuario'])) {
                $errores[] = 'Ese nombre de usuario ya está en uso.';
            }
            if (!clave_valida($clave)) {
                $errores[] = CLAVE_POLITICA;
            } elseif ($clave !== $clave2) {
                $errores[] = 'Las dos contraseñas no coinciden.';
            }
        }

        if ($errores) {
            $this->nuevo($form, $errores);
            return;
        }
        try {
            $this->model->crear([
                'rut' => rut_formatear($form['rut']), 'nombre' => $form['nombre'], 'cargo' => $form['cargo'],
                'correo' => $form['correo'] ?: null, 'telefono' => $form['telefono'] ?: null,
                'usuario' => $conAcceso ? $form['usuario'] : null,
                'password_hash' => $conAcceso ? hash_clave($clave) : null,
            ]);
        } catch (PDOException $ex) {
            $this->nuevo($form, [mensaje_de_error($ex)]);
            return;
        }
        flash('ok', 'Empleado ' . $form['nombre'] . ' creado' . ($conAcceso ? ' con acceso al sistema.' : ' (sin acceso al sistema).'));
        $this->redirigir('usuarios.php?action=listar');
    }

    // ---- Activar / desactivar ----------------------------------------------------------------
    public function estado() {
        $this->exigirPost();
        $id = (int) ($_POST['id_empleado'] ?? 0);
        $emp = $this->model->porId($id);
        if (!$emp) {
            flash('error', 'Ese empleado no existe.');
        } elseif ($id === (int) $this->yo['id_empleado']) {
            flash('error', 'No puedes desactivar tu propia cuenta.');
        } elseif ($emp['cargo'] === 'Administrador' && (int) $emp['activo'] === 1 && $this->model->contarAdminsActivos() <= 1) {
            flash('error', 'Debe quedar al menos un administrador activo.');
        } else {
            $nuevo = !(int) $emp['activo'];
            $this->model->setActivo($id, $nuevo);
            flash('ok', $emp['nombre'] . ($nuevo ? ' fue activado.' : ' fue desactivado: ya no puede ingresar.'));
        }
        $this->redirigir('usuarios.php?action=listar');
    }

    // ---- Cambiar contraseña (la de otro: Administrador / la propia: mi_clave) -------------------------
    public function clave() {
        $id = (int) ($_GET['id'] ?? 0);
        $emp = $this->model->porId($id);
        if (!$emp || !$emp['usuario']) {
            flash('error', 'Ese empleado no existe o no tiene acceso al sistema.');
            $this->redirigir('usuarios.php?action=listar');
        }
        $this->render('usuario_clave.php', ['modo' => 'otro', 'emp' => $emp, 'errores' => []]);
    }

    public function guardarClave() {
        $this->exigirPost();
        $id = (int) ($_POST['id_empleado'] ?? 0);
        $emp = $this->model->porId($id);
        if (!$emp || !$emp['usuario']) {
            flash('error', 'Ese empleado no existe o no tiene acceso al sistema.');
            $this->redirigir('usuarios.php?action=listar');
        }
        $clave = (string) ($_POST['clave'] ?? '');
        $errores = [];
        if (!clave_valida($clave)) {
            $errores[] = CLAVE_POLITICA;
        } elseif ($clave !== (string) ($_POST['clave2'] ?? '')) {
            $errores[] = 'Las dos contraseñas no coinciden.';
        }
        if ($errores) {
            $this->render('usuario_clave.php', ['modo' => 'otro', 'emp' => $emp, 'errores' => $errores]);
            return;
        }
        (new Auth_model())->guardarHash($id, hash_clave($clave));
        flash('ok', 'Nueva contraseña guardada para ' . $emp['nombre'] . '.');
        $this->redirigir('usuarios.php?action=listar');
    }

    public function miClave() {
        $this->render('usuario_clave.php', ['modo' => 'propia', 'emp' => $this->yo, 'errores' => []]);
    }

    public function guardarMiClave() {
        $this->exigirPost('usuarios.php?action=mi_clave');
        $auth = new Auth_model();
        $id = (int) $this->yo['id_empleado'];
        $actual = (string) ($_POST['actual'] ?? '');
        $nueva = (string) ($_POST['clave'] ?? '');
        $errores = [];
        if (!password_verify($actual, (string) $auth->hashActual($id))) {
            $errores[] = 'La contraseña actual no es correcta.';
        } elseif (!clave_valida($nueva)) {
            $errores[] = CLAVE_POLITICA;
        } elseif ($nueva !== (string) ($_POST['clave2'] ?? '')) {
            $errores[] = 'Las dos contraseñas nuevas no coinciden.';
        } elseif ($nueva === $actual) {
            $errores[] = 'La contraseña nueva debe ser distinta de la actual.';
        }
        if ($errores) {
            $this->render('usuario_clave.php', ['modo' => 'propia', 'emp' => $this->yo, 'errores' => $errores]);
            return;
        }
        $auth->guardarHash($id, hash_clave($nueva));
        session_regenerate_id(true);
        flash('ok', 'Tu contraseña fue cambiada.');
        $this->redirigir('panel.php');
    }
}

$action = $_GET['action'] ?? 'listar';
try {
    if (in_array($action, ['mi_clave', 'guardar_mi_clave'], true)) {
        exigir_rol(['Administrador', 'Vendedor']);
    } else {
        exigir_rol(['Administrador']);
    }
    $c = new Usuarios_controller();
    switch ($action) {
        case 'nuevo':           $c->nuevo();          break;
        case 'guardar':         $c->guardar();        break;
        case 'estado':          $c->estado();         break;
        case 'clave':           $c->clave();          break;
        case 'guardar_clave':   $c->guardarClave();   break;
        case 'mi_clave':        $c->miClave();        break;
        case 'guardar_mi_clave': $c->guardarMiClave(); break;
        case 'listar':
        default:                $c->listar();         break;
    }
} catch (PDOException $ex) {
    http_response_code(500);
    require __DIR__ . '/includes/error_bd.php';
}
