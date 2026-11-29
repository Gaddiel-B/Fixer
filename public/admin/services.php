<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\{Database, Session, Url, View};
use App\Middleware\{CsrfMiddleware, RoleMiddleware};
use App\Models\Appointment;
use App\Services\MlPredictionService;

RoleMiddleware::handle('admin');
$pdo = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CsrfMiddleware::handle();
    $action = (string)($_POST['action'] ?? 'status');
    try {
        if ($action === 'feedback') {
            $id = (int)($_POST['appointment_id'] ?? 0);
            $value = (string)($_POST['is_verified_genuine'] ?? '');
            if (!in_array($value, ['0', '1'], true)) {
                throw new \RuntimeException('La etiqueta de retroalimentación no es válida.');
            }
            if (!MlPredictionService::recordFraudFeedback($id, (int)$value, (int)Session::id())) {
                throw new \RuntimeException('No se encontró la cita para guardar la retroalimentación.');
            }
            Session::flash('success', $value === '1'
                ? 'Cita validada como legítima. Se usará en el próximo entrenamiento.'
                : 'Cita marcada como falsa. Se usará en el próximo entrenamiento.');
        } elseif ($action === 'evaluate') {
            $id = (int)($_POST['appointment_id'] ?? 0);
            MlPredictionService::evaluateAppointment($id);
            Session::flash('success', 'Riesgo ML recalculado y guardado.');
        } else {
            $id = (int)($_POST['appointment_id'] ?? 0);
            $status = (string)($_POST['status'] ?? '');
            Appointment::updateStatus($id, $status, (int)Session::id(), 'Actualización administrativa');
            Session::flash('success', 'Estado del servicio actualizado.');
        }
    } catch (\Throwable $e) {
        Session::flash('danger', $e->getMessage());
    }
    Url::redirect('admin/services.php');
}

$requests = $pdo->query("
    SELECT sr.id, sr.folio, sr.status, sr.created_at, fr.title, fr.urgency_level,
           u.first_name, u.last_name,
           (SELECT COUNT(*) FROM service_quotes sq WHERE sq.request_id = sr.id) AS quote_count
    FROM service_requests sr
    JOIN fault_reports fr ON fr.id = sr.fault_report_id
    JOIN users u ON u.id = sr.user_id
    ORDER BY sr.created_at DESC
    LIMIT 150
")->fetchAll();

$appointments = $pdo->query("
    SELECT a.*, cu.first_name AS customer_name, tu.first_name AS tech_name, fr.title
    FROM appointments a
    JOIN users cu ON cu.id = a.customer_id
    JOIN technician_profiles tp ON tp.id = a.technician_id
    JOIN users tu ON tu.id = tp.user_id
    JOIN service_requests sr ON sr.id = a.request_id
    JOIN fault_reports fr ON fr.id = sr.fault_report_id
    ORDER BY (a.fraud_risk_label = 'high') DESC, (a.fraud_risk_score IS NOT NULL) DESC, a.scheduled_date DESC
    LIMIT 100
")->fetchAll();

View::render('admin.services', [
    'title' => 'Servicios y citas — Fixer',
    'requests' => $requests,
    'appointments' => $appointments,
], 'dashboard');
