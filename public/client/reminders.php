<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\Session;
use App\Helpers\View;
use App\Middleware\RoleMiddleware;
use App\Models\Equipment;

RoleMiddleware::handle('cliente');
$user = Session::user();
$userId = (int)$user['id'];

$reminders = Equipment::getRemindersByUser($userId, 14);

View::render('client.reminders', [
    'title' => 'Recordatorios de Mantenimiento — Fixer',
    'reminders' => $reminders
], 'dashboard');
