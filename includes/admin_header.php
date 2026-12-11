<?php
// Cabecera común de las pantallas del panel.
//   $titulo : texto de la pestaña
//   $menu   : opción del menú que se marca como activa ('panel', 'productos', 'vender', 'ventas', 'compras', 'kardex', 'usuarios')
// El menú cambia según el rol: el Vendedor no ve compras, kardex ni usuarios.
$titulo = $titulo ?? 'Panel';
$menu   = $menu ?? '';
$yo     = function_exists('usuario_actual') ? usuario_actual() : null;
$admin  = $yo && $yo['cargo'] === 'Administrador';
$activo = function ($clave) use ($menu) { return $menu === $clave ? ' aria-current="page" class="activo"' : ''; };
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · Administración NIZAR</title>
    <link rel="icon" type="image/webp" href="assets/img/logo-leon.webp">
    <link rel="stylesheet" href="assets/css/base.css">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body class="admin">
<a class="saltar" href="#contenido">Saltar al contenido</a>
<header class="admin-barra">
    <a class="admin-marca" href="panel.php">
        <img src="assets/img/logo-nizar.webp" alt="" width="34" height="39">
        <span>Administración <strong>NIZAR</strong></span>
    </a>
    <?php if ($yo) : ?>
    <nav aria-label="Panel">
        <a href="panel.php"<?= $activo('panel') ?>>Panel</a>
        <a href="ventas.php?action=nueva"<?= $activo('vender') ?>>Vender</a>
        <a href="ventas.php?action=historial"<?= $activo('ventas') ?>>Ventas</a>
        <a href="controlador.php?action=listar"<?= $activo('productos') ?>>Productos</a>
        <?php if ($admin) : ?>
            <a href="compras.php?action=historial"<?= $activo('compras') ?>>Compras</a>
            <a href="kardex.php"<?= $activo('kardex') ?>>Kardex</a>
            <a href="usuarios.php?action=listar"<?= $activo('usuarios') ?>>Usuarios</a>
        <?php endif; ?>
        <a href="index.php" class="enlace-sitio">Ver sitio público &rarr;</a>
    </nav>
    <div class="sesion">
        <a class="sesion-nombre" href="usuarios.php?action=mi_clave" title="Cambiar mi contraseña">
            <?= e($yo['nombre']) ?> <span class="etiqueta etiqueta-rol"><?= e($yo['cargo']) ?></span>
        </a>
        <form action="logout.php" method="POST">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <button type="submit" class="boton-salir">Cerrar sesión</button>
        </form>
    </div>
    <?php endif; ?>
</header>
<main id="contenido" class="admin-contenido">
<?php foreach (flash_leer() as $m) : ?>
    <div class="aviso aviso-<?= $m['tipo'] === 'ok' ? 'ok' : 'error' ?>" role="<?= $m['tipo'] === 'ok' ? 'status' : 'alert' ?>">
        <?= e($m['texto']) ?>
    </div>
<?php endforeach; ?>
