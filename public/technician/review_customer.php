<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\{Session, Url, View, Validator};
use App\Middleware\{RoleMiddleware, CsrfMiddleware};
use App\Models\{TechnicianProfile, Appointment, CustomerReview};

RoleMiddleware::handle('tecnico');
$user = Session::user();
$profile = TechnicianProfile::findByUserId((int)$user['id']);
if (!$profile) { http_response_code(409); exit('Perfil técnico no configurado.'); }
$appointmentId = (int)($_GET['appointment_id'] ?? $_POST['appointment_id'] ?? 0);
$appointment = Appointment::findByIdForTechnician($appointmentId, (int)$profile['id']);
if (!$appointment) { Session::flash('danger', 'La cita no existe o no pertenece a tu agenda.'); Url::redirect('technician/appointments.php'); }
$existing = CustomerReview::findByAppointment($appointmentId);
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existing) {
    CsrfMiddleware::handle();
    $validator = new Validator();
    if (!$validator->validate($_POST, ['rating' => 'required|integer|min:1|max:5', 'comment' => 'required|min:8|max:1500'])) {
        $error = $validator->firstError();
    } else {
        try {
            CustomerReview::create($appointmentId, (int)$profile['id'], (int)$user['id'], (int)$_POST['rating'], (string)$_POST['comment']);
            Session::flash('success', 'La evaluación del cliente quedó publicada.');
            Url::redirect('technician/appointments.php');
        } catch (Throwable $e) { $error = $e->getMessage(); }
    }
}
$appointmentDetails = Appointment::findById($appointmentId);
View::render('technician.review_customer', [
    'title' => 'Evaluar cliente — Fixer',
    'appointment' => $appointmentDetails,
    'existing' => $existing,
    'error' => $error,
], 'dashboard');
