<?php
/**
 * Panel de Administración: Clasificador PyTorch de Urgencia y Alertas n8n.
 * Integrante: Elias Quiñonez Benitez — Equipo Nodo 1.
 */
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\{Session, Url, View};
use App\Middleware\{CsrfMiddleware, RoleMiddleware};
use App\Models\{FaultUrgency, ServiceCategory};
use App\Services\UrgencyClassificationService;

RoleMiddleware::handle('admin');
$preview = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CsrfMiddleware::handle();
    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'backfill') {
            $res = UrgencyClassificationService::backfillExistingFaultReports(200);
            Session::flash(
                'success',
                "Clasificación completada: {$res['processed']} reportes evaluados (Alta: {$res['counts']['high']}, Media: {$res['counts']['medium']}, Baja: {$res['counts']['low']})."
            );
            Url::redirect('admin/urgency_alerts.php');
        } elseif ($action === 'dispatch_alert') {
            $faultId = (int)($_POST['fault_report_id'] ?? 0);
            if ($faultId > 0) {
                $alertRes = UrgencyClassificationService::dispatchHighUrgencyAlert($faultId, ['confidence' => 0.95]);
                Session::flash('success', $alertRes['message'] ?? 'Alerta enviada a n8n correctamente.');
            }
            Url::redirect('admin/urgency_alerts.php');
        } elseif ($action === 'simulate') {
            $title = trim((string)($_POST['title'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $category = trim((string)($_POST['category'] ?? 'Electricidad'));
            $userUrgency = trim((string)($_POST['user_urgency'] ?? 'medium'));
            if (mb_strlen($description, 'UTF-8') < 5) {
                throw new InvalidArgumentException('Describe la falla con al menos 5 caracteres.');
            }
            $preview = UrgencyClassificationService::classifyText([
                'title' => $title,
                'description' => $description,
                'category' => $category,
                'user_urgency' => $userUrgency,
            ]);
            Session::flash('info', 'Texto evaluado con el clasificador PyTorch en modo simulación.');
        }
    } catch (Throwable $e) {
        Session::flash('danger', $e->getMessage());
    }
}

$mlStatus = UrgencyClassificationService::getMlStatus();
$overview = FaultUrgency::getOverview();
$highAlerts = FaultUrgency::getHighAlerts(20);
$recent = FaultUrgency::getRecentClassifications(20);
$categories = ServiceCategory::allActive();

View::render('admin.urgency_alerts', [
    'title' => 'Urgencia PyTorch & Alertas n8n — Fixer',
    'mlStatus' => $mlStatus,
    'overview' => $overview,
    'highAlerts' => $highAlerts,
    'recent' => $recent,
    'categories' => $categories,
    'preview' => $preview,
], 'dashboard');
