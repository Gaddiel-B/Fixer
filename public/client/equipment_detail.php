<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\Session;
use App\Helpers\Url;
use App\Helpers\View;
use App\Helpers\Validator;
use App\Middleware\RoleMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\Equipment;
use App\Models\MaintenanceRecord;

RoleMiddleware::handle('cliente');
$user = Session::user();
$userId = (int)$user['id'];
$equipmentId = (int)($_GET['id'] ?? 0);

$equipment = Equipment::findByIdAndUser($equipmentId, $userId);
if (!$equipment) {
    Session::flash('danger', 'El equipo solicitado no existe o no pertenece a tu cuenta.');
    Url::redirect('client/equipment.php');
}

// Process new maintenance event registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_maintenance') {
    CsrfMiddleware::handle();

    $validator = new Validator();
    $isValid = $validator->validate($_POST, [
        'maintenance_type' => 'required|in:preventive,corrective',
        'maintenance_date' => 'required|date',
        'cost' => 'required|numeric|min:0',
        'performed_by' => 'required|min:2|max:150',
        'description' => 'required|min:5'
    ]);

    if (!$isValid) {
        Session::flash('danger', $validator->firstError());
    } else {
        try {
            $data = $_POST;
            $data['equipment_id'] = $equipmentId;
            MaintenanceRecord::createWithEquipmentUpdate($data);

            Session::flash('success', 'Mantenimiento registrado e historial actualizado correctamente.');
            Url::redirect('client/equipment_detail.php?id=' . $equipmentId);
        } catch (\Exception $e) {
            Session::flash('danger', 'Error al guardar el mantenimiento: ' . $e->getMessage());
        }
    }
}

$maintenanceRecords = MaintenanceRecord::getByEquipment($equipmentId);

View::render('client.equipment_detail', [
    'title' => Equipment::displayTitle($equipment) . ' — Detalle de Equipo',
    'equipment' => $equipment,
    'maintenanceRecords' => $maintenanceRecords
], 'dashboard');
