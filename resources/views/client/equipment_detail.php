<?php
use App\Helpers\Csrf;
use App\Helpers\Url;

$today = date('Y-m-d');
$nextDate = $equipment['next_maintenance_date'];

if ($nextDate === null) {
    $statusClass = 'badge bg-light text-muted border';
    $statusText = 'Sin Programar';
    $statusDesc = 'Este equipo no cuenta con fecha de último mantenimiento registrada.';
} elseif ($nextDate < $today) {
    $statusClass = 'badge bg-danger';
    $statusText = 'Mantenimiento Vencido';
    $statusDesc = 'La fecha límite de servicio expiró. Te recomendamos realizar revisión preventiva.';
} elseif ($nextDate <= date('Y-m-d', strtotime('+14 days'))) {
    $statusClass = 'badge bg-warning text-dark';
    $statusText = 'Próximo a Vencer';
    $statusDesc = 'El mantenimiento corresponde dentro de los siguientes 14 días.';
} else {
    $statusClass = 'badge bg-success';
    $statusText = 'Al Corriente';
    $statusDesc = 'Equipo en regla con mantenimiento periódico vigente.';
}
?>
<!-- Breadcrumb & Actions -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="<?= Url::public('client/equipment.php') ?>">Mis Equipos</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars(\App\Models\Equipment::displayTitle($equipment), ENT_QUOTES, 'UTF-8') ?></li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-1"><?= htmlspecialchars(\App\Models\Equipment::displayTitle($equipment), ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="text-muted mb-0">Ficha técnica · Tipo <?= htmlspecialchars($equipment['category_name'], ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-fixer-outline" href="<?= Url::public('client/equipment_edit.php?id=' . (int)$equipment['id']) ?>"><i class="bi bi-pencil-square me-1"></i> Editar ficha</a>
        <button type="button" class="btn btn-fixer-primary d-inline-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalAddMaintenance">
            <i class="bi bi-calendar-plus me-1"></i> Registrar Mantenimiento
        </button>
        <a href="<?= Url::public('client/fault_report.php?equipment_id=' . $equipment['id']) ?>" class="btn btn-outline-danger d-inline-flex align-items-center">
            <i class="bi bi-exclamation-triangle me-1"></i> Reportar Falla
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Equipment Info & Status Card -->
    <div class="col-lg-5">
        <div class="card fixer-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="badge bg-light text-dark border">
                    <i class="bi bi-cpu me-1 text-primary"></i> <?= htmlspecialchars($equipment['category_name'], ENT_QUOTES, 'UTF-8') ?>
                </span>
                <span class="<?= $statusClass ?> fs-6"><?= $statusText ?></span>
            </div>

            <div class="p-3 bg-light rounded-3 mb-4 border">
                <span class="d-block text-muted small mb-1">Estado de Salud Preventiva:</span>
                <p class="small text-dark mb-0"><?= $statusDesc ?></p>
            </div>

            <h6 class="fw-bold text-uppercase text-muted small mb-3">Ficha Técnica</h6>
            <div class="d-flex flex-column gap-2 small">
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Marca:</span>
                    <span class="fw-semibold text-dark"><?= htmlspecialchars($equipment['brand'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Modelo:</span>
                    <span class="fw-semibold text-dark"><?= htmlspecialchars($equipment['model'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Número de Serie:</span>
                    <span class="font-monospace text-dark"><?= htmlspecialchars($equipment['serial_number'] ?? 'No especificado', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Fecha de Adquisición:</span>
                    <span class="text-dark"><?= $equipment['purchase_date'] ? date('d/m/Y', strtotime($equipment['purchase_date'])) : 'No especificada' ?></span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Frecuencia Configurada:</span>
                    <span class="fw-bold text-dark">Cada <?= $equipment['maintenance_frequency_days'] ?> días</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Último Mantenimiento:</span>
                    <span class="fw-semibold text-dark"><?= $equipment['last_maintenance_date'] ? date('d/m/Y', strtotime($equipment['last_maintenance_date'])) : 'Sin registro previo' ?></span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Próximo Mantenimiento:</span>
                    <strong class="text-primary fs-6"><?= $nextDate ? date('d/m/Y', strtotime($nextDate)) : 'Pendiente' ?></strong>
                </div>
            </div>

            <?php if (!empty($equipment['notes'])): ?>
                <div class="mt-3 pt-3 border-top">
                    <span class="d-block text-muted small fw-semibold mb-1">Notas del Equipo:</span>
                    <p class="small text-secondary mb-0"><?= nl2br(htmlspecialchars($equipment['notes'], ENT_QUOTES, 'UTF-8')) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Maintenance Records History (Screen 03 from prototype) -->
    <div class="col-lg-7">
        <div class="card fixer-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">
                    <i class="bi bi-journal-check text-primary me-2"></i> Historial de Mantenimientos
                </h5>
                <span class="badge bg-light text-dark border"><?= count($maintenanceRecords) ?> registro(s)</span>
            </div>

            <?php if (empty($maintenanceRecords)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-clock-history fs-1 mb-2 d-block"></i>
                    <p class="small mb-2">No se han registrado mantenimientos para este equipo.</p>
                    <button type="button" class="btn btn-sm btn-fixer-primary" data-bs-toggle="modal" data-bs-target="#modalAddMaintenance">
                        Registrar primer mantenimiento
                    </button>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($maintenanceRecords as $mr): ?>
                        <div class="p-3 border rounded-3 bg-white">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <span class="badge <?= $mr['maintenance_type'] === 'preventive' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' ?> fw-semibold me-2">
                                        <?= $mr['maintenance_type'] === 'preventive' ? 'Preventivo' : 'Correctivo' ?>
                                    </span>
                                    <strong class="text-dark small"><?= date('d/m/Y', strtotime($mr['maintenance_date'])) ?></strong>
                                </div>
                                <span class="fw-bold text-dark">$<?= number_format($mr['cost'], 2) ?></span>
                            </div>

                            <p class="small text-secondary mb-2"><?= nl2br(htmlspecialchars($mr['description'], ENT_QUOTES, 'UTF-8')) ?></p>

                            <div class="d-flex flex-wrap gap-3 small text-muted pt-2 border-top">
                                <div><i class="bi bi-person me-1"></i> Realizado por: <strong><?= htmlspecialchars($mr['performed_by'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                                <?php if (!empty($mr['parts_replaced'])): ?>
                                    <div><i class="bi bi-tools me-1"></i> Refacciones: <?= htmlspecialchars($mr['parts_replaced'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal: Registrar Mantenimiento (Screen 02 from prototype) -->
<div class="modal fade" id="modalAddMaintenance" tabindex="-1" aria-labelledby="modalAddMaintenanceLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="modalAddMaintenanceLabel">Registrar Mantenimiento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form method="POST" action="<?= Url::public('client/equipment_detail.php?id=' . $equipment['id']) ?>">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="add_maintenance">

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tipo de Mantenimiento *</label>
                        <select name="maintenance_type" class="form-select" required>
                            <option value="preventive">Preventivo (Limpieza, ajuste, calibración periódica)</option>
                            <option value="corrective">Correctivo (Reparación de falla o cambio de refacciones)</option>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Fecha de Realización *</label>
                            <input type="date" class="form-control" name="maintenance_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Costo Total ($ MXN) *</label>
                            <input type="number" step="0.01" min="0" class="form-control" name="cost" value="0.00" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Técnico o Taller que lo realizó *</label>
                        <input type="text" class="form-control" name="performed_by" placeholder="Ej: Ana Rodríguez, Centro de Servicio Autorizado..." required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Descripción del Trabajo Realizado *</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Detalle de actividades: limpieza profunda, cambio de empaques, pruebas..." required></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Piezas o Refacciones Reemplazadas (Opcional)</label>
                        <input type="text" class="form-control" name="parts_replaced" placeholder="Ej: Capacitor 16uF, Filtro de agua, Pasta térmica...">
                    </div>

                    <div class="p-2 bg-light rounded text-muted small">
                        <i class="bi bi-info-circle me-1"></i> Al guardar, se actualizará automáticamente la fecha del último mantenimiento y el cálculo del próximo evento preventivo.
                    </div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-fixer-outline" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-fixer-primary">Guardar Registro</button>
                </div>
            </form>
        </div>
    </div>
</div>
