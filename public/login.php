<?php
require_once __DIR__ . '/../app/bootstrap.php';

use App\Helpers\Session;
use App\Helpers\Url;
use App\Helpers\View;
use App\Middleware\CsrfMiddleware;
use App\Services\AuthService;

// Redirect if already logged in
if (Session::check()) {
    $role = Session::role();
    if ($role === 'cliente') Url::redirect('client/dashboard.php');
    if ($role === 'tecnico') Url::redirect('technician/dashboard.php');
    if ($role === 'admin') Url::redirect('admin/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CsrfMiddleware::handle();

    $email = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        Session::flash('danger', 'Por favor ingresa tu correo y contraseña.');
    } else {
        if (AuthService::attempt($email, $password)) {
            $user = Session::user();
            Session::flash('success', "¡Bienvenido de nuevo, {$user['first_name']}!");
            
            // Redirect to a safe local intended URL when possible.
            $intended = (string)Session::get('intended_url', '');
            Session::remove('intended_url');
            if ($intended !== '' && str_starts_with($intended, '/') && !str_starts_with($intended, '//') && !str_contains($intended, "\r") && !str_contains($intended, "\n")) {
                header('Location: ' . $intended);
                exit;
            }
            // Redirect based on role
            if ($user['role'] === 'cliente') {
                Url::redirect('client/dashboard.php');
            } elseif ($user['role'] === 'tecnico') {
                Url::redirect('technician/dashboard.php');
            } elseif ($user['role'] === 'admin') {
                Url::redirect('admin/dashboard.php');
            }
        } else {
            Session::flash('danger', 'Credenciales inválidas. Verifica tu correo y contraseña.');
        }
    }
}

View::render('auth.login', ['title' => 'Iniciar Sesión — Fixer'], 'auth');
