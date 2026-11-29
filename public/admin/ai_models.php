<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\{Session, Url, View};
use App\Middleware\{CsrfMiddleware, RoleMiddleware};
use App\Services\{MlPredictionService, OllamaService};

RoleMiddleware::handle('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CsrfMiddleware::handle();
    try {
        if (($_POST['action'] ?? '') !== 'retrain_fraud') {
            throw new RuntimeException('Acción no reconocida.');
        }
        $result = MlPredictionService::retrainFakeAppointment();
        $report = is_array($result['report'] ?? null) ? $result['report'] : [];
        $samples = isset($report['samples']) ? (int)$report['samples'] : 0;
        Session::flash('success', "Modelo de citas sospechosas reentrenado con {$samples} muestras. Archivo recargado: " . (!empty($result['reloaded']) ? 'sí' : 'no') . '.');
    } catch (Throwable $e) {
        Session::flash('danger', 'No se pudo reentrenar el modelo: ' . $e->getMessage());
    }
    Url::redirect('admin/ai_models.php');
}

$services = require __DIR__ . '/../../config/services.php';
$ollama = OllamaService::isAvailable();
$ml = MlPredictionService::isAvailable();
$fraud = MlPredictionService::getFraudModelStatus();
$n8n = false;
if (function_exists('curl_init')) {
    $ch = curl_init(($services['n8n']['base_url'] ?? 'http://127.0.0.1:5678') . '/healthz');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 2]);
    curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $n8n = $code >= 200 && $code < 300;
}

View::render('admin.ai_models', [
    'title' => 'Estado de IA e integraciones — Fixer',
    'ollama' => $ollama,
    'ml' => $ml,
    'n8n' => $n8n,
    'model' => $services['ollama']['model'] ?? 'llama3.2:1b',
    'fraud' => $fraud,
], 'dashboard');
