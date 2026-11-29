<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\{Session, Url, View, Validator, Database};
use App\Middleware\{RoleMiddleware, CsrfMiddleware};
use App\Models\{TechnicianProfile, ServiceRequest, ServiceQuote};
use App\Services\MlPredictionService; // <-- 10. GADDIEL: Importamos el servicio

RoleMiddleware::handle('tecnico');
$user = Session::user();
$profile = TechnicianProfile::findByUserId((int)$user['id']);

if (!$profile) {
    http_response_code(409);
    exit('Perfil técnico no configurado.');
}

$tid = (int)$profile['id'];
$pdo = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CsrfMiddleware::handle();
    $action = $_POST['action'] ?? '';
    $rid = (int)($_POST['request_id'] ?? 0);

    try {
        if ($action === 'decline') {
            $stmt = $pdo->prepare("UPDATE service_request_technicians SET status='declined' WHERE request_id=:rid AND technician_id=:tid AND status='invited'");
            $stmt->execute(['rid' => $rid, 'tid' => $tid]);
            if (!$stmt->rowCount()) throw new RuntimeException('No fue posible declinar la invitación.');
            Session::flash('success', 'Invitación declinada.');
        } elseif ($action === 'quote') {
            $v = new Validator();
            if (!$v->validate($_POST, [
                'amount' => 'required|numeric|min:1',
                'scope_description' => 'required|min:10|max:5000',
                'valid_until' => 'required|date'
            ])) {
                throw new RuntimeException($v->firstError() ?? 'Datos no válidos.');
            }
            $id = ServiceQuote::create([
                'request_id' => $rid,
                'technician_id' => $tid,
                'user_id' => (int)$user['id'],
                'amount' => $_POST['amount'],
                'scope_description' => $_POST['scope_description'],
                'materials_included' => $_POST['materials_included'] ?? null,
                'materials_not_included' => $_POST['materials_not_included'] ?? null,
                'estimated_duration_hours' => $_POST['estimated_duration_hours'] ?? 2,
                'warranty_months' => $_POST['warranty_months'] ?? 1,
                'valid_until' => $_POST['valid_until']
            ]);
            Session::flash('success', 'Cotización enviada correctamente. Folio de cotización #' . $id . '.');
        } else {
            throw new RuntimeException('Acción no reconocida.');
        }
    } catch (Throwable $e) {
        Session::flash('danger', $e->getMessage());
    }
    Url::redirect('technician/requests.php');
}

$requests = ServiceRequest::allAvailableForTechnician($tid);

// ==========================================
// 11. GADDIEL: SUGERENCIA DE PRECIO "TÉCNICO PRO"
// ==========================================
$catMap = [
    'Plomería' => 1, 'Electricidad' => 0, 'Mecánica' => 2,
    'Electrónica' => 3, 'Mantenimiento General' => 4, 'Línea Blanca' => 5
];
$urgencyMap = ['low' => 1, 'medium' => 2, 'high' => 3, 'urgent' => 4];

foreach ($requests as &$req) {
    if (isset($req['status']) && $req['status'] === 'pending') {
        $catId = $catMap[$req['category_name'] ?? ''] ?? 1;
        $prio = $urgencyMap[strtolower($req['urgency_level'] ?? 'medium')] ?? 2;
        
        $prediccion = MlPredictionService::predictPricing([
            'categoria' => $catId,
            'prioridad' => $prio,
            'distancia_km' => 5.5,
            'horario' => (int)date('H')
        ]);
        
        $req['ml_suggestion'] = $prediccion;
    }
}
unset($req); // Rompemos la referencia

View::render('technician.requests', [
    'title' => 'Solicitudes disponibles — Fixer',
    'requests' => $requests
], 'dashboard');