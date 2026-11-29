<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\Session;
use App\Helpers\Url;
use App\Helpers\View;
use App\Middleware\RoleMiddleware;
use App\Models\{FaultUrgency, ServiceRequest};

RoleMiddleware::handle('cliente');
$user = Session::user();
$userId = (int)$user['id'];
$requestId = (int)($_GET['id'] ?? 0);

$request = ServiceRequest::findByIdAndUser($requestId, $userId);
if (!$request) {
    Session::flash('danger', 'La solicitud solicitada no existe.');
    Url::redirect('client/requests.php');
}

$quotes = ServiceRequest::getQuotesForRequest($requestId);
$urgencyClassification = null;
try {
    $urgencyClassification = FaultUrgency::findByServiceRequestId($requestId);
} catch (Throwable $e) {
    error_log('Fixer request_detail urgency lookup: ' . $e->getMessage());
}

View::render('client.request_detail', [
    'title' => $request['folio'] . ' — Detalle de Solicitud',
    'request' => $request,
    'quotes' => $quotes,
    'urgencyClassification' => $urgencyClassification,
], 'dashboard');
