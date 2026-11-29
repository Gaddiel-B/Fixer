<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\{Session, Url, View};
use App\Middleware\{CsrfMiddleware, RoleMiddleware};
use App\Models\SentimentAnalysis;
use App\Services\SentimentAnalysisService;

RoleMiddleware::handle('admin');
$user = Session::user();
$previewResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CsrfMiddleware::handle();
    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'backfill') {
            $force = !empty($_POST['force']);
            $res = SentimentAnalysisService::backfillServiceReviews($force, 500);
            Session::flash(
                'success',
                "Evaluación completada: {$res['processed']} reseñas procesadas, {$res['technicians_updated']} técnicos actualizados y {$res['critical_alerts']} alertas críticas detectadas."
            );
            Url::redirect('admin/sentiment_analytics.php');
        } elseif ($action === 'alert_status') {
            $alertId = (int)($_POST['alert_id'] ?? 0);
            $newStatus = (string)($_POST['status'] ?? 'acknowledged');
            if (SentimentAnalysis::updateAlertStatus($alertId, $newStatus, (int)$user['id'])) {
                Session::flash('success', 'Estado de alerta actualizado.');
            } else {
                Session::flash('warning', 'No se encontró la alerta indicada.');
            }
            Url::redirect('admin/sentiment_analytics.php');
        } elseif ($action === 'evaluate_comment') {
            $technicianId = (int)($_POST['technician_id'] ?? 0);
            $comment = trim((string)($_POST['comment'] ?? ''));
            $rating = ($_POST['rating'] ?? '') !== '' ? (int)$_POST['rating'] : null;
            $persist = !empty($_POST['persist']);

            if ($persist && $technicianId > 0) {
                $res = SentimentAnalysisService::evaluateSupportComment($technicianId, $comment, $rating);
                $previewResult = $res['analysis'];
                Session::flash(
                    'success',
                    'Comentario evaluado y guardado en MariaDB; las métricas del técnico se actualizaron en tiempo real.'
                );
            } else {
                $previewResult = SentimentAnalysisService::analyzeText($comment, $rating);
                Session::flash('info', 'Análisis ejecutado en modo prueba (sin guardar en base de datos).');
            }
        } else {
            Session::flash('warning', 'Acción no reconocida.');
        }
    } catch (Throwable $e) {
        Session::flash('danger', $e->getMessage());
    }
}

$mlStatus = SentimentAnalysisService::getMlStatus();
$overview = SentimentAnalysis::getGlobalOverview();
$topics = SentimentAnalysis::getRecurringTopics(8);
$technicianMetrics = SentimentAnalysis::getTechnicianMetrics(30);
$alerts = SentimentAnalysis::getAlerts(null, 25);
$recentAnalyses = SentimentAnalysis::getRecentAnalyses(20);
$technicians = SentimentAnalysis::listTechniciansForSelect();

View::render('admin.sentiment_analytics', [
    'title' => 'Análisis de Sentimiento NLP — Fixer',
    'mlStatus' => $mlStatus,
    'overview' => $overview,
    'topics' => $topics,
    'technicianMetrics' => $technicianMetrics,
    'alerts' => $alerts,
    'recentAnalyses' => $recentAnalyses,
    'technicians' => $technicians,
    'previewResult' => $previewResult,
], 'dashboard');
