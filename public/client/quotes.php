<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\Session;
use App\Helpers\Url;
use App\Helpers\View;
use App\Middleware\RoleMiddleware;
use App\Models\ServiceRequest;
 # 7.GADDIEL
 # IMPORTAR
use App\Services\MlPredictionService;

RoleMiddleware::handle('cliente');
$user = Session::user();
$userId = (int)$user['id'];
$requestId = (int)($_GET['request_id'] ?? 0);

$request = ServiceRequest::findByIdAndUser($requestId, $userId);
if (!$request) {
    Session::flash('danger', 'La solicitud no existe o no pertenece a tu cuenta.');
    Url::redirect('client/requests.php');
}

$quotes = ServiceRequest::getQuotesForRequest($requestId);





# 8. GADDIEL
# MODIFICACION
$mlPrediction = null;
// Solo predecimos si hay al menos una cotización (para no calcular en vano)
if (!empty($quotes)) {
    // Mapeamos los datos de la solicitud a los que espera Python
    // Nota: Ajusta 'category_id' y 'urgency_level' según los nombres reales en tu base de datos.
    $categoriaId = (int)($request['category_id'] ?? $request['category']['id'] ?? 1);
    
    // Convertir urgencia de texto a número (1 a 4)
    $urgencyMap = ['low' => 1, 'medium' => 2, 'high' => 3, 'urgent' => 4];
    $prioridadNum = $urgencyMap[strtolower($request['urgency_level'] ?? 'medium')] ?? 2;

    // Distancia (simulada por ahora, o la que venga en la solicitud)
    $distanciaKm = 5.5; 

    $mlPrediction = MlPredictionService::predictPricing([
        'categoria' => $categoriaId,
        'prioridad' => $prioridadNum,
        'distancia_km' => $distanciaKm,
        'horario' => (int)date('H') // Hora actual
    ]);
}

View::render('client.quotes', [
    'title' => 'Cotizaciones — ' . $request['folio'],
    'request' => $request,
    'quotes' => $quotes,
    'mlPrediction' => $mlPrediction // <-- Enviamos la predicción a la vista
], 'dashboard');