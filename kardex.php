<?php
// ============================================================================
//  KARDEX (solo Administrador): ficha de movimientos de un producto, con el saldo acumulado.
//  Los movimientos los escriben solos los triggers y procedimientos (compras, ventas, anulaciones).
//  Viene de la vista v_kardex, que calcula el saldo con una función de ventana (SUM() OVER).
// ============================================================================
define('DESDE_CONTROLADOR', true);
require_once __DIR__ . '/includes/auth.php';
iniciar_sesion();

try {
    exigir_rol(['Administrador']);
    $reportes = new Reporte_model();
    $productos = $reportes->productosParaKardex();
    $id = (int) ($_GET['id'] ?? 0);
    $movimientos = $id > 0 ? $reportes->kardex($id) : [];
    require __DIR__ . '/vistas/kardex.php';
} catch (PDOException $ex) {
    http_response_code(500);
    require __DIR__ . '/includes/error_bd.php';
}
