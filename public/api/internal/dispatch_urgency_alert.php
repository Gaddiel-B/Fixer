<?php
/**
 * Endpoint interno llamado por el workflow n8n `FixerUrgenciaAl1` para
 * despachar alertas inmediatas cuando PyTorch detecta un reporte de prioridad Alta.
 * Integrante: Elias Quiñonez Benitez — Equipo Nodo 1.
 */
require_once __DIR__ . '/../../../app/bootstrap.php';

use App\Services\{InternalIntegrationAuth, UrgencyClassificationService};

InternalIntegrationAuth::authorize();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Método no permitido.'], 405);
}

$input = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($input)) {
    InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Payload JSON inválido.'], 400);
}

$faultReportId = filter_var($input['fault_report_id'] ?? null, FILTER_VALIDATE_INT);
$correlationId = isset($input['correlation_id']) ? trim((string)$input['correlation_id']) : null;
$source = isset($input['source']) ? trim((string)$input['source']) : 'n8n_urgency_workflow';

if (!$faultReportId || $faultReportId < 1) {
    InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'fault_report_id no válido.'], 422);
}

try {
    $result = UrgencyClassificationService::executeImmediateNotifications((int)$faultReportId, $correlationId, $source);
    InternalIntegrationAuth::jsonResponse(['ok' => true] + $result);
} catch (Throwable $e) {
    error_log('Fixer dispatch_urgency_alert error: ' . $e->getMessage());
    InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => $e->getMessage()], 500);
}
