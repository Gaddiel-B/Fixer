<?php
require_once __DIR__ . '/../../app/bootstrap.php';
use App\Helpers\{Session,Url,View}; use App\Middleware\RoleMiddleware; use App\Models\Appointment;
RoleMiddleware::handle('cliente'); $user=Session::user(); $id=(int)($_GET['id']??0); $guard=Appointment::findByIdForCustomer($id,(int)$user['id']);
if(!$guard){Session::flash('danger','La cita no existe o no pertenece a tu cuenta.');Url::redirect('client/appointments.php');}
$data=Appointment::findById($id);
if (!$data) { Session::flash('danger','No se encontró la cita solicitada.'); Url::redirect('client/appointments.php'); }
$services = require __DIR__ . '/../../config/services.php';
View::render('client.appointment_tracking',[
    'title' => 'Seguimiento ' . $data['folio'],
    'appointment' => $data,
    'maps' => $services['maps'] ?? [],
], 'dashboard');
