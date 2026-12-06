<?php
// Pantalla amable cuando no se puede usar la base de datos (muy común en XAMPP al empezar).
require_once __DIR__ . '/../config.php';
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>No se pudo conectar · <?= e(NEGOCIO_NOMBRE) ?></title>
    <link rel="stylesheet" href="assets/css/base.css">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body class="admin">
<main class="aviso-bd">
    <h1>No se pudo conectar a la base de datos</h1>
    <p>Revisa estas tres cosas, en este orden:</p>
    <ol>
        <li>En el panel de XAMPP, <strong>MySQL</strong> debe estar en verde (botón <em>Start</em>).</li>
        <li>En phpMyAdmin, importa <code>sql/distribuidora_nizar.sql</code> (pestaña <em>Importar</em>). Crea la base <code><?= e(DB_NAME) ?></code>.</li>
        <li>En <code>config.php</code>, el usuario y la contraseña deben ser los de tu XAMPP (por defecto <code>root</code> sin contraseña).</li>
    </ol>
</main>
</body>
</html>
