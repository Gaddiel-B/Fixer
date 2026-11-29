<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\{Session, Csrf};
use App\Models\{TechnicianProfile, TechnicianLiveLocation};

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

function fixerLocationJson(int $status, array $payload): never {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$user = Session::user();
if (!$user || ($user['role'] ?? '') !== 'tecnico') {
    fixerLocationJson(401, ['success' => false, 'error' => 'Inicia sesión con una cuenta de técnico.']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fixerLocationJson(405, ['success' => false, 'error' => 'Método no permitido.']);
}
if (!Csrf::validate($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    fixerLocationJson(419, ['success' => false, 'error' => 'Token de seguridad vencido. Recarga la página.']);
}

try {
    $profile = TechnicianProfile::findByUserId((int)$user['id']);
    if (!$profile) {
        fixerLocationJson(409, ['success' => false, 'error' => 'Tu perfil técnico no está configurado.']);
    }
    $appointmentId = filter_var($_POST['appointment_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$appointmentId || $appointmentId < 1) {
        fixerLocationJson(422, ['success' => false, 'error' => 'Identificador de cita no válido.']);
    }

    $action = (string)($_POST['action'] ?? '');
    if ($action === 'start') {
        TechnicianLiveLocation::enableSharing((int)$appointmentId, (int)$profile['id']);
        fixerLocationJson(200, ['success' => true, 'message' => 'Compartición habilitada. El navegador solicitará tu ubicación.']);
    }
    if ($action === 'stop') {
        TechnicianLiveLocation::disableSharing((int)$appointmentId, (int)$profile['id']);
        fixerLocationJson(200, ['success' => true, 'message' => 'Dejaste de compartir tu ubicación.']);
    }
    if ($action === 'update') {
        $lat = filter_var($_POST['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
        $lng = filter_var($_POST['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
        $accuracy = isset($_POST['accuracy']) && $_POST['accuracy'] !== '' ? filter_var($_POST['accuracy'], FILTER_VALIDATE_FLOAT) : null;
        if ($lat === false || $lng === false || $lat === null || $lng === null) {
            fixerLocationJson(422, ['success' => false, 'error' => 'No se recibieron coordenadas válidas.']);
        }
        TechnicianLiveLocation::update((int)$appointmentId, (int)$profile['id'], (float)$lat, (float)$lng, $accuracy === false ? null : ($accuracy === null ? null : (float)$accuracy));
        fixerLocationJson(200, ['success' => true, 'message' => 'Ubicación actualizada.']);
    }
    fixerLocationJson(422, ['success' => false, 'error' => 'Acción no reconocida.']);
} catch (Throwable $e) {
    error_log('Fixer technician location: ' . $e->getMessage());
    fixerLocationJson(400, ['success' => false, 'error' => $e->getMessage()]);
}
