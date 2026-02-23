<?php
declare(strict_types=1);

// ── Constantes globales del Sistema Multicine ─────────────────────────────────
define('APP_NAME',    'Multicine');
define('APP_VERSION', '1.0.0');
define('APP_ENV',     'development');

define('ROOT_PATH',   dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('SRC_PATH',    ROOT_PATH . '/src');
define('LOGS_PATH',   ROOT_PATH . '/logs');

// Zona horaria Bolivia
date_default_timezone_set('America/La_Paz');

if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}