<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\{Session, Url, View};
use App\Middleware\{RoleMiddleware, CsrfMiddleware};
use App\Models\{SentimentAnalysis, TechnicianProfile, TechnicianAiSummary, ServiceReview};
use App\Services\N8nWebhookService;

RoleMiddleware::handle('tecnico');
$user = Session::user();
$profile = TechnicianProfile::findByUserId((int)$user['id']);
if (!$profile) {
    http_response_code(409);
    exit('Perfil técnico no configurado.');
}
$technicianId = (int)$profile['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CsrfMiddleware::handle();
    $action = (string)($_POST['action'] ?? 'summary');
    try {
        if ($action === 'reply') {
            ServiceReview::replyToReview(
                (int)($_POST['review_id'] ?? 0),
                $technicianId,
                (string)($_POST['reply'] ?? '')
            );
            Session::flash('success', 'Tu respuesta quedó publicada.');
        } elseif ($action === 'summary') {
            $result = N8nWebhookService::dispatchTechnicianSummary($technicianId);
            if (($result['status'] ?? '') === 'queued') {
                Session::flash('success', 'n8n recibió la solicitud. El resumen se actualizará cuando termine el modelo de IA configurado en Fixer.');
            } elseif (($result['status'] ?? '') === 'success') {
                Session::flash('success', 'Tu resumen inteligente se generó correctamente.');
            } elseif (in_array(($result['status'] ?? ''), ['no_reviews', 'insufficient_reviews'], true)) {
                Session::flash('info', $result['message'] ?? 'Todavía no hay reseñas publicadas con comentario.');
            } else {
                Session::flash('info', $result['message'] ?? 'La automatización no respondió; revisa la conexión con n8n.');
            }
        } else {
            throw new RuntimeException('Acción de reseñas no reconocida.');
        }
    } catch (Throwable $e) {
        Session::flash('danger', $e->getMessage());
    }
    Url::redirect('technician/reviews.php');
}

$reviews = TechnicianProfile::getPublishedReviews($technicianId, 50);
$summary = TechnicianAiSummary::getCurrent($technicianId);
$reviewStats = ServiceReview::getTechnicianStats($technicianId);
$sentimentSummary = null;
$reviewSentiments = [];
try {
    $sentimentSummary = SentimentAnalysis::getTechnicianSummary($technicianId);
    $reviewSentiments = SentimentAnalysis::getReviewSentimentsMap(array_column($reviews, 'id'));
} catch (Throwable $e) {
    error_log('Fixer technician reviews sentiment lookup: ' . $e->getMessage());
}
View::render('technician.reviews', [
    'title' => 'Mis reseñas y reputación — Fixer',
    'reviews' => $reviews,
    'summary' => $summary,
    'profile' => $profile,
    'reviewStats' => $reviewStats,
    'sentimentSummary' => $sentimentSummary,
    'reviewSentiments' => $reviewSentiments,
], 'dashboard');
