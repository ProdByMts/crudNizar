<?php
// ============================================================================
//  LOGIN: pantalla de ingreso de empleados.
//  Seguridad: contraseña verificada con password_verify (el hash viene de la BD),
//  token CSRF, nuevo id de sesión al entrar (anti "session fixation"), mensaje de error
//  genérico (no dice si falló el usuario o la contraseña) y pausa tras 5 intentos fallidos.
// ============================================================================
define('DESDE_CONTROLADOR', true);
require_once __DIR__ . '/includes/auth.php';
iniciar_sesion();

try {
    if (usuario_actual()) {
        header('Location: panel.php');
        exit;
    }

    $error = null;
    $usuario = '';
    $bloqueado = ($_SESSION['login_bloqueo'] ?? 0) > time();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $usuario = trim($_POST['usuario'] ?? '');
        $clave   = (string) ($_POST['clave'] ?? '');
        if (!csrf_valido()) {
            $error = 'La página expiró. Inténtalo de nuevo.';
        } elseif ($bloqueado) {
            $error = 'Demasiados intentos. Espera un momento antes de volver a probar.';
        } else {
            $empleado = ($usuario !== '' && $clave !== '') ? verificar_credenciales($usuario, $clave) : null;
            if ($empleado) {
                session_regenerate_id(true);
                $_SESSION['id_empleado'] = (int) $empleado['id_empleado'];
                unset($_SESSION['login_fallos'], $_SESSION['login_bloqueo']);
                header('Location: panel.php');
                exit;
            }
            $_SESSION['login_fallos'] = ($_SESSION['login_fallos'] ?? 0) + 1;
            if ($_SESSION['login_fallos'] >= 5) {
                $_SESSION['login_bloqueo'] = time() + 30;
                $_SESSION['login_fallos'] = 0;
            }
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
} catch (PDOException $ex) {
    http_response_code(500);
    require __DIR__ . '/includes/error_bd.php';
    exit;
}
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingresar · Administración NIZAR</title>
    <link rel="icon" type="image/webp" href="assets/img/logo-leon.webp">
    <link rel="stylesheet" href="assets/css/base.css">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body class="admin login-fondo">
<main class="login-caja">
    <img src="assets/img/logo-nizar.webp" alt="" width="68" height="78">
    <h1>Ingresar</h1>
    <p class="sub">Administración · <?= e(NEGOCIO_NOMBRE) ?></p>

    <?php foreach (flash_leer() as $m) : ?>
        <div class="aviso aviso-<?= $m['tipo'] === 'ok' ? 'ok' : 'error' ?>" role="status"><?= e($m['texto']) ?></div>
    <?php endforeach; ?>
    <?php if ($error) : ?>
        <div class="aviso aviso-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" class="formulario" autocomplete="on">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label class="campo">Usuario
            <input type="text" name="usuario" value="<?= e($usuario) ?>" required autofocus autocomplete="username"
                   autocapitalize="none" spellcheck="false" maxlength="30">
        </label>
        <label class="campo">Contraseña
            <input type="password" name="clave" required autocomplete="current-password" maxlength="200">
        </label>
        <button type="submit" class="boton boton-oro boton-ancho">Entrar</button>
    </form>
    <p class="login-pie"><a href="index.php">&larr; Volver al sitio público</a></p>
</main>
</body>
</html>
