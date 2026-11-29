<?php
use App\Helpers\Url;
?>
<!-- Welcome Header -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h2 class="fw-bold tracking-tight mb-1">¡Hola, <?= htmlspecialchars($user['first_name'], ENT_QUOTES, 'UTF-8') ?>!</h2>
        <p class="text-muted mb-0">Bienvenido a tu panel de control de servicios y mantenimiento de equipos</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= Url::public('client/fault_report.php') ?>" class="btn btn-fixer-primary d-inline-flex align-items-center">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> Reportar una Falla
        </a>
        <a href="<?= Url::public('client/equipment_add.php') ?>" class="btn btn-fixer-outline d-inline-flex align-items-center">
            <i class="bi bi-plus-lg me-1"></i> Registrar Equipo
        </a>
    </div>
</div>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="fixer-stat-card">
            <div>
                <span class="text-muted small fw-semibold">Solicitudes Activas</span>
                <h3 class="fw-bold text-dark mt-1 mb-0"><?= $stats['active_requests'] ?></h3>
                <span class="text-muted" style="font-size: 0.75rem;">En cotización o revisión</span>
            </div>
            <div class="fixer-stat-icon bg-primary-subtle text-primary">
                <i class="bi bi-file-earmark-text"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="fixer-stat-card">
            <div>
                <span class="text-muted small fw-semibold">Cotizaciones Nuevas</span>
                <h3 class="fw-bold text-dark mt-1 mb-0"><?= $stats['pending_quotes'] ?></h3>
                <span class="text-muted" style="font-size: 0.75rem;">Listas para comparar</span>
            </div>
            <div class="fixer-stat-icon bg-info-subtle text-info">
                <i class="bi bi-tag-fill"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="fixer-stat-card">
            <div>
                <span class="text-muted small fw-semibold">Equipos en Inventario</span>
                <h3 class="fw-bold text-dark mt-1 mb-0"><?= $stats['equipment_count'] ?></h3>
                <span class="text-muted" style="font-size: 0.75rem;">Con monitoreo preventivo</span>
            </div>
            <div class="fixer-stat-icon bg-success-subtle text-success">
                <i class="bi bi-laptop"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="fixer-stat-card">
            <div>
                <span class="text-muted small fw-semibold">Alertas Mantenimiento</span>
                <h3 class="fw-bold <?= $stats['overdue_maint'] > 0 ? 'text-danger' : 'text-dark' ?> mt-1 mb-0">
                    <?= $stats['overdue_maint'] + $stats['upcoming_maint'] ?>
                </h3>
                <span class="text-muted" style="font-size: 0.75rem;"><?= $stats['overdue_maint'] ?> vencidas, <?= $stats['upcoming_maint'] ?> próximas</span>
            </div>
            <div class="fixer-stat-icon <?= $stats['overdue_maint'] > 0 ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning' ?>">
                <i class="bi bi-bell-fill"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Upcoming Maintenance & Equipment Health -->
    <div class="col-lg-6">
        <div class="card fixer-card h-100 p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">
                    <i class="bi bi-clock-history text-primary me-2"></i> Próximos Mantenimientos
                </h5>
                <a href="<?= Url::public('client/reminders.php') ?>" class="small text-decoration-none">Ver todos</a>
            </div>

            <?php if (empty($reminders['overdue']) && empty($reminders['upcoming'])): ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-check-circle-fill text-success fs-2 mb-2 d-block"></i>
                    <p class="small mb-0">¡Tus equipos están al corriente! No hay alertas de mantenimiento inmediatas.</p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-2">
                    <!-- Overdue -->
                    <?php foreach ($reminders['overdue'] as $eq): ?>
                        <div class="p-3 rounded-3 bg-danger-subtle border border-danger-subtle d-flex align-items-center justify-content-between">
                            <div>
                                <span class="badge bg-danger mb-1">VENCIDO</span>
                                <h6 class="fw-bold text-dark mb-0"><?= htmlspecialchars(\App\Models\Equipment::displayTitle($eq), ENT_QUOTES, 'UTF-8') ?></h6>
                                <span class="text-muted small"><?= htmlspecialchars('Tipo: ' . ($eq['category_name'] ?? 'Equipo') . (!empty($eq['serial_number']) ? ' · Serie ' . $eq['serial_number'] : ''), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="text-end">
                                <span class="d-block small text-danger fw-semibold">Venció el <?= $eq['next_maintenance_date'] ?></span>
                                <a href="<?= Url::public('client/equipment_detail.php?id=' . $eq['id']) ?>" class="btn btn-sm btn-danger mt-1">Revisar</a>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <!-- Upcoming -->
                    <?php foreach ($reminders['upcoming'] as $eq): ?>
                        <div class="p-3 rounded-3 bg-warning-subtle border border-warning-subtle d-flex align-items-center justify-content-between">
                            <div>
                                <span class="badge bg-warning text-dark mb-1">PRÓXIMO</span>
                                <h6 class="fw-bold text-dark mb-0"><?= htmlspecialchars(\App\Models\Equipment::displayTitle($eq), ENT_QUOTES, 'UTF-8') ?></h6>
                                <span class="text-muted small"><?= htmlspecialchars('Tipo: ' . ($eq['category_name'] ?? 'Equipo') . (!empty($eq['serial_number']) ? ' · Serie ' . $eq['serial_number'] : ''), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="text-end">
                                <span class="d-block small text-warning-emphasis fw-semibold">Fecha: <?= $eq['next_maintenance_date'] ?></span>
                                <a href="<?= Url::public('client/equipment_detail.php?id=' . $eq['id']) ?>" class="btn btn-sm btn-outline-dark mt-1">Ver Equipo</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column: Recent Requests & Services -->
    <div class="col-lg-6">
        <div class="card fixer-card h-100 p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">
                    <i class="bi bi-file-earmark-text text-primary me-2"></i> Mis Servicios Recientes
                </h5>
                <a href="<?= Url::public('client/requests.php') ?>" class="small text-decoration-none">Ver historial</a>
            </div>

            <?php if (empty($recentRequests)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-inbox fs-2 mb-2 d-block"></i>
                    <p class="small mb-0">No tienes solicitudes de servicio registradas actualmente.</p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($recentRequests as $req): ?>
                        <?php
                            $badgeClass = match($req['status']) {
                                'pending' => 'bg-secondary',
                                'quoted' => 'bg-info text-dark',
                                'quote_selected' => 'bg-primary',
                                'completed' => 'bg-success',
                                'cancelled' => 'bg-danger',
                                default => 'bg-light text-dark'
                            };
                            $badgeText = match($req['status']) {
                                'pending' => 'Esperando Cotizaciones',
                                'quoted' => "{$req['quotes_count']} Cotización(es)",
                                'quote_selected' => 'Cotización Seleccionada',
                                'completed' => 'Completado',
                                'cancelled' => 'Cancelado',
                                default => $req['status']
                            };
                        ?>
                        <div class="p-3 border rounded-3 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge <?= $badgeClass ?>"><?= $badgeText ?></span>
                                    <span class="text-muted small font-monospace"><?= htmlspecialchars($req['folio'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <h6 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($req['title'], ENT_QUOTES, 'UTF-8') ?></h6>
                                <span class="text-muted small"><?= htmlspecialchars($req['category_name'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div>
                                <?php if ($req['status'] === 'quoted'): ?>
                                    <a href="<?= Url::public('client/quotes.php?request_id=' . $req['id']) ?>" class="btn btn-sm btn-fixer-primary">
                                        Ver Ofertas
                                    </a>
                                <?php elseif ($req['status'] === 'completed' && !empty($req['appointment_id'])): ?>
                                    <a href="<?= Url::public('client/review_service.php?appointment_id=' . $req['appointment_id']) ?>" class="btn btn-sm btn-outline-warning">
                                        <i class="bi bi-star me-1"></i> Calificar
                                    </a>
                                <?php else: ?>
                                    <a href="<?= Url::public('client/request_detail.php?id=' . $req['id']) ?>" class="btn btn-sm btn-fixer-outline">
                                        Detalle
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
