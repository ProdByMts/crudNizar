<?php
// ============================================================================
//  LOGOUT: cierra la sesión. Solo por POST con token CSRF (un enlace en otra página
//  no puede cerrarte la sesión). Borra los datos, la cookie y la sesión del servidor.
// ============================================================================
define('DESDE_CONTROLADOR', true);
require_once __DIR__ . '/includes/auth.php';
iniciar_sesion();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $c = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $c['path'], $c['domain'] ?? '', $c['secure'], $c['httponly']);
    }
    session_destroy();
    iniciar_sesion();   // sesión nueva y limpia solo para poder dejar el mensaje
    flash('ok', 'Cerraste la sesión.');
}
header('Location: login.php');
exit;
