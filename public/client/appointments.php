<?php
require_once __DIR__ . '/../../app/bootstrap.php';
use App\Helpers\Session; use App\Helpers\View; use App\Middleware\RoleMiddleware; use App\Models\Appointment;
RoleMiddleware::handle('cliente');
$user=Session::user();
$appointments=Appointment::allByCustomer((int)$user['id']);
View::render('client.appointments',['title'=>'Mis Citas y Servicios — Fixer','appointments'=>$appointments],'dashboard');
