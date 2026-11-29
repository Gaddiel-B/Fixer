<?php
use App\Helpers\Csrf;
use App\Helpers\Url;
?>
<h4 class="fw-bold text-center mb-1">Iniciar Sesión</h4>
<p class="text-muted small text-center mb-4">Ingresa con tus credenciales de Fixer</p>

<form method="POST" action="<?= Url::public('login.php') ?>">
    <?= Csrf::field() ?>

    <div class="mb-3">
        <label for="email" class="form-label small fw-semibold">Correo Electrónico</label>
        <div class="input-group">
            <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-muted"></i></span>
            <input type="email" class="form-control border-start-0" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="ejemplo@fixer.demo" required autofocus>
        </div>
    </div>

    <div class="mb-4">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <label for="password" class="form-label small fw-semibold mb-0">Contraseña</label>
        </div>
        <div class="input-group">
            <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
            <input type="password" class="form-control border-start-0" id="password" name="password" placeholder="••••••••" required>
        </div>
    </div>

    <button type="submit" class="btn btn-fixer-primary w-100 py-2 mb-3">
        Ingresar a Fixer <i class="bi bi-arrow-right ms-1"></i>
    </button>
</form>

<div class="text-center pt-2 border-top">
    <p class="small text-muted mb-0">¿No tienes cuenta? <a href="<?= Url::public('register.php') ?>" class="text-primary fw-semibold text-decoration-none">Regístrate como cliente</a></p>
</div>
