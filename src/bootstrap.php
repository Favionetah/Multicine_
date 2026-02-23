<?php
declare(strict_types=1);

/**
 * bootstrap.php
 * Punto de inicialización del sistema Multicine.
 * Carga la configuración, el autoloader y los datos de sesión.
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../vendor/autoload.php';

// Iniciar sesión si no está ya iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cargar datos del sistema (arrays en sesión)
require_once __DIR__ . '/Data/data.php';

// ── Helpers globales ──────────────────────────────────────────────────────────

/**
 * Verifica si hay un usuario autenticado en sesión.
 * @return bool True si hay una sesión activa
 */
function estaAutenticado(): bool
{
    return isset($_SESSION['usuario_ci']) && !empty($_SESSION['usuario_ci']);
}

/**
 * Obtiene el rol del usuario autenticado.
 * @return string Rol del usuario o 'invitado'
 */
function obtenerRolActual(): string
{
    return $_SESSION['usuario_rol'] ?? 'invitado';
}

/**
 * Redirige a una URL y termina la ejecución.
 * @param string $url URL de destino
 */
function redirigir(string $url): never
{
    header("Location: $url");
    exit;
}

/**
 * Protege una página verificando autenticación y rol.
 * Si no cumple, redirige al login.
 * @param string ...$rolesPermitidos Roles que pueden acceder a esta página
 */
function requiereRol(string ...$rolesPermitidos): void
{
    if (!estaAutenticado()) {
        redirigir('index.php');
    }
    if (!in_array(obtenerRolActual(), $rolesPermitidos, strict: true)) {
        redirigir('index.php?error=acceso_denegado');
    }
}

/**
 * Sanitiza un string de entrada para evitar XSS.
 * @param string $valor Valor a sanitizar
 * @return string Valor seguro para mostrar en HTML
 */
function limpiar(string $valor): string
{
    return htmlspecialchars(trim($valor), ENT_QUOTES, 'UTF-8');
}

/**
 * Formatea un monto monetario en Bolivianos.
 * @param float $monto Monto a formatear
 * @return string Monto formateado con símbolo Bs.
 */
function formatearMonto(float $monto): string
{
    return 'Bs. ' . number_format($monto, 2, '.', ',');
}

/**
 * Retorna la clase CSS correspondiente al tipo de asiento.
 * Closure asignada a variable para máxima reutilización.
 */
$claseTipoAsiento = fn(string $tipo): string => match($tipo) {
    'vip'     => 'seat-vip',
    'premium' => 'seat-premium',
    default   => 'seat-normal',
};
