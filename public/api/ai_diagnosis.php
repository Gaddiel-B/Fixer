<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Services\OllamaService;
use App\Services\MlPredictionService;
use App\Helpers\Database;
use App\Helpers\Session;
use App\Helpers\Csrf;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405); header('Allow: POST'); echo json_encode(['error'=>'Método no permitido']); exit;
}
if (!Session::check()) { http_response_code(401); echo json_encode(['error'=>'No autorizado']); exit; }
$token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
if (!Csrf::validate(is_string($token) ? $token : null)) { http_response_code(419); echo json_encode(['error'=>'Token de seguridad vencido. Recarga el formulario.']); exit; }
$category = trim((string)($_POST['category'] ?? 'General'));
$equipment = trim((string)($_POST['equipment'] ?? 'Equipo general'));
$description = trim((string)($_POST['description'] ?? ''));
$urgency = trim((string)($_POST['urgency'] ?? 'medium'));
if ($description === '' || mb_strlen($description) > 3000) { http_response_code(400); echo json_encode(['error'=>'La descripción es obligatoria y debe tener máximo 3000 caracteres']); exit; }
if (!in_array($urgency, ['low','medium','high','urgent'], true)) { http_response_code(400); echo json_encode(['error'=>'Nivel de urgencia no válido']); exit; }
try {
    $startedAt = microtime(true);
    $diagnosis = OllamaService::preliminaryDiagnosis(mb_substr($category, 0, 80), mb_substr($equipment, 0, 100), $description, $urgency);

    // La prioridad ML (PyTorch) complementa la orientación del LLM; nunca puede rebajar una alerta de seguridad.
    $mlPrediction = MlPredictionService::predictPriority([
        'urgency_level' => $urgency,
        'symptom_text' => $description,
        'description' => $description,
        'category' => $category,
        'equipment_type' => $equipment,
    ]);
    $priorityOrder = ['low' => 0, 'medium' => 1, 'high' => 2, 'urgent' => 3];
    $diagnosisPriority = (string)($diagnosis['prioridad_sugerida'] ?? 'medium');
    $mlPriority = (string)($mlPrediction['priority'] ?? 'medium');
    $finalPriority = (($priorityOrder[$mlPriority] ?? 1) > ($priorityOrder[$diagnosisPriority] ?? 1))
        ? $mlPriority : $diagnosisPriority;

    $diagnosis['prioridad_sugerida'] = $finalPriority;
    $diagnosis['ml_priority'] = $mlPriority;
    $diagnosis['ml_confidence'] = $mlPrediction['confidence'] ?? null;
    $diagnosis['ml_model_version'] = $mlPrediction['model_version'] ?? 'unknown';
    $diagnosis['ml_source'] = $mlPrediction['source'] ?? 'unknown';

    // Registrar la inferencia sin almacenar datos personales identificables.
    try {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("INSERT INTO ml_predictions (reference_type, reference_id, model_type, model_version, input_payload, output_payload, latency_ms) VALUES ('fault_diagnosis', NULL, 'pytorch_priority', :version, :input, :output, :latency)");
        $stmt->execute([
            'version' => (string)($mlPrediction['model_version'] ?? 'unknown'),
            'input' => json_encode(['urgency_level' => $urgency, 'category' => $category, 'equipment_type' => $equipment, 'symptom_length' => mb_strlen($description)], JSON_UNESCAPED_UNICODE),
            'output' => json_encode($mlPrediction, JSON_UNESCAPED_UNICODE),
            'latency' => max(0, (int)round((microtime(true) - $startedAt) * 1000)),
        ]);
    } catch (Throwable $logError) {
        error_log('Fixer ML prediction log: ' . $logError->getMessage());
    }

    echo json_encode($diagnosis, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    error_log('Fixer AI diagnosis: '.$e->getMessage());
    http_response_code(503);
    echo json_encode(['error'=>'El servicio de IA no está disponible. Puedes enviar el reporte sin diagnóstico.']);
}
