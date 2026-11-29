<?php
require_once __DIR__ . '/../../../app/bootstrap.php';

use App\Models\SentimentAnalysis;
use App\Services\{InternalIntegrationAuth, SentimentAnalysisService};

InternalIntegrationAuth::authorize();

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $techId = filter_var($_GET['technician_id'] ?? null, FILTER_VALIDATE_INT);
        if ($techId && $techId > 0) {
            InternalIntegrationAuth::jsonResponse([
                'ok' => true,
                'metrics' => SentimentAnalysis::getTechnicianSummary((int)$techId),
            ]);
        }
        InternalIntegrationAuth::jsonResponse([
            'ok' => true,
            'overview' => SentimentAnalysis::getGlobalOverview(),
            'recurring_topics' => SentimentAnalysis::getRecurringTopics(8),
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($input)) {
            InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Payload JSON inválido.'], 400);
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
        $sourceRefId = !empty($input['source_reference_id']) ? (int)$input['source_reference_id'] : null;

        if ($technicianId < 1 || $comment === '') {
            InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Se requieren technician_id y comment.'], 422);
        }

        $result = SentimentAnalysisService::evaluateSupportComment($technicianId, $comment, $rating, $appointmentId, $sourceRefId);
        InternalIntegrationAuth::jsonResponse(['ok' => true] + $result);
    }

    InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Método no permitido.'], 405);
} catch (Throwable $e) {
    error_log('Fixer internal sentiment API error: ' . $e->getMessage());
    InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => $e->getMessage()], 400);
}
