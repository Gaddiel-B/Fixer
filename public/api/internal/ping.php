<?php
require_once __DIR__ . '/../../../app/bootstrap.php';
use App\Services\InternalIntegrationAuth;
InternalIntegrationAuth::authorize();
InternalIntegrationAuth::jsonResponse(['ok' => true, 'service' => 'fixer-internal-api', 'time' => date('c')]);
