<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\Session;
use App\Middleware\{AuthMiddleware, CsrfMiddleware};
use App\Models\{SentimentAnalysis, TechnicianProfile};
use App\Services\{InternalIntegrationAuth, SentimentAnalysisService};

AuthMiddleware::handle();
$user = Session::user();
$role = (string)($user['role_name'] ?? '');

if (!in_array($role, ['admin', 'tecnico'], true)) {
    InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'No autorizado para consultar métricas NLP.'], 403);
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if ($role === 'tecnico') {
            $profile = TechnicianProfile::findByUserId((int)$user['id']);
            if (!$profile) {
                InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Perfil técnico no encontrado.'], 404);
            }
            InternalIntegrationAuth::jsonResponse([
                'ok' => true,
                'metrics' => SentimentAnalysis::getTechnicianSummary((int)$profile['id']),
            ]);
        }

        $techId = filter_var($_GET['technician_id'] ?? null, FILTER_VALIDATE_INT);
        if ($techId && $techId > 0) {
            InternalIntegrationAuth::jsonResponse([
                'ok' => true,
                'metrics' => SentimentAnalysis::getTechnicianSummary((int)$techId),
            ]);
        }

        InternalIntegrationAuth::jsonResponse([
            'ok' => true,
            'ml_status' => SentimentAnalysisService::getMlStatus(),
            'overview' => SentimentAnalysis::getGlobalOverview(),
            'recurring_topics' => SentimentAnalysis::getRecurringTopics(8),
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($role !== 'admin') {
            InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Solo administración puede ejecutar evaluaciones manuales.'], 403);
        }
        CsrfMiddleware::handle();

        $raw = file_get_contents('php://input');
        $input = json_decode((string)$raw, true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        if (!empty($input['service_review_id'])) {
            $result = SentimentAnalysisService::evaluateServiceReview((int)$input['service_review_id']);
            if (!$result) {
                InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Reseña no encontrada o no publicada.'], 404);
            }
            InternalIntegrationAuth::jsonResponse(['ok' => true] + $result);
        }

        $technicianId = (int)($input['technician_id'] ?? 0);
        $comment = trim((string)($input['comment'] ?? ''));
        $rating = isset($input['rating']) && $input['rating'] !== '' ? (int)$input['rating'] : null;
        $appointmentId = !empty($input['appointment_id']) ? (int)$input['appointment_id'] : null;

        if ($technicianId < 1 || $comment === '') {
            InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Se requieren technician_id y comment.'], 422);
        }

        $result = SentimentAnalysisService::evaluateSupportComment($technicianId, $comment, $rating, $appointmentId);
        InternalIntegrationAuth::jsonResponse(['ok' => true] + $result);
    }

    InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Método no permitido.'], 405);
} catch (Throwable $e) {
    error_log('Fixer sentiment API error: ' . $e->getMessage());
    InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => $e->getMessage()], 400);
}
