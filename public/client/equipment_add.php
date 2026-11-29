<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\Session;
use App\Helpers\Url;
use App\Helpers\View;
use App\Helpers\Validator;
use App\Middleware\RoleMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\Equipment;
use App\Models\ServiceCategory;

RoleMiddleware::handle('cliente');
$user = Session::user();
$userId = (int)$user['id'];
$categories = ServiceCategory::allActive();
$returnTo = (string)($_POST['return_to'] ?? $_GET['return_to'] ?? 'inventory');
if (!in_array($returnTo, ['inventory', 'fault-report'], true)) $returnTo = 'inventory';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CsrfMiddleware::handle();

    $validator = new Validator();
    $isValid = $validator->validate($_POST, [
        'name' => 'required|min:2|max:100',
        'category_id' => 'required|integer',
        'brand' => 'required|min:2|max:80',
        'model' => 'required|min:1|max:80',
        'maintenance_frequency_days' => 'required|integer|min:1|max:1095',
        'serial_number' => 'max:100',
        'purchase_date' => 'date',
        'last_maintenance_date' => 'date',
        'notes' => 'max:3000'
    ]);

    if (!$isValid) {
        Session::flash('danger', $validator->firstError());
    } else {
        try {
            $category = ServiceCategory::findById((int)$_POST['category_id']);
            if (!$category || (int)$category['is_active'] !== 1) {
                throw new \RuntimeException('Selecciona un tipo de equipo válido.');
            }
            $today = date('Y-m-d');
            foreach (['purchase_date' => 'fecha de adquisición', 'last_maintenance_date' => 'último mantenimiento'] as $field => $label) {
                if (!empty($_POST[$field]) && $_POST[$field] > $today) {
                    throw new \RuntimeException('La ' . $label . ' no puede ser futura.');
                }
            }
            $data = $_POST;
            $data['user_id'] = $userId;
            $equipmentId = Equipment::create($data);

            Session::flash('success', 'Equipo registrado exitosamente en tu inventario.');
            if ($returnTo === 'fault-report') {
                Url::redirect('client/fault_report.php?equipment_id=' . $equipmentId);
            }
            Url::redirect('client/equipment_detail.php?id=' . $equipmentId);
        } catch (\Throwable $e) {
            error_log('Fixer equipment create: ' . $e->getMessage());
            Session::flash('danger', $e instanceof \RuntimeException ? $e->getMessage() : 'No se pudo guardar el equipo. Revisa la conexión y los campos e inténtalo nuevamente.');
        }
    }
}

View::render('client.equipment_add', [
    'title' => 'Registrar Equipo — Fixer',
    'categories' => $categories,
    'returnTo' => $returnTo
], 'dashboard');
