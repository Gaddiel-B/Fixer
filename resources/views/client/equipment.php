<?php
use App\Helpers\Url;
$today = date('Y-m-d');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Mis Equipos Registrados</h3>
        <p class="text-muted small mb-0">Control de inventario e historial de mantenimiento preventivo y correctivo</p>
    </div>
    <a href="<?= Url::public('client/equipment_add.php') ?>" class="btn btn-fixer-primary d-inline-flex align-items-center">
        <i class="bi bi-plus-lg me-1"></i> Registrar Equipo
    </a>
</div>

<?php if (empty($equipments)): ?>
    <div class="card fixer-card p-5 text-center">
        <i class="bi bi-laptop text-muted fs-1 mb-3"></i>
        <h5 class="fw-bold">No tienes equipos registrados</h5>
        <p class="text-muted small mb-4">Registra tus aparatos electrónicos, hidroneumáticos o electrodomésticos para recibir recordatorios oportunos de mantenimiento.</p>
        <a href="<?= Url::public('client/equipment_add.php') ?>" class="btn btn-fixer-primary mx-auto">Registrar mi primer equipo</a>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($equipments as $eq): ?>
            <?php
                // Status calculation
                $nextDate = $eq['next_maintenance_date'];
                if ($nextDate === null) {
                    $statusBadge = '<span class="badge bg-light text-muted border">Sin programar</span>';
                } elseif ($nextDate < $today) {
                    $statusBadge = '<span class="badge bg-danger">Mantenimiento Vencido</span>';
                } elseif ($nextDate <= date('Y-m-d', strtotime('+14 days'))) {
                    $statusBadge = '<span class="badge bg-warning text-dark">Próximo a Vencer</span>';
                } else {
                    $statusBadge = '<span class="badge bg-success">Al Corriente</span>';
                }
            ?>
            <div class="col-lg-4 col-md-6">
                <div class="card h-100 fixer-card">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge bg-light text-dark border small">
                            <i class="bi bi-tag me-1 text-primary"></i> <?= htmlspecialchars($eq['category_name'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <?= $statusBadge ?>
                    </div>

                    <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars(\App\Models\Equipment::displayTitle($eq), ENT_QUOTES, 'UTF-8') ?></h5>
                    <p class="text-muted small mb-3"><span class="fw-semibold">Marca:</span> <?= htmlspecialchars($eq['brand'], ENT_QUOTES, 'UTF-8') ?> <span class="mx-1">·</span> <span class="fw-semibold">Modelo:</span> <?= htmlspecialchars($eq['model'], ENT_QUOTES, 'UTF-8') ?></p>
                    <div class="small text-muted mb-3">Serie: <span class="font-monospace"><?= htmlspecialchars($eq['serial_number'] ?: 'No especificada', ENT_QUOTES, 'UTF-8') ?></span></div>

                    <div class="bg-light p-2 rounded-3 small mb-3 border">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Último Mantenimiento:</span>
                            <span class="fw-semibold"><?= $eq['last_maintenance_date'] ? date('d/m/Y', strtotime($eq['last_maintenance_date'])) : 'Sin registro' ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Frecuencia:</span>
                            <span>cada <?= $eq['maintenance_frequency_days'] ?> días</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Próxima Fecha:</span>
                            <strong class="text-dark"><?= $nextDate ? date('d/m/Y', strtotime($nextDate)) : 'Pendiente' ?></strong>
                        </div>
                    </div>

                    <div class="mt-auto pt-2 border-top d-flex gap-2">
                        <a href="<?= Url::public('client/equipment_detail.php?id=' . $eq['id']) ?>" class="btn btn-fixer-outline btn-sm flex-grow-1">
                            Detalle e Historial
                        </a>
                        <a href="<?= Url::public('client/fault_report.php?equipment_id=' . $eq['id']) ?>" class="btn btn-outline-danger btn-sm" title="Reportar Falla">
                            <i class="bi bi-exclamation-triangle"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
