<?php
require_once __DIR__ . '/../../app/bootstrap.php';use App\Helpers\View;use App\Middleware\RoleMiddleware;use App\Models\AuditLog;RoleMiddleware::handle('admin');$logs=AuditLog::getRecent(150);View::render('admin.audit_logs',['title'=>'Bitácora de auditoría — Fixer','logs'=>$logs],'dashboard');
