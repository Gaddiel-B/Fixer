<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\Session;
use App\Helpers\View;
use App\Middleware\RoleMiddleware;
use App\Models\Equipment;

RoleMiddleware::handle('cliente');
$user = Session::user();
$equipments = Equipment::allByUser((int)$user['id']);

View::render('client.equipment', [
    'title' => 'Mis Equipos — Fixer',
    'equipments' => $equipments
], 'dashboard');
