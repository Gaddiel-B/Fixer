<?php
require_once __DIR__ . '/../../../app/bootstrap.php';
use App\Services\InternalIntegrationAuth;
use App\Services\MaintenanceScheduleService;
InternalIntegrationAuth::authorize();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Usa POST.'], 405);
try {
    $result = MaintenanceScheduleService::processRemindersDaily();
    InternalIntegrationAuth::jsonResponse(['ok' => true, 'result' => $result, 'executed_at' => date('c')]);
} catch (Throwable $e) {
    error_log('Fixer internal reminder API: ' . $e->getMessage());
    InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'No fue posible procesar recordatorios.'], 500);
}
