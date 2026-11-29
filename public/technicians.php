<?php
require_once __DIR__ . '/../app/bootstrap.php';

use App\Models\{ServiceCategory, SentimentAnalysis, TechnicianProfile};
use App\Helpers\View;

$categories = ServiceCategory::allActive();

$filters = [
    'category_id' => $_GET['category_id'] ?? $_GET['category'] ?? null,
    'experience_years' => $_GET['experience_years'] ?? null,
    'min_rating' => $_GET['min_rating'] ?? null,
    'search' => trim($_GET['search'] ?? '')
];

$technicians = TechnicianProfile::search($filters);
$sentimentMap = [];
try {
    $sentimentMap = SentimentAnalysis::getMetricsMapForTechnicians(array_column($technicians, 'id'));
} catch (Throwable $e) {
    error_log('Fixer technicians sentiment lookup: ' . $e->getMessage());
}

View::render('public.technicians', [
    'title' => 'Directorio de Técnicos — Fixer',
    'categories' => $categories,
    'technicians' => $technicians,
    'sentimentMap' => $sentimentMap,
], 'main');
