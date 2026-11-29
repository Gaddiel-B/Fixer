<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\{Session, Url, View, Validator};
use App\Middleware\{RoleMiddleware, CsrfMiddleware};
use App\Models\{Equipment, ServiceCategory};

RoleMiddleware::handle('cliente');
$user = Session::user();
$userId = (int)$user['id'];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$equipment = Equipment::findByIdAndUser($id, $userId);
if (!$equipment) {
    Session::flash('danger', 'El equipo no existe o no pertenece a tu cuenta.');
    Url::redirect('client/equipment.php');
}
$categories = ServiceCategory::allActive();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CsrfMiddleware::handle();
    $validator = new Validator();
    $valid = $validator->validate($_POST, [
        'name' => 'required|min:2|max:100',
        'category_id' => 'required|integer',
        'brand' => 'required|min:2|max:80',
        'model' => 'required|min:1|max:80',
        'serial_number' => 'max:100',
        'purchase_date' => 'date',
        'last_maintenance_date' => 'date',
        'maintenance_frequency_days' => 'required|integer|min:1|max:1095',
        'notes' => 'max:3000',
    ]);
    if (!$valid) {
        Session::flash('danger', $validator->firstError());
    } else {
        try {
            $category = ServiceCategory::findById((int)$_POST['category_id']);
            if (!$category || (int)$category['is_active'] !== 1) {
                throw new RuntimeException('Selecciona un tipo de equipo válido.');
            }
            foreach (['purchase_date', 'last_maintenance_date'] as $dateField) {
                if (!empty($_POST[$dateField]) && $_POST[$dateField] > date('Y-m-d')) {
                    throw new RuntimeException('Las fechas del equipo no pueden ser futuras.');
                }
            }
            $data = $_POST;
            $data['user_id'] = $userId;
            if (!Equipment::update($id, $userId, $data)) {
                throw new RuntimeException('No se realizaron cambios en la ficha del equipo.');
            }
            Session::flash('success', 'Ficha técnica actualizada correctamente.');
            Url::redirect('client/equipment_detail.php?id=' . $id);
        } catch (Throwable $e) {
            error_log('Fixer equipment update: ' . $e->getMessage());
            Session::flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'No se pudo actualizar el equipo.');
        }
    }
    $equipment = array_merge($equipment, $_POST);
}

View::render('client.equipment_edit', [
    'title' => 'Editar ' . Equipment::displayTitle($equipment) . ' — Fixer',
    'equipment' => $equipment,
    'categories' => $categories,
], 'dashboard');
