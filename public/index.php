<?php
require_once __DIR__ . '/../app/bootstrap.php';

use App\Models\ServiceCategory;
use App\Models\TechnicianProfile;
use App\Helpers\View;

$categories = ServiceCategory::allActive();
$featuredTechnicians = array_slice(TechnicianProfile::search(), 0, 3);

View::render('public.index', [
    'title' => 'Fixer — Soluciona tus reparaciones. Encuentra al técnico indicado.',
    'categories' => $categories,
    'featuredTechnicians' => $featuredTechnicians
], 'main');
