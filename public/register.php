<?php
require_once __DIR__ . '/../app/bootstrap.php';

use App\Helpers\Session;
use App\Helpers\Url;
use App\Helpers\View;
use App\Helpers\Validator;
use App\Middleware\CsrfMiddleware;
use App\Services\AuthService;

if (Session::check()) {
    Url::redirect('client/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CsrfMiddleware::handle();

    $validator = new Validator();
    $isValid = $validator->validate($_POST, [
        'first_name' => 'required|min:2|max:80',
        'last_name' => 'required|min:2|max:80',
        'email' => 'required|email|max:120',
        'password' => 'required|min:8'
    ]);

    if (!$isValid) {
        Session::flash('danger', $validator->firstError());
    } else {
        try {
            AuthService::registerClient($_POST);
            // Auto login
            AuthService::attempt($_POST['email'], $_POST['password']);
            Session::flash('success', '¡Tu cuenta ha sido creada exitosamente! Bienvenido a Fixer.');
            Url::redirect('client/dashboard.php');
        } catch (\InvalidArgumentException $e) {
            Session::flash('danger', $e->getMessage());
        } catch (\Exception $e) {
            Session::flash('danger', 'Ocurrió un error al crear la cuenta. Inténtelo más tarde.');
        }
    }
}

View::render('auth.register', ['title' => 'Crear Cuenta — Fixer'], 'auth');
