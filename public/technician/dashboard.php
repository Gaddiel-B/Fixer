<?php
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Helpers\{Session, View, Database};
use App\Middleware\RoleMiddleware;
use App\Models\{TechnicianProfile, ServiceRequest, Appointment, TechnicianAiSummary};

RoleMiddleware::handle('tecnico');
$user = Session::user();

$profile = TechnicianProfile::findByUserId((int)$user['id']);

if (!$profile) {
    http_response_code(409);
    echo 'Tu cuenta aún no tiene un perfil técnico. Contacta al administrador.';
    exit;
}

$technicianId = (int)$profile['id'];

$requests = ServiceRequest::allAvailableForTechnician($technicianId);
$appointments = Appointment::allByTechnician($technicianId);
$pdo = Database::getConnection();

// Estadísticas de citas e ingresos
$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_appointments,
        SUM(
            CASE
                WHEN a.scheduled_date = CURDATE()
                AND a.status <> 'cancelled'
                THEN 1 ELSE 0
            END
        ) AS today_appointments,
        SUM(
            CASE
                WHEN a.status IN ('confirmed','in_transit','in_progress')
                THEN 1 ELSE 0
            END
        ) AS active_appointments,
        SUM(
            CASE
                WHEN a.status = 'completed'
                THEN 1 ELSE 0
            END
        ) AS completed_total,
        SUM(
            CASE
                WHEN a.status = 'completed'
                AND YEAR(a.scheduled_date) = YEAR(CURDATE())
                AND MONTH(a.scheduled_date) = MONTH(CURDATE())
                THEN 1 ELSE 0
            END
        ) AS completed_month,
        COALESCE(
            SUM(
                CASE
                    WHEN a.status = 'completed'
                    AND YEAR(a.scheduled_date) = YEAR(CURDATE())
                    AND MONTH(a.scheduled_date) = MONTH(CURDATE())
                    THEN sq.amount ELSE 0
                END
            ), 0
        ) AS revenue_month
    FROM appointments AS a
    INNER JOIN service_quotes AS sq
        ON sq.id = a.quote_id
    WHERE a.technician_id = :tid
");

$stmt->execute(['tid' => $technicianId]);
$stats = $stmt->fetch() ?: [];

// Calificaciones del técnico
$stmt = $pdo->prepare("
    SELECT
        COALESCE(ROUND(AVG(rating), 1), 0) AS avg_rating,
        COUNT(*) AS review_count
    FROM service_reviews
    WHERE technician_id = :tid
      AND status = 'published'
");

$stmt->execute(['tid' => $technicianId]);
$rating = $stmt->fetch() ?: [
    'avg_rating' => 0,
    'review_count' => 0
];

// Invitaciones pendientes
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM service_request_technicians
    WHERE technician_id = :tid
      AND status = 'invited'
");

$stmt->execute(['tid' => $technicianId]);
$pendingInvitations = (int)$stmt->fetchColumn();

// Cotizaciones
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM service_quotes
    WHERE technician_id = :tid
");

$stmt->execute(['tid' => $technicianId]);
$totalQuotes = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM service_quotes
    WHERE technician_id = :tid
      AND status = 'accepted'
");

$stmt->execute(['tid' => $technicianId]);
$acceptedQuotes = (int)$stmt->fetchColumn();

// Actividad de los últimos siete días
$stmt = $pdo->prepare("
    SELECT
        DATE(scheduled_date) AS day,
        COUNT(*) AS total
    FROM appointments
    WHERE technician_id = :tid
      AND scheduled_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
      AND scheduled_date <= CURDATE()
      AND status <> 'cancelled'
    GROUP BY DATE(scheduled_date)
    ORDER BY day ASC
");

$stmt->execute(['tid' => $technicianId]);
$activityRows = $stmt->fetchAll();

$activityMap = [];

foreach ($activityRows as $row) {
    $activityMap[$row['day']] = (int)$row['total'];
}

$activityLabels = [];
$activityValues = [];

for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime('-' . $i . ' days'));

    $activityLabels[] = date('D d', strtotime($day));
    $activityValues[] = $activityMap[$day] ?? 0;
}

// Resumen inteligente del técnico
$summary = TechnicianAiSummary::getCurrent($technicianId);

// Próximas citas
$upcomingAppointments = array_values(
    array_filter(
        $appointments,
        static function ($appointment) {
            return in_array(
                $appointment['status'],
                ['confirmed', 'in_transit', 'in_progress'],
                true
            );
        }
    )
);

$upcomingAppointments = array_slice(
    $upcomingAppointments,
    0,
    5
);

// Porcentaje de completitud del perfil
$profileCompletion = 35;

if (!empty($profile['bio'])) {
    $profileCompletion += 20;
}

if ((int)$profile['years_experience'] > 0) {
    $profileCompletion += 15;
}

if (!empty($profile['categories'])) {
    $profileCompletion += 20;
}

if (!empty($profile['service_areas'])) {
    $profileCompletion += 10;
}

$profileCompletion = min(100, $profileCompletion);

// Renderizar panel
View::render('technician.dashboard', [
    'title' => 'Panel del Técnico — Fixer',
    'user' => $user,
    'profile' => $profile,
    'stats' => $stats,
    'rating' => $rating,
    'pendingInvitations' => $pendingInvitations,
    'totalQuotes' => $totalQuotes,
    'acceptedQuotes' => $acceptedQuotes,
    'availableCount' => count($requests),
    'summary' => $summary,
    'upcomingAppointments' => $upcomingAppointments,
    'activityLabels' => $activityLabels,
    'activityValues' => $activityValues,
    'profileCompletion' => $profileCompletion,
], 'dashboard');
