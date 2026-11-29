<?php
use App\Helpers\Csrf;
use App\Helpers\Url;
?>
<h4 class="fw-bold text-center mb-1">Crea tu Cuenta</h4>
<p class="text-muted small text-center mb-4">Regístrate como cliente para solicitar servicios y cuidar tus equipos</p>

<form method="POST" action="<?= Url::public('register.php') ?>">
    <?= Csrf::field() ?>

    <div class="row g-2 mb-3">
        <div class="col-6">
            <label for="first_name" class="form-label small fw-semibold">Nombre(s)</label>
            <input type="text" class="form-control" id="first_name" name="first_name" value="<?= htmlspecialchars($_POST['first_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Carlos" required>
        </div>
        <div class="col-6">
            <label for="last_name" class="form-label small fw-semibold">Apellidos</label>
            <input type="text" class="form-control" id="last_name" name="last_name" value="<?= htmlspecialchars($_POST['last_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Mendoza" required>
        </div>
    </div>

    <div class="mb-3">
        <label for="email" class="form-label small fw-semibold">Correo Electrónico</label>
        <div class="input-group">
            <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-muted"></i></span>
            <input type="email" class="form-control border-start-0" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="carlos@ejemplo.com" required>
        </div>
    </div>

    <div class="mb-3">
        <label for="phone" class="form-label small fw-semibold">Teléfono de Contacto</label>
        <div class="input-group">
            <span class="input-group-text bg-light border-end-0"><i class="bi bi-telephone text-muted"></i></span>
            <input type="tel" class="form-control border-start-0" id="phone" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="55 1234 5678">
        </div>
    </div>

    <div class="mb-4">
        <label for="password" class="form-label small fw-semibold">Contraseña</label>
        <div class="input-group">
            <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
            <input type="password" class="form-control border-start-0" id="password" name="password" placeholder="Mínimo 8 caracteres" minlength="8" required>
        </div>
    </div>

    <button type="submit" class="btn btn-fixer-primary w-100 py-2 mb-3">
        Crear Cuenta de Cliente <i class="bi bi-person-check ms-1"></i>
    </button>
</form>

<div class="text-center pt-2 border-top">
    <p class="small text-muted mb-0">¿Ya tienes cuenta? <a href="<?= Url::public('login.php') ?>" class="text-primary fw-semibold text-decoration-none">Inicia sesión</a></p>
</div>
