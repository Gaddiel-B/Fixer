<?php
require_once __DIR__ . '/../../../app/bootstrap.php';

use App\Helpers\Database;
use App\Models\TechnicianAiSummary;
use App\Models\TechnicianProfile;
use App\Services\InternalIntegrationAuth;

$servicesConfig = require __DIR__ . '/../../../config/services.php';

InternalIntegrationAuth::authorize();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Usa POST.'], 405);
}
$payload = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($payload)) InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'JSON no válido.'], 400);
$technicianId = filter_var($payload['technician_id'] ?? null, FILTER_VALIDATE_INT);
$correlationId = trim((string)($payload['correlation_id'] ?? ''));
$status = (string)($payload['status'] ?? 'success');
if (!$technicianId || $technicianId < 1 || !preg_match('/^corr_[a-f0-9]{16}$/', $correlationId)) {
    InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Identificadores no válidos.'], 400);
}

try {
    $pdo = Database::getConnection();
    if ($status === 'insufficient') {
        $reviews = TechnicianProfile::getPublishedReviews((int)$technicianId, 500);
        $compact = [];
        foreach ($reviews as $review) {
            $comment = trim(strip_tags((string)($review['comment'] ?? '')));
            if ($comment === '') continue;
            $compact[] = [
                'id' => (int)$review['id'],
                'rating' => (int)$review['rating'],
                'comment' => mb_substr($comment, 0, 500, 'UTF-8'),
                'created_at' => (string)$review['created_at'],
            ];
        }
        if ($compact) {
            InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Hay reseñas disponibles; vuelve a ejecutar el resumen.'], 409);
        }
        $hash = hash('sha256', '');
        TechnicianAiSummary::saveSummary(
            (int)$technicianId,
            'Todavía no existen reseñas publicadas con comentario para generar el resumen.',
            0,
            'sin-reseñas',
            $hash
        );
        $stmt = $pdo->prepare("UPDATE integration_events SET status='success', response_data=:response, error_message=NULL WHERE correlation_id=:corr");
        $stmt->execute(['response' => json_encode(['status' => 'no_reviews', 'review_count' => 0]), 'corr' => $correlationId]);
        InternalIntegrationAuth::jsonResponse(['ok' => true, 'status' => 'no_reviews', 'review_count' => 0]);
    }

    $summary = trim(preg_replace('/\s+/u', ' ', strip_tags((string)($payload['summary_text'] ?? ''))));
    $defaultModel = (string)($servicesConfig['ollama']['model'] ?? 'modelo-configurado');
    $modelName = substr(trim((string)($payload['model_name'] ?? $defaultModel)), 0, 60);
    $providedHash = strtolower(trim((string)($payload['reviews_hash'] ?? '')));
    if ($summary === '' || mb_strlen($summary, 'UTF-8') > 320 || !preg_match('/^[a-f0-9]{64}$/', $providedHash)) {
        InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Resumen o hash no válidos.'], 400);
    }
    $words = preg_split('/\s+/u', $summary) ?: [];
    if (count($words) > 22) $summary = implode(' ', array_slice($words, 0, 22));

    $reviews = TechnicianProfile::getPublishedReviews((int)$technicianId, 500);
    $compact = [];
    foreach ($reviews as $review) {
        $comment = trim(strip_tags((string)($review['comment'] ?? '')));
        if ($comment === '') continue;
        $compact[] = [
            'id' => (int)$review['id'],
            'rating' => (int)$review['rating'],
            'comment' => mb_substr($comment, 0, 500, 'UTF-8'),
            'created_at' => (string)$review['created_at'],
        ];
    }
    $hashRows = array_map(static fn(array $r): string => $r['id'] . ':' . $r['rating'] . ':' . $r['comment'] . ':' . $r['created_at'], $compact);
    $currentHash = hash('sha256', implode('|', $hashRows));
    if (count($compact) < 1) InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'No hay reseñas publicadas con comentario para resumir.'], 409);
    if (!hash_equals($currentHash, $providedHash)) InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'Las reseñas cambiaron durante el análisis. Solicita una actualización nueva.'], 409);

    TechnicianAiSummary::saveSummary((int)$technicianId, $summary, count($compact), $modelName, $currentHash);
    $stmt = $pdo->prepare("UPDATE integration_events SET status='success', response_data=:response, error_message=NULL WHERE correlation_id=:corr");
    $stmt->execute(['response' => json_encode(['status' => 'success', 'model' => $modelName, 'review_count' => count($compact)], JSON_UNESCAPED_UNICODE), 'corr' => $correlationId]);
    InternalIntegrationAuth::jsonResponse(['ok' => true, 'status' => 'success', 'review_count' => count($compact), 'model_name' => $modelName]);
} catch (Throwable $e) {
    error_log('Fixer internal summary save: ' . $e->getMessage());
    InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'No se pudo guardar el resumen.'], 500);
}
