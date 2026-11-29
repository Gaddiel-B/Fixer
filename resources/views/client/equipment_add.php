<?php
use App\Helpers\Csrf;
use App\Helpers\Url;
?>
<div class="row justify-content-center">
    <div class="col-xl-9 col-lg-10">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <span class="text-uppercase text-primary fw-bold small">Mi inventario</span>
                <h1 class="h3 fw-bold mb-1">Agregar equipo</h1>
                <p class="text-muted mb-0">Registra la información de identificación y el plan de mantenimiento de tu equipo.</p>
            </div>
            <a href="<?= ($returnTo ?? 'inventory') === 'fault-report' ? Url::public('client/fault_report.php') : Url::public('client/equipment.php') ?>" class="btn btn-fixer-outline"><i class="bi bi-arrow-left me-1"></i> <?= ($returnTo ?? 'inventory') === 'fault-report' ? 'Volver al reporte' : 'Volver a mis equipos' ?></a>
        </div>

        <div class="card fixer-card p-4 p-lg-5">
            <form method="POST" action="<?= Url::public('client/equipment_add.php') ?>" id="equipmentForm">
                <?= Csrf::field() ?>
                <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo ?? 'inventory', ENT_QUOTES, 'UTF-8') ?>">

                <section class="equipment-form-section mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="fixer-step-number">1</span>
                        <div><h2 class="h5 fw-bold mb-0">Identificación del equipo</h2><p class="small text-muted mb-0">Estos datos aparecerán en los títulos de tus equipos y solicitudes.</p></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label fw-semibold">Nombre del equipo *</label>
                            <input type="text" class="form-control" id="name" name="name" maxlength="100" required value="<?= htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Ej. Laptop de trabajo">
                            <div class="form-text">Escribe un nombre fácil de reconocer; la marca y el modelo se capturan por separado.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="category_id" class="form-label fw-semibold">Tipo de equipo *</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Selecciona el tipo</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int)$cat['id'] ?>" <?= (isset($_POST['category_id']) && (int)$_POST['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>><?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="brand" class="form-label fw-semibold">Marca *</label>
                            <input type="text" class="form-control" id="brand" name="brand" maxlength="80" required value="<?= htmlspecialchars($_POST['brand'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Ej. Dell">
                        </div>
                        <div class="col-md-6">
                            <label for="model" class="form-label fw-semibold">Modelo *</label>
                            <input type="text" class="form-control" id="model" name="model" maxlength="80" required value="<?= htmlspecialchars($_POST['model'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Ej. XPS 15 9520">
                        </div>
                        <div class="col-md-6">
                            <label for="serial_number" class="form-label fw-semibold">Número de serie</label>
                            <input type="text" class="form-control font-monospace" id="serial_number" name="serial_number" maxlength="100" value="<?= htmlspecialchars($_POST['serial_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Ej. SN-123456789">
                            <div class="form-text">Opcional. Lo puedes encontrar en la etiqueta del fabricante.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="purchase_date" class="form-label fw-semibold">Fecha de adquisición</label>
                            <input type="date" class="form-control" id="purchase_date" name="purchase_date" max="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($_POST['purchase_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                </section>

                <hr class="my-4">
                <section class="equipment-form-section mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="fixer-step-number">2</span>
                        <div><h2 class="h5 fw-bold mb-0">Programa de mantenimiento</h2><p class="small text-muted mb-0">Define el último servicio y cada cuántos días debe revisarse.</p></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="last_maintenance_date" class="form-label fw-semibold">Último mantenimiento</label>
                            <input type="date" class="form-control" id="last_maintenance_date" name="last_maintenance_date" max="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($_POST['last_maintenance_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <div class="form-text">Si nunca ha recibido mantenimiento, deja este campo vacío.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="maintenance_frequency_days" class="form-label fw-semibold">Frecuencia de mantenimiento (días) *</label>
                            <input type="number" class="form-control" id="maintenance_frequency_days" name="maintenance_frequency_days" min="1" max="1095" required value="<?= htmlspecialchars($_POST['maintenance_frequency_days'] ?? '90', ENT_QUOTES, 'UTF-8') ?>">
                            <div class="form-text">Ejemplos: 30 mensual, 90 trimestral, 180 semestral, 365 anual.</div>
                        </div>
                        <div class="col-12">
                            <div class="equipment-preview-panel p-3 rounded-3 border">
                                <div class="d-flex flex-wrap justify-content-between gap-3 align-items-center">
                                    <div>
                                        <span class="small text-muted d-block">Vista previa del nombre</span>
                                        <strong id="equipmentTitlePreview" class="preview-title">Nombre del equipo · Marca Modelo</strong>
                                        <span class="small text-muted d-block" id="equipmentTypePreview">Tipo sin seleccionar</span>
                                    </div>
                                    <div class="text-md-end">
                                        <span class="small text-muted d-block">Próximo mantenimiento estimado</span>
                                        <strong id="next_maintenance_preview" class="text-primary">Sin fecha registrada</strong>
                                    </div>
                                </div>
                                <div class="small text-muted mt-2">La fecha se calcula sumando la frecuencia al último mantenimiento. Si no existe una fecha previa, Fixer no inventará una fecha.</div>
                            </div>
                        </div>
                    </div>
                </section>

                <hr class="my-4">
                <section>
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="fixer-step-number">3</span>
                        <div><h2 class="h5 fw-bold mb-0">Información adicional</h2><p class="small text-muted mb-0">Añade notas que ayuden a recordar cuidados y particularidades.</p></div>
                    </div>
                    <label for="notes" class="form-label fw-semibold">Notas y observaciones</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3" maxlength="3000" placeholder="Ubicación del equipo, síntomas conocidos, refacciones utilizadas o recomendaciones..."><?= htmlspecialchars($_POST['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </section>

                <div class="d-flex flex-wrap justify-content-end gap-2 mt-4 pt-4 border-top">
                    <a href="<?= ($returnTo ?? 'inventory') === 'fault-report' ? Url::public('client/fault_report.php') : Url::public('client/equipment.php') ?>" class="btn btn-fixer-outline">Cancelar</a>
                    <button type="submit" class="btn btn-fixer-primary px-4"><i class="bi bi-save me-1"></i> Guardar equipo</button>
                </div>
            </form>
        </div>
        <div class="alert alert-info border-0 mt-3 small"><i class="bi bi-info-circle me-1"></i> Puedes editar estos datos después. El historial de mantenimiento se conserva aunque actualices la ficha del equipo.</div>
    </div>
