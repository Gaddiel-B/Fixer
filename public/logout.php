<?php
require_once __DIR__ . '/../app/bootstrap.php';

use App\Helpers\Session;
use App\Helpers\Url;
use App\Middleware\CsrfMiddleware;
use App\Services\AuthService;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo 'Método no permitido.';
    exit;
}
CsrfMiddleware::handle();
AuthService::logout();
Session::flash('info', 'Has cerrado sesión correctamente.');
Url::redirect('login.php');
