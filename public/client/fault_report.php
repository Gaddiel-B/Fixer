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
use App\Models\FaultReport;
use App\Helpers\Database;

RoleMiddleware::handle('cliente');
$user = Session::user();
$userId = (int)$user['id'];
$pdo = Database::getConnection();

$equipments = Equipment::allByUser($userId);
$categories = ServiceCategory::allActive();

// Fetch customer addresses
$stmtAddr = $pdo->prepare("SELECT * FROM customer_addresses WHERE user_id = :uid ORDER BY is_default DESC, id DESC");
$stmtAddr->execute(['uid' => $userId]);
$addresses = $stmtAddr->fetchAll();

$selectedEquipmentId = $_GET['equipment_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CsrfMiddleware::handle();

    $validator = new Validator();
    $isValid = $validator->validate($_POST, [
        'equipment_id' => 'required|integer',
        'category_id' => 'required|integer',
        'title' => 'required|min:4|max:150',
        'description' => 'required|min:10',
        'urgency_level' => 'required|in:low,medium,high,urgent',
        'address_id' => 'required|integer'
    ]);

    if (!$isValid) {
        Session::flash('danger', $validator->firstError());
    } else {
        try {
            // Validate that address and equipment belong to the current customer before accepting uploads.
            $addressCheck = $pdo->prepare("SELECT COUNT(*) FROM customer_addresses WHERE id = :aid AND user_id = :uid");
            $addressCheck->execute(['aid' => (int)$_POST['address_id'], 'uid' => $userId]);
            if ((int)$addressCheck->fetchColumn() !== 1) {
                throw new \RuntimeException('La dirección seleccionada no pertenece a tu cuenta.');
            }
            $equipmentCheck = $pdo->prepare("SELECT COUNT(*) FROM equipment WHERE id = :eid AND user_id = :uid AND is_archived = 0");
            $equipmentCheck->execute(['eid' => (int)$_POST['equipment_id'], 'uid' => $userId]);
            if ((int)$equipmentCheck->fetchColumn() !== 1) {
                throw new \RuntimeException('Selecciona un equipo activo de tu inventario. Si aún no lo registras, usa el enlace para agregarlo.');
            }
            // Handle optional photo uploads securely outside public webroot
            $photoUrls = [];
            if (!empty($_FILES['photos']['name'][0])) {
                if (count(array_filter($_FILES['photos']['name'])) > 5) throw new \RuntimeException('Puedes adjuntar un máximo de 5 fotografías.');
                $uploadDir = __DIR__ . '/../../storage/uploads/fault-reports/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
                $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];

                foreach ($_FILES['photos']['name'] as $idx => $origName) {
                    if ($_FILES['photos']['error'][$idx] === UPLOAD_ERR_OK) {
                        $tmpPath = $_FILES['photos']['tmp_name'][$idx];
                        $size = $_FILES['photos']['size'][$idx];

                        // Check size (max 5MB)
                        if ($size > 5 * 1024 * 1024) continue;

                        // Check real MIME
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mime = finfo_file($finfo, $tmpPath);
                        finfo_close($finfo);

                        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

                        if (in_array($mime, $allowedMimes, true) && in_array($ext, $allowedExts, true)) {
                            $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
                            $targetPath = $uploadDir . $safeName;
                            if (move_uploaded_file($tmpPath, $targetPath)) {
                                $photoUrls[] = $safeName;
                            }
                        }
                    }
                }
            }

            $reportData = $_POST;
            $reportData['user_id'] = $userId;
            $reportData['photo_urls'] = $photoUrls;

            $result = FaultReport::createWithRequest($reportData);

            // Auto-invite matching technicians for this category
            $catId = (int)$_POST['category_id'];
            $stmtTechs = $pdo->prepare("
                SELECT technician_id FROM technician_services ts
                JOIN technician_profiles tp ON ts.technician_id = tp.id
                WHERE ts.category_id = :cid AND tp.verification_status = 'approved'
                LIMIT 5
            ");
            $stmtTechs->execute(['cid' => $catId]);
            $techs = $stmtTechs->fetchAll();

            $stmtInvite = $pdo->prepare("INSERT IGNORE INTO service_request_technicians (request_id, technician_id, status) VALUES (?, ?, 'invited')");
            foreach ($techs as $t) {
                $stmtInvite->execute([$result['service_request_id'], $t['technician_id']]);
            }

            $prioritySuffix = '';
            try {
                $urgEval = \App\Services\UrgencyClassificationService::classifyAndPersistFaultReport((int)$result['fault_report_id'], true);
                if (!empty($urgEval['prediction']['priority_label'])) {
                    $lbl = $urgEval['prediction']['priority_label'];
                    $prioritySuffix = " Prioridad asignada automáticamente: {$lbl}" . ($lbl === 'Alta' ? ' (alerta inmediata activada).' : '.');
                }
            } catch (\Throwable $urgErr) {
                error_log('Fixer PyTorch urgency hook notice: ' . $urgErr->getMessage());
            }

            Session::flash('success', "¡Reporte publicado con éxito! Folio de Solicitud: {$result['request_folio']}.{$prioritySuffix} Los técnicos disponibles recibirán tu requerimiento.");
            Url::redirect('client/request_detail.php?id=' . $result['service_request_id']);
        } catch (\Exception $e) {
            Session::flash('danger', 'Error al procesar el reporte: ' . $e->getMessage());
        }
    }
}

View::render('client.fault_report', [
    'title' => 'Reportar una Falla — Fixer',
    'equipments' => $equipments,
    'categories' => $categories,
    'addresses' => $addresses,
    'selectedEquipmentId' => $selectedEquipmentId
], 'dashboard');
