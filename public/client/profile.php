<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\{Session, Url, View, Validator, Database};
use App\Middleware\{RoleMiddleware, CsrfMiddleware};

RoleMiddleware::handle('cliente');
$user = Session::user();
$userId = (int)$user['id'];
$pdo = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_address') {
    CsrfMiddleware::handle();
    $validator = new Validator();
    $valid = $validator->validate($_POST, [
        'label' => 'required|min:2|max:50',
        'street_address' => 'required|min:5|max:200',
        'neighborhood' => 'required|min:2|max:100',
        'city' => 'required|min:2|max:100',
        'postal_code' => 'required|min:4|max:10',
        'latitude' => 'numeric',
        'longitude' => 'numeric',
    ]);
    if (!$valid) {
        Session::flash('danger', $validator->firstError());
    } else {
        try {
            $latitude = ($_POST['latitude'] ?? '') !== '' ? filter_var($_POST['latitude'], FILTER_VALIDATE_FLOAT) : null;
            $longitude = ($_POST['longitude'] ?? '') !== '' ? filter_var($_POST['longitude'], FILTER_VALIDATE_FLOAT) : null;
            if (($latitude === null) !== ($longitude === null) || $latitude === false || $longitude === false) {
                throw new RuntimeException('Selecciona una ubicación válida en el mapa o deja ambos campos vacíos.');
            }
            if ($latitude !== null && ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180)) {
                throw new RuntimeException('Las coordenadas del mapa están fuera del rango permitido.');
            }
            $coordinateSource = in_array(($_POST['coordinates_source'] ?? 'manual'), ['manual', 'browser_gps'], true) ? (string)$_POST['coordinates_source'] : 'manual';
            $stmt = $pdo->prepare("INSERT INTO customer_addresses (
                user_id, label, street_address, interior_number, neighborhood, city, state, postal_code,
                latitude, longitude, coordinates_source, coordinates_is_approximate, reference_notes
            ) VALUES (
                :uid, :label, :street, :interior, :neighborhood, :city, :state, :postal,
                :latitude, :longitude, :source, 0, :ref
            )");
            $stmt->execute([
                'uid' => $userId,
                'label' => trim($_POST['label']),
                'street' => trim($_POST['street_address']),
                'interior' => trim($_POST['interior_number'] ?? ''),
                'neighborhood' => trim($_POST['neighborhood']),
                'city' => trim($_POST['city']),
                'state' => trim($_POST['state'] ?? 'Ciudad de México'),
                'postal' => trim($_POST['postal_code']),
                'latitude' => $latitude,
                'longitude' => $longitude,
                'source' => $latitude !== null ? $coordinateSource : 'manual',
                'ref' => trim($_POST['reference_notes'] ?? ''),
            ]);
            Session::flash('success', 'Dirección de servicio guardada correctamente.');
            Url::redirect('client/profile.php');
        } catch (Throwable $e) {
            error_log('Fixer address create: ' . $e->getMessage());
            Session::flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'No se pudo guardar la dirección.');
        }
    }
}

$stmtAddr = $pdo->prepare("SELECT * FROM customer_addresses WHERE user_id = :uid ORDER BY is_default DESC, id DESC");
$stmtAddr->execute(['uid' => $userId]);
$addresses = $stmtAddr->fetchAll();

$services = require __DIR__ . '/../../config/services.php';
View::render('client.profile', [
    'title' => 'Mi Perfil — Fixer',
    'user' => $user,
    'addresses' => $addresses,
    'maps' => $services['maps'] ?? [],
], 'dashboard');
