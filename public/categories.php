<?php
require_once __DIR__ . '/../app/bootstrap.php';

use App\Models\ServiceCategory;
use App\Helpers\View;

$categories = ServiceCategory::allActive();

View::render('public.categories', [
    'title' => 'Especialidades Técnicas — Fixer',
    'categories' => $categories
], 'main');
