<?php
require_once __DIR__ . '/../../app/bootstrap.php';
use App\Helpers\Database;
use App\Helpers\Session;
use App\Helpers\Url;
if (!Session::check()) { http_response_code(401); exit('No autorizado'); }
$name = basename((string)($_GET['file'] ?? ''));
if (!preg_match('/^[a-f0-9]{32}\\.(jpg|jpeg|png|webp)$/i', $name)) { http_response_code(404); exit('No encontrado'); }
$pdo = Database::getConnection();
$uid = (int)Session::id(); $role = Session::role();
$stmt = $pdo->prepare("SELECT fr.user_id, fr.photo_urls, sr.id AS request_id FROM fault_reports fr LEFT JOIN service_requests sr ON sr.fault_report_id = fr.id WHERE fr.photo_urls LIKE :needle LIMIT 1");
$stmt->execute(['needle' => '%'.$name.'%']);
$row = $stmt->fetch();
if (!$row) { http_response_code(404); exit('No encontrado'); }
$allowed = ($role === 'admin' || (int)$row['user_id'] === $uid);
if (!$allowed && $role === 'tecnico') {
    $tp = $pdo->prepare("SELECT id FROM technician_profiles WHERE user_id = :uid LIMIT 1"); $tp->execute(['uid'=>$uid]); $tid=(int)$tp->fetchColumn();
    $check = $pdo->prepare("SELECT 1 FROM service_request_technicians WHERE request_id = :rid AND technician_id = :tid UNION SELECT 1 FROM service_quotes WHERE request_id = :rid2 AND technician_id = :tid2 LIMIT 1");
    $check->execute(['rid'=>$row['request_id'],'tid'=>$tid,'rid2'=>$row['request_id'],'tid2'=>$tid]); $allowed=(bool)$check->fetchColumn();
}
if (!$allowed) { http_response_code(403); exit('Acceso denegado'); }
$path = __DIR__ . '/../../storage/uploads/fault-reports/' . $name;
if (!is_file($path)) { http_response_code(404); exit('No encontrado'); }
$finfo = new finfo(FILEINFO_MIME_TYPE); $mime = $finfo->file($path);
if (!in_array($mime, ['image/jpeg','image/png','image/webp'], true)) { http_response_code(415); exit('Tipo no permitido'); }
header('Content-Type: '.$mime); header('Content-Length: '.filesize($path)); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, max-age=300'); readfile($path);
