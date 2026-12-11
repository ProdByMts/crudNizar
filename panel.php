<?php
// ============================================================================
//  PANEL (inicio después de entrar). Muestra cosas distintas según el rol:
//    Administrador: ventas, utilidad real por medio de pago, más vendidos, stock bajo.
//    Vendedor:      sus ventas de hoy y accesos rápidos.
//  El resumen por medio de pago lo calcula el procedimiento almacenado sp_resumen_ventas.
// ============================================================================
define('DESDE_CONTROLADOR', true);
require_once __DIR__ . '/includes/auth.php';
iniciar_sesion();

try {
    exigir_rol(['Administrador', 'Vendedor']);
    $yo = usuario_actual();
    $reportes = new Reporte_model();

    if ($yo['cargo'] === 'Administrador') {
        $valida = function ($v, $porDefecto) {
            $d = DateTime::createFromFormat('Y-m-d', (string) $v);
            return ($d && $d->format('Y-m-d') === $v) ? $v : $porDefecto;
        };
        $desde = $valida($_GET['desde'] ?? '', date('Y-m-d', strtotime('-30 days')));
        $hasta = $valida($_GET['hasta'] ?? '', date('Y-m-d'));
        $porMedio = $reportes->resumenVentas($desde, $hasta);
        $suma = function ($campo) use ($porMedio) { return array_sum(array_map('intval', array_column($porMedio, $campo))); };
        $ventas = $suma('ventas');
        $kpi = [
            'ventas'        => $ventas,
            'total'         => $suma('total_bruto'),
            'ticket'        => $ventas > 0 ? (int) round($suma('total_bruto') / $ventas) : 0,
            'utilidad'      => $suma('utilidad_neta'),
            'utilidad_real' => $suma('utilidad_real'),
        ];
        $datos = [
            'desde' => $desde, 'hasta' => $hasta, 'porMedio' => $porMedio, 'kpi' => $kpi,
            'masVendidos' => $reportes->masVendidos($desde, $hasta, 5),
            'stockBajo' => $reportes->stockBajo(STOCK_BAJO, 8),
            'cuantosBajos' => $reportes->contarStockBajo(STOCK_BAJO),
            'ultimas' => $reportes->ultimasVentas(6),
        ];
        require __DIR__ . '/vistas/panel_admin.php';
    } else {
        $datos = [
            'hoy' => $reportes->ventasDeHoy((int) $yo['id_empleado']),
            'ultimas' => $reportes->ultimasVentas(6, (int) $yo['id_empleado']),
        ];
        require __DIR__ . '/vistas/panel_vendedor.php';
    }
} catch (PDOException $ex) {
    http_response_code(500);
    require __DIR__ . '/includes/error_bd.php';
}
