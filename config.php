<?php
// ============================================================================
//  CONFIGURACIÓN GENERAL  -  lo único que normalmente tendrás que tocar
// ============================================================================

// --- Base de datos (en XAMPP: usuario root y contraseña vacía) ---------------
const DB_HOST = 'localhost';
const DB_NAME = 'distribuidora_nizar';
const DB_USER = 'root';
const DB_PASS = '';

// --- Datos del negocio (salen de la portada del catálogo en PDF) -------------
const NEGOCIO_NOMBRE    = 'Distribuidora NIZAR';
const NEGOCIO_DIRECCION = 'Jorge Montt 547, La Serena';
const NEGOCIO_WHATSAPP  = '56983878650';          // formato internacional, sin + ni espacios
const NEGOCIO_TELEFONO  = '+56 9 8387 8650';
const NEGOCIO_INSTAGRAM = 'Distribuidoranizar.cl';

// --- Disponibilidad pública ---------------------------------------------------
// En la entrevista (D5-f) se pidió mostrar el catálogo a los clientes "con stock".
// Pero hoy NIZAR no lleva registro de stock (R3, R5 y R6), y todos los productos parten en 0.
// Si se mostrara "Agotado" con stock 0, la página diría que no hay nada.
// Por eso queda en false. Cuando el stock esté cargado y confiable, cámbialo a true.
const MOSTRAR_DISPONIBILIDAD = false;

// IVA de Chile (para calcular el margen neto: precio con IVA / 1,19)
const IVA = 0.19;

// --- Reglas del sistema ---------------------------------------------------------
const STOCK_BAJO     = 10;                 // el panel avisa los productos con esta cantidad o menos
const SESION_MINUTOS = 120;                // sin actividad durante este tiempo, se cierra la sesión
const RUT_MOSTRADOR  = '66.666.666-6';     // "cliente mostrador": RUT genérico del SII para boletas sin datos

// ============================================================================
//  FUNCIONES AUXILIARES (las usan las páginas)
// ============================================================================

// Escapa texto antes de mostrarlo en HTML (evita que un nombre con <script> rompa la página)
function e($texto) {
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// 5100 -> "$5.100"  (formato de pesos chilenos)
function clp($numero) {
    return '$' . number_format((int) $numero, 0, ',', '.');
}

// Margen neto en %:  (venta neta - costo neto) / venta neta.  Devuelve null si falta algún dato.
function margen_pct($precioVentaConIva, $costoNeto) {
    $neto = $precioVentaConIva / (1 + IVA);
    if ($precioVentaConIva <= 0 || $costoNeto <= 0 || $neto <= 0) {
        return null;
    }
    return round(($neto - $costoNeto) * 100 / $neto, 1);
}

// Enlace de WhatsApp con el mensaje ya escrito
function whatsapp_url($mensaje = '') {
    $url = 'https://wa.me/' . NEGOCIO_WHATSAPP;
    return $mensaje !== '' ? $url . '?text=' . rawurlencode($mensaje) : $url;
}

// Texto de una promoción:  "2 X $2.000"  o  "Desde 3: $1.800 c/u"
function texto_promo($promo) {
    if ($promo['modo'] === 'Pack') {
        return $promo['cantidad'] . ' X ' . clp($promo['precio_promo']);
    }
    return 'Desde ' . $promo['cantidad'] . ': ' . clp($promo['precio_promo']) . ' c/u';
}

// Token anti-CSRF para los formularios del panel (se guarda en la sesión)
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_valido() {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

// ---- Fechas y RUT ------------------------------------------------------------------
function fecha_corta($valor) { return $valor ? date('d-m-Y', strtotime($valor)) : ''; }
function fecha_hora($valor)  { return $valor ? date('d-m-Y H:i', strtotime($valor)) : ''; }

// Deja solo dígitos y K:  "12.345.678-5" -> "123456785"
function rut_limpiar($rut) {
    return strtoupper(preg_replace('/[^0-9kK]/', '', (string) $rut));
}

// Valida el dígito verificador con el algoritmo módulo 11 (el del Registro Civil / SII).
function rut_valido($rut) {
    $r = rut_limpiar($rut);
    if (!preg_match('/^[0-9]{7,8}[0-9K]$/', $r)) {
        return false;
    }
    $cuerpo = substr($r, 0, -1);
    $suma = 0;
    $multiplicador = 2;
    for ($i = strlen($cuerpo) - 1; $i >= 0; $i--) {
        $suma += (int) $cuerpo[$i] * $multiplicador;
        $multiplicador = $multiplicador === 7 ? 2 : $multiplicador + 1;
    }
    $resto = 11 - ($suma % 11);
    $esperado = $resto === 11 ? '0' : ($resto === 10 ? 'K' : (string) $resto);
    return substr($r, -1) === $esperado;
}

// "123456785" -> "12.345.678-5"
function rut_formatear($rut) {
    $r = rut_limpiar($rut);
    return number_format((int) substr($r, 0, -1), 0, '', '.') . '-' . substr($r, -1);
}

// ---- Mensajes que sobreviven a una redirección (Post/Redirect/Get) ---------------------
// flash('ok', 'Guardado')  ->  se muestra una vez en la pantalla siguiente (lo imprime admin_header.php)
function flash($tipo, $texto) {
    $_SESSION['flash'][] = ['tipo' => $tipo, 'texto' => $texto];
}

function flash_leer() {
    $mensajes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensajes;
}
