<?php
require_once __DIR__ . '/../../app/bootstrap.php';
use App\Helpers\{Session, View};
use App\Middleware\RoleMiddleware;
use App\Models\CustomerReview;
RoleMiddleware::handle('cliente');
$user = Session::user();
$customerId = (int)$user['id'];
$stats = CustomerReview::getCustomerStats($customerId);
$reviews = CustomerReview::getPublishedForCustomer($customerId, 100);
View::render('client.reviews_received', ['title' => 'Opiniones recibidas — Fixer', 'stats' => $stats, 'reviews' => $reviews], 'dashboard');
