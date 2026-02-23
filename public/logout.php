<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

// Cerrar sesión limpiamente
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

session_unset();
session_destroy();

// Redirigir al login
header('Location: index.php');
exit;
