<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\Session;
use App\Helpers\View;
use App\Middleware\RoleMiddleware;
use App\Models\ServiceRequest;

RoleMiddleware::handle('cliente');
$user = Session::user();
$userId = (int)$user['id'];

$requests = ServiceRequest::allByUser($userId);

View::render('client.requests', [
    'title' => 'Mis Servicios — Fixer',
    'requests' => $requests
], 'dashboard');
