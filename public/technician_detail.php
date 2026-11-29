<?php
require_once __DIR__ . '/../app/bootstrap.php';

use App\Models\{SentimentAnalysis, TechnicianProfile};
use App\Helpers\View;
use App\Helpers\Url;
use App\Helpers\Session;

$id = (int)($_GET['id'] ?? 0);
$technician = TechnicianProfile::findById($id);

if (!$technician) {
    Session::flash('danger', 'El técnico solicitado no existe o no se encuentra disponible.');
    Url::redirect('technicians.php');
}

$reviews = TechnicianProfile::getPublishedReviews($id, 30);
$sentimentSummary = null;
$reviewSentiments = [];
try {
    $sentimentSummary = SentimentAnalysis::getTechnicianSummary($id);
    $reviewSentiments = SentimentAnalysis::getReviewSentimentsMap(array_column($reviews, 'id'));
} catch (Throwable $e) {
    error_log('Fixer technician detail sentiment lookup: ' . $e->getMessage());
}

View::render('public.technician_detail', [
    'title' => $technician['first_name'] . ' ' . $technician['last_name'] . ' — Perfil Técnico Fixer',
    'technician' => $technician,
    'reviews' => $reviews,
    'sentimentSummary' => $sentimentSummary,
    'reviewSentiments' => $reviewSentiments,
], 'main');
