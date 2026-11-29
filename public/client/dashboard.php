<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\Session;
use App\Helpers\View;
use App\Middleware\RoleMiddleware;
use App\Models\Equipment;
use App\Models\ServiceRequest;
use App\Helpers\Database;

RoleMiddleware::handle('cliente');
$user = Session::user();
$userId = (int)$user['id'];

// Get equipment and reminders
$reminders = Equipment::getRemindersByUser($userId, 14);
$allEquipment = Equipment::allByUser($userId);
$recentRequests = array_slice(ServiceRequest::allByUser($userId), 0, 5);

// Calculate real metrics
$pdo = Database::getConnection();

// Active requests count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM service_requests WHERE user_id = :uid AND status IN ('pending', 'quoted', 'quote_selected')");
$stmt->execute(['uid' => $userId]);
$activeRequests = (int)$stmt->fetchColumn();

// Pending quotes count
$stmt = $pdo->prepare("
    SELECT COUNT(sq.id) 
    FROM service_quotes sq
    JOIN service_requests sr ON sq.request_id = sr.id
    WHERE sr.user_id = :uid AND sq.status = 'pending'
");
$stmt->execute(['uid' => $userId]);
$pendingQuotes = (int)$stmt->fetchColumn();

$stats = [
    'active_requests' => $activeRequests,
    'pending_quotes' => $pendingQuotes,
    'equipment_count' => count($allEquipment),
    'overdue_maint' => count($reminders['overdue']),
    'upcoming_maint' => count($reminders['upcoming'])
];

View::render('client.dashboard', [
    'title' => 'Mi Panel — Fixer',
    'user' => $user,
    'stats' => $stats,
    'reminders' => $reminders,
    'recentRequests' => $recentRequests
], 'dashboard');
