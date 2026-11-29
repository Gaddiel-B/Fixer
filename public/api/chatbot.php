<?php
/**
 * Asistente Fixer: recomienda técnicos según el problema descrito, sus estrellas y la zona.
 * POST JSON {"message": "..."} con cabecera X-CSRF-Token. Disponible sin iniciar sesión.
 */
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\Csrf;
use App\Services\ChatbotService;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function chatbot_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    chatbot_json(['error' => 'Método no permitido'], 405);
}

$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
if (!Csrf::validate(is_string($token) ? $token : null)) {
    chatbot_json(['error' => 'Tu sesión expiró. Recarga la página.'], 403);
}

$body = json_decode((string)file_get_contents('php://input', false, null, 0, 8192), true);
$message = is_array($body) && is_string($body['message'] ?? null) ? trim($body['message']) : '';
if ($message === '' || mb_strlen($message) > 1000) {
    chatbot_json(['error' => 'Escribe tu problema en máximo 1000 caracteres.'], 400);
}

if (!ChatbotService::allowRequest()) {
    chatbot_json(['error' => 'Enviaste muchos mensajes seguidos. Espera unos minutos e intenta de nuevo.'], 429);
}

try {
    chatbot_json(ChatbotService::reply($message));
} catch (Throwable $e) {
    error_log('[chatbot] ' . $e->getMessage());
    chatbot_json(['error' => 'No pude buscar técnicos en este momento.'], 500);
}
