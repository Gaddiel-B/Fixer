<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\{Session, Url, View, Database};
use App\Middleware\{RoleMiddleware, CsrfMiddleware};
use App\Models\{TechnicianProfile, ServiceCategory};

RoleMiddleware::handle('tecnico');
$user = Session::user();
$profile = TechnicianProfile::findByUserId((int)$user['id']);
if (!$profile) { http_response_code(409); exit('Perfil técnico no configurado.'); }
$technicianId = (int)$profile['id'];
$pdo = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CsrfMiddleware::handle();
    try {
        $bio = trim((string)($_POST['bio'] ?? ''));
        $yearsRaw = filter_var($_POST['years_experience'] ?? 0, FILTER_VALIDATE_INT);
        $priceRaw = filter_var($_POST['base_price_estimate'] ?? 0, FILTER_VALIDATE_FLOAT);
        if ($yearsRaw === false || $yearsRaw < 0 || $yearsRaw > 60) throw new RuntimeException('Los años de experiencia deben estar entre 0 y 60.');
        if ($priceRaw === false || $priceRaw < 0 || $priceRaw > 1000000) throw new RuntimeException('Indica un precio base válido entre $0 y $1,000,000 MXN.');
        if ((function_exists('mb_strlen') ? mb_strlen($bio, 'UTF-8') : strlen($bio)) > 3000) throw new RuntimeException('La descripción no puede superar 3,000 caracteres.');

        $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['category_ids'] ?? [])), static fn($id) => $id > 0)));
        $availabilityInput = (array)($_POST['availability'] ?? []);
        $days = [];
        for ($day = 1; $day <= 7; $day++) {
            $row = (array)($availabilityInput[$day] ?? []);
            if (empty($row['enabled'])) continue;
            $start = (string)($row['start'] ?? '');
            $end = (string)($row['end'] ?? '');
            if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $start) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $end) || $start >= $end) {
                throw new RuntimeException('Revisa el horario del día ' . $day . ': la hora final debe ser posterior a la inicial.');
            }
            $days[$day] = [$start, $end];
        }

        $pdo->beginTransaction();
        $pdo->prepare("UPDATE technician_profiles SET bio = :bio, years_experience = :years, base_price_estimate = :price WHERE id = :id")
            ->execute(['bio'=>$bio, 'years'=>$yearsRaw, 'price'=>$priceRaw, 'id'=>$technicianId]);
        $pdo->prepare("DELETE FROM technician_services WHERE technician_id = :id")->execute(['id'=>$technicianId]);
        $insertCategory = $pdo->prepare("INSERT INTO technician_services (technician_id, category_id) SELECT :tid, id FROM service_categories WHERE id = :cid AND is_active = 1");
        foreach ($ids as $categoryId) $insertCategory->execute(['tid'=>$technicianId, 'cid'=>$categoryId]);

        $pdo->prepare("DELETE FROM technician_availability WHERE technician_id = :id")->execute(['id'=>$technicianId]);
        $insertAvailability = $pdo->prepare("INSERT INTO technician_availability (technician_id, day_of_week, start_time, end_time, is_active) VALUES (:tid, :day, :start, :end, 1)");
        foreach ($days as $day => [$start, $end]) $insertAvailability->execute(['tid'=>$technicianId, 'day'=>$day, 'start'=>$start . ':00', 'end'=>$end . ':00']);
        $pdo->commit();
        Session::flash('success', 'Perfil profesional, especialidades y disponibilidad actualizados.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Fixer technician profile: ' . $e->getMessage());
        Session::flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'No se pudo guardar el perfil profesional.');
    }
    Url::redirect('technician/profile.php');
}

$categories = ServiceCategory::allActive();
$selected = array_map('intval', array_column($profile['categories'], 'id'));
$availability = [];
foreach ($profile['availability'] ?? [] as $slot) $availability[(int)$slot['day_of_week']] = $slot;
View::render('technician.profile', [
    'title' => 'Mi Perfil Profesional — Fixer', 'profile' => $profile,
    'categories' => $categories, 'selected' => $selected, 'availability' => $availability,
], 'dashboard');
