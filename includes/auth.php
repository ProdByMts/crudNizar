<?php
// ============================================================================
//  AUTENTICACIÓN Y PERMISOS
//    - iniciar_sesion()   abre la sesión con cookies seguras y cierra la sesión inactiva
//    - usuario_actual()   quién está conectado (se revisa en la BD en cada petición)
//    - exigir_login()     si no hay sesión, manda al login
//    - exigir_rol([...])  si el rol no alcanza, muestra "sin permiso" (403)
//    - hash_clave() / clave_valida()   contraseñas: Argon2id (o bcrypt) y política mínima
//
//  Roles = cargo del empleado:  'Administrador' (todo)  y  'Vendedor' (vender y consultar).
// ============================================================================
require_once __DIR__ . '/../modelo.php';

function iniciar_sesion() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');          // el servidor ignora ids de sesión inventados por un atacante
    session_name('NIZARSESION');
    session_set_cookie_params([
        'lifetime' => 0,                                // la cookie muere al cerrar el navegador
        'path'     => '/',
        'httponly' => true,                             // JavaScript no puede leer la cookie
        'samesite' => 'Lax',                            // no se envía desde otros sitios (protege de CSRF)
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();

    // Cierre por inactividad
    $ahora = time();
    if (isset($_SESSION['ultima_actividad']) && $ahora - $_SESSION['ultima_actividad'] > SESION_MINUTOS * 60) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('error', 'Tu sesión se cerró por inactividad. Ingresa de nuevo.');
    }
    $_SESSION['ultima_actividad'] = $ahora;
}

// Devuelve el empleado conectado o null. Se consulta la BD en cada petición: si el administrador
// desactiva o cambia de cargo a alguien, el cambio vale de inmediato (no al próximo login).
function usuario_actual() {
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $cache = null;
    if (!empty($_SESSION['id_empleado'])) {
        $cache = (new Auth_model())->porId((int) $_SESSION['id_empleado']);
        if (!$cache) {
            unset($_SESSION['id_empleado']);
        }
    }
    return $cache;
}

function es_admin() {
    $u = usuario_actual();
    return $u !== null && $u['cargo'] === 'Administrador';
}

function exigir_login() {
    if (!usuario_actual()) {
        header('Location: login.php');
        exit;
    }
}

// $roles: lista de cargos permitidos, p. ej. ['Administrador'] o ['Administrador', 'Vendedor']
function exigir_rol(array $roles) {
    exigir_login();
    if (!in_array(usuario_actual()['cargo'], $roles, true)) {
        http_response_code(403);
        $titulo = 'Sin permiso';
        require __DIR__ . '/sin_permiso.php';
        exit;
    }
}

// ---- Contraseñas ------------------------------------------------------------------
// Argon2id si el PHP del equipo lo trae (XAMPP reciente sí); si no, bcrypt. Ambos incluyen su sal
// y son lentos a propósito: así un robo de la base de datos no entrega las contraseñas.
function algoritmo_clave() {
    return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
}

function hash_clave($clave) {
    return password_hash($clave, algoritmo_clave());
}

// Política mínima: 8 a 72 caracteres, con al menos una letra y un número. (72 es el máximo útil de bcrypt.)
function clave_valida($clave) {
    return strlen($clave) >= 8 && strlen($clave) <= 72
        && preg_match('/[A-Za-z]/', $clave) && preg_match('/[0-9]/', $clave);
}

const CLAVE_POLITICA = 'La contraseña debe tener entre 8 y 72 caracteres, con al menos una letra y un número.';

// Hash falso para gastar el mismo tiempo cuando el usuario no existe (así no se puede adivinar
// qué usuarios existen midiendo cuánto demora la respuesta).
const HASH_FALSO = '$2y$10$CZwDG.KyNfPo/QsH0QdgpOnIj0krM.4ogOf8rOlv6qb3rqqACJMpi';

// Verifica usuario y contraseña. Devuelve el empleado o null. También actualiza el hash si quedó
// con un algoritmo más débil que el actual (password_needs_rehash).
function verificar_credenciales($usuario, $clave) {
    $modelo = new Auth_model();
    $empleado = $modelo->porUsuario($usuario);
    $hash = $empleado['password_hash'] ?? HASH_FALSO;
    $correcta = password_verify($clave, $hash);
    if (!$empleado || !$correcta || !(int) $empleado['activo']) {
        return null;
    }
    if (password_needs_rehash($hash, algoritmo_clave())) {
        $modelo->guardarHash((int) $empleado['id_empleado'], hash_clave($clave));
    }
    return $empleado;
}
