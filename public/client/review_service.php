<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\{Session, Url, View, Validator};
use App\Middleware\{RoleMiddleware, CsrfMiddleware};
use App\Models\{Appointment, ServiceReview};

RoleMiddleware::handle('cliente');
$user = Session::user();
$id = (int)($_GET['appointment_id'] ?? $_POST['appointment_id'] ?? 0);
$guard = Appointment::findByIdForCustomer($id, (int)$user['id']);
if (!$guard) {
    Session::flash('danger', 'La cita no existe o no pertenece a tu cuenta.');
    Url::redirect('client/appointments.php');
}

$appointment = Appointment::findById($id);
if (!$appointment) {
    Session::flash('danger', 'No se encontró la cita solicitada.');
    Url::redirect('client/appointments.php');
}
if ($appointment['status'] !== 'completed') {
    Session::flash('warning', 'Podrás calificar el servicio cuando el técnico lo marque como completado.');
    Url::redirect('client/appointment_tracking.php?id=' . $id);
}

$existing = ServiceReview::findByAppointment($id);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existing) {
    CsrfMiddleware::handle();
    $rules = [
        'rating' => 'required|integer|min:1|max:5',
        'punctuality_rating' => 'required|integer|min:1|max:5',
        'quality_rating' => 'required|integer|min:1|max:5',
        'cleanliness_rating' => 'required|integer|min:1|max:5',
        'communication_rating' => 'required|integer|min:1|max:5',
        'comment' => 'required|min:8|max:1500',
    ];
    $validator = new Validator();
    if (!$validator->validate($_POST, $rules)) {
        Session::flash('danger', $validator->firstError());
    } else {
        try {
            ServiceReview::create([
                'appointment_id' => $id,
                'reviewer_id' => (int)$user['id'],
                'rating' => (int)$_POST['rating'],
                'punctuality_rating' => (int)$_POST['punctuality_rating'],
                'quality_rating' => (int)$_POST['quality_rating'],
                'cleanliness_rating' => (int)$_POST['cleanliness_rating'],
                'communication_rating' => (int)$_POST['communication_rating'],
                'comment' => trim((string)$_POST['comment']),
            ]);
            Session::flash('success', 'Gracias por compartir tu experiencia. Tu reseña quedó publicada y se solicitó actualizar el resumen inteligente del técnico.');
            Url::redirect('client/appointment_tracking.php?id=' . $id);
        } catch (Throwable $e) {
            Session::flash('danger', $e->getMessage());
        }
    }
}

View::render('client.review_service', [
    'title' => 'Calificar servicio — Fixer',
    'appointment' => $appointment,
    'existing' => $existing,
], 'dashboard');
