<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\Session;
use App\Models\TechnicianLiveLocation;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

function fixerAppointmentLocationJson(int $status, array $payload): never {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$user = Session::user();
if (!$user || ($user['role'] ?? '') !== 'cliente') {
    fixerAppointmentLocationJson(401, ['success' => false, 'error' => 'Inicia sesión como cliente para consultar el seguimiento.']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fixerAppointmentLocationJson(405, ['success' => false, 'error' => 'Método no permitido.']);
}
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    fixerAppointmentLocationJson(422, ['success' => false, 'error' => 'Cita no válida.']);
}
try {
    $data = TechnicianLiveLocation::currentForCustomer((int)$id, (int)$user['id']);
    fixerAppointmentLocationJson(200, ['success' => true, 'location' => $data]);
} catch (Throwable $e) {
    fixerAppointmentLocationJson(404, ['success' => false, 'error' => 'No fue posible consultar el seguimiento de esta cita.']);
}
