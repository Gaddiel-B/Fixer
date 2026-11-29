<?php
use App\Helpers\Url;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Centro de Recordatorios y Alertas</h3>
        <p class="text-muted small mb-0">Control predictivo de fechas límite de mantenimiento para todos tus equipos</p>
    </div>
    <a href="<?= Url::public('client/equipment_add.php') ?>" class="btn btn-fixer-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Registrar Equipo
    </a>
</div>

<!-- Tabs: Vencidos / Próximos / Pendientes -->
<ul class="nav nav-pills mb-4 gap-2" id="reminderTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active rounded-pill px-4 fw-semibold" id="tab-overdue-btn" data-bs-toggle="pill" data-bs-target="#tab-overdue" type="button" role="tab">
            <i class="bi bi-exclamation-octagon-fill text-danger me-1"></i> Vencidos (<?= count($reminders['overdue']) ?>)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-4 fw-semibold" id="tab-upcoming-btn" data-bs-toggle="pill" data-bs-target="#tab-upcoming" type="button" role="tab">
            <i class="bi bi-clock-history text-warning me-1"></i> Próximos (<?= count($reminders['upcoming']) ?>)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-4 fw-semibold" id="tab-pending-btn" data-bs-toggle="pill" data-bs-target="#tab-pending" type="button" role="tab">
            <i class="bi bi-question-circle text-muted me-1"></i> Pendientes de Programar (<?= count($reminders['pending']) ?>)
        </button>
    </li>
</ul>

<div class="tab-content" id="reminderTabsContent">
    <!-- VENCIDOS -->
    <div class="tab-pane fade show active" id="tab-overdue" role="tabpanel">
        <?php if (empty($reminders['overdue'])): ?>
            <div class="card fixer-card p-5 text-center">
                <i class="bi bi-shield-check text-success fs-1 mb-2"></i>
                <h5 class="fw-bold">No tienes mantenimientos vencidos</h5>
                <p class="text-muted small mb-0">¡Excelente! Ninguno de tus equipos ha sobrepasado su fecha programada de servicio.</p>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($reminders['overdue'] as $eq): ?>
                    <div class="col-md-6">
                        <div class="card p-3 border-danger fixer-card bg-white">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge bg-danger">Mantenimiento Vencido</span>
                                <span class="text-danger small fw-bold">Venció: <?= date('d/m/Y', strtotime($eq['next_maintenance_date'])) ?></span>
                            </div>
                            <h5 class="fw-bold mb-1 text-dark"><?= htmlspecialchars(\App\Models\Equipment::displayTitle($eq), ENT_QUOTES, 'UTF-8') ?></h5>
                            <p class="text-muted small mb-3"><?= htmlspecialchars('Tipo: ' . ($eq['category_name'] ?? 'Equipo') . (!empty($eq['serial_number']) ? ' · Serie ' . $eq['serial_number'] : ''), ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <span class="text-muted small">Frecuencia: cada <?= $eq['maintenance_frequency_days'] ?> días</span>
                                <div class="d-flex gap-2">
                                    <a href="<?= Url::public('client/equipment_detail.php?id=' . $eq['id']) ?>" class="btn btn-sm btn-outline-dark">Ver Ficha</a>
                                    <a href="<?= Url::public('client/fault_report.php?equipment_id=' . $eq['id']) ?>" class="btn btn-sm btn-danger">Buscar Técnico</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- PRÓXIMOS (Dentro de 14 días) -->
    <div class="tab-pane fade" id="tab-upcoming" role="tabpanel">
        <?php if (empty($reminders['upcoming'])): ?>
            <div class="card fixer-card p-5 text-center">
                <i class="bi bi-calendar-check text-muted fs-1 mb-2"></i>
                <h5 class="fw-bold">Sin mantenimientos próximos</h5>
                <p class="text-muted small mb-0">No hay equipos con fecha de mantenimiento dentro de los siguientes 14 días.</p>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($reminders['upcoming'] as $eq): ?>
                    <div class="col-md-6">
                        <div class="card p-3 border-warning fixer-card bg-white">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge bg-warning text-dark">Próximo (en <?= $eq['days_remaining'] ?> días)</span>
                                <span class="text-dark small fw-bold">Fecha: <?= date('d/m/Y', strtotime($eq['next_maintenance_date'])) ?></span>
                            </div>
                            <h5 class="fw-bold mb-1 text-dark"><?= htmlspecialchars(\App\Models\Equipment::displayTitle($eq), ENT_QUOTES, 'UTF-8') ?></h5>
                            <p class="text-muted small mb-3"><?= htmlspecialchars('Tipo: ' . ($eq['category_name'] ?? 'Equipo') . (!empty($eq['serial_number']) ? ' · Serie ' . $eq['serial_number'] : ''), ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <span class="text-muted small">Frecuencia: cada <?= $eq['maintenance_frequency_days'] ?> días</span>
                                <div class="d-flex gap-2">
                                    <a href="<?= Url::public('client/equipment_detail.php?id=' . $eq['id']) ?>" class="btn btn-sm btn-fixer-primary">Registrar Mantenimiento</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- PENDIENTES DE PROGRAMAR -->
    <div class="tab-pane fade" id="tab-pending" role="tabpanel">
        <?php if (empty($reminders['pending'])): ?>
            <div class="card fixer-card p-5 text-center">
                <i class="bi bi-check2-circle text-muted fs-1 mb-2"></i>
                <h5 class="fw-bold">Todos tus equipos tienen programación</h5>
                <p class="text-muted small mb-0">Todos los equipos cuentan con fecha de servicio inicial calculada.</p>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($reminders['pending'] as $eq): ?>
                    <div class="col-md-6">
                        <div class="card p-3 fixer-card bg-white">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge bg-light text-muted border">Sin Fecha Inicial</span>
                                <span class="text-muted small">Frecuencia: <?= $eq['maintenance_frequency_days'] ?> días</span>
                            </div>
                            <h5 class="fw-bold mb-1 text-dark"><?= htmlspecialchars(\App\Models\Equipment::displayTitle($eq), ENT_QUOTES, 'UTF-8') ?></h5>
                            <p class="text-muted small mb-3"><?= htmlspecialchars('Tipo: ' . ($eq['category_name'] ?? 'Equipo') . (!empty($eq['serial_number']) ? ' · Serie ' . $eq['serial_number'] : ''), ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <span class="text-muted small">Registra su primer servicio para activar recordatorios</span>
                                <a href="<?= Url::public('client/equipment_detail.php?id=' . $eq['id']) ?>" class="btn btn-sm btn-fixer-outline">Programar Fecha</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
