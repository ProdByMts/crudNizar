<?php
// Cabecera común de las pantallas del panel. Recibe $titulo (texto de la pestaña).
$titulo = $titulo ?? 'Panel';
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
    <a class="admin-marca" href="controlador.php?action=listar">
        <img src="assets/img/logo-nizar.webp" alt="" width="34" height="39">
        <span>Administración <strong>NIZAR</strong></span>
    </a>
    <nav aria-label="Panel">
        <a href="controlador.php?action=listar">Productos</a>
        <a href="controlador.php?action=agregar">Agregar producto</a>
        <a href="index.php" class="enlace-sitio">Ver sitio público &rarr;</a>
    </nav>
</header>
<main id="contenido" class="admin-contenido">
