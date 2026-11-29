<?php
/**
 * FIXER — Plataforma de Servicios Técnicos y Mantenimiento
 * Punto de entrada raíz: Redirección segura al directorio público
 */

$publicPath = 'public/';
if (file_exists(__DIR__ . '/public/index.php')) {
    header('Location: public/index.php');
    exit;
} else {
    http_response_code(503);
    echo 'Fixer: Directorio public/ no inicializado.';
    exit;
}
