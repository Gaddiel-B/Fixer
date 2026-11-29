<?php
require_once __DIR__ . '/../../app/bootstrap.php';
use App\Helpers\{Session, View, Database};
use App\Middleware\RoleMiddleware;
use App\Models\TechnicianProfile;
RoleMiddleware::handle('tecnico');
$user = Session::user();
$profile = TechnicianProfile::findByUserId((int)$user['id']);
if (!$profile) { http_response_code(409); exit('Perfil técnico no configurado.'); }
$tid = (int)$profile['id'];
$pdo = Database::getConnection();
$stmt = $pdo->prepare("SELECT COUNT(*) AS completed_count, COALESCE(SUM(sq.amount),0) AS total_estimated,
    COALESCE(SUM(CASE WHEN YEAR(a.scheduled_date)=YEAR(CURDATE()) AND MONTH(a.scheduled_date)=MONTH(CURDATE()) THEN sq.amount ELSE 0 END),0) AS month_estimated,
    COALESCE(AVG(sq.amount),0) AS average_ticket
    FROM appointments a JOIN service_quotes sq ON sq.id=a.quote_id
    WHERE a.technician_id=:tid AND a.status='completed'");
$stmt->execute(['tid'=>$tid]);
$totals = $stmt->fetch() ?: ['completed_count'=>0,'total_estimated'=>0,'month_estimated'=>0,'average_ticket'=>0];
$stmt = $pdo->prepare("SELECT a.folio, a.scheduled_date, a.updated_at, cu.first_name, cu.last_name,
    fr.title AS service_title, sc.name AS category_name, sq.amount
    FROM appointments a JOIN service_quotes sq ON sq.id=a.quote_id
    JOIN users cu ON cu.id=a.customer_id
    JOIN service_requests sr ON sr.id=a.request_id
    JOIN fault_reports fr ON fr.id=sr.fault_report_id
    JOIN service_categories sc ON sc.id=fr.category_id
    WHERE a.technician_id=:tid AND a.status='completed'
    ORDER BY a.scheduled_date DESC, a.id DESC LIMIT 50");
$stmt->execute(['tid'=>$tid]);
$completed = $stmt->fetchAll();
$stmt = $pdo->prepare("SELECT DATE_FORMAT(a.scheduled_date,'%Y-%m') AS month_key, COALESCE(SUM(sq.amount),0) AS total
    FROM appointments a JOIN service_quotes sq ON sq.id=a.quote_id
    WHERE a.technician_id=:tid AND a.status='completed' AND a.scheduled_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
    GROUP BY DATE_FORMAT(a.scheduled_date,'%Y-%m') ORDER BY month_key ASC");
$stmt->execute(['tid'=>$tid]);
$monthlyRows=$stmt->fetchAll(); $monthly=[]; foreach($monthlyRows as $row) $monthly[$row['month_key']] = (float)$row['total'];
$chartLabels=[]; $chartValues=[]; for($i=5;$i>=0;$i--){$key=date('Y-m',strtotime('-'.$i.' months'));$chartLabels[]=date('M Y',strtotime($key.'-01'));$chartValues[]=$monthly[$key]??0;}
View::render('technician.earnings',['title'=>'Ingresos estimados — Fixer','totals'=>$totals,'completed'=>$completed,'chartLabels'=>$chartLabels,'chartValues'=>$chartValues],'dashboard');
