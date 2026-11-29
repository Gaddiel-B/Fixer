<?php
require_once __DIR__ . '/../../../app/bootstrap.php';

use App\Services\InternalIntegrationAuth;
use App\Models\TechnicianProfile;

InternalIntegrationAuth::authorize();
$technicianId = filter_var($_GET['technician_id'] ?? null, FILTER_VALIDATE_INT);
if (!$technicianId || $technicianId < 1) {
    InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'technician_id no válido.'], 400);
}

try {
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
    InternalIntegrationAuth::jsonResponse([
        'ok' => true,
        'technician_id' => (int)$technicianId,
        'review_count' => count($compact),
        'reviews_hash' => hash('sha256', implode('|', $hashRows)),
        'reviews' => $compact,
        'limit' => 500,
    ]);
} catch (Throwable $e) {
    error_log('Fixer internal reviews API: ' . $e->getMessage());
    InternalIntegrationAuth::jsonResponse(['ok' => false, 'error' => 'No fue posible consultar las reseñas.'], 500);
}
