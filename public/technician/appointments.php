<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\{Session, Url, View, Csrf};
use App\Middleware\{RoleMiddleware, CsrfMiddleware};
use App\Models\{TechnicianProfile, Appointment, CustomerReview};

RoleMiddleware::handle('tecnico');
$user = Session::user();
$profile = TechnicianProfile::findByUserId((int)$user['id']);
if (!$profile) {
    http_response_code(409);
    exit('Perfil técnico no configurado.');
}
$technicianId = (int)$profile['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CsrfMiddleware::handle();
    $appointmentId = (int)($_POST['appointment_id'] ?? 0);
    $status = (string)($_POST['status'] ?? '');
    try {
        if (!Appointment::findByIdForTechnician($appointmentId, $technicianId)) {
            throw new RuntimeException('La cita no pertenece a tu agenda.');
        }
        Appointment::updateStatus($appointmentId, $status, (int)$user['id'], trim((string)($_POST['comment'] ?? '')) ?: null);
        Session::flash('success', 'Estado de la cita actualizado.');
    } catch (Throwable $e) {
        Session::flash('danger', $e->getMessage());
    }
    Url::redirect('technician/appointments.php');
}

$appointments = Appointment::allByTechnician($technicianId);
View::render('technician.appointments', [
    'title' => 'Agenda del Técnico — Fixer',
    'appointments' => $appointments,
    'csrfToken' => Csrf::token(),
], 'dashboard');