</div>
<script>
(() => {
    const name = document.getElementById('name');
    const brand = document.getElementById('brand');
    const model = document.getElementById('model');
    const category = document.getElementById('category_id');
    const lastDate = document.getElementById('last_maintenance_date');
    const frequency = document.getElementById('maintenance_frequency_days');
    const titlePreview = document.getElementById('equipmentTitlePreview');
    const typePreview = document.getElementById('equipmentTypePreview');
    const nextPreview = document.getElementById('next_maintenance_preview');
    const formatDate = value => new Intl.DateTimeFormat('es-MX', {day:'2-digit',month:'long',year:'numeric',timeZone:'UTC'}).format(new Date(value + 'T00:00:00Z'));
    function refresh() {
        const parts = [name.value.trim() || 'Nombre del equipo', [brand.value.trim(), model.value.trim()].filter(Boolean).join(' ') || 'Marca Modelo'];
        titlePreview.textContent = parts.join(' · ');
        typePreview.textContent = category.selectedOptions[0]?.text || 'Tipo sin seleccionar';
        const freq = Number.parseInt(frequency.value, 10);
        if (!lastDate.value || !Number.isInteger(freq) || freq < 1) { nextPreview.textContent = 'Sin fecha registrada'; return; }
        const date = new Date(lastDate.value + 'T00:00:00Z');
        date.setUTCDate(date.getUTCDate() + freq);
        nextPreview.textContent = formatDate(date.toISOString().slice(0,10));
    }
    [name,brand,model,category,lastDate,frequency].forEach(el => el.addEventListener('input', refresh));
    refresh();
})();
</script>
