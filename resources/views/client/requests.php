<?php
use App\Helpers\Url;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Mis Servicios y Solicitudes</h3>
        <p class="text-muted small mb-0">Seguimiento de reportes, cotizaciones recibidas y servicios completados</p>
    </div>
    <a href="<?= Url::public('client/fault_report.php') ?>" class="btn btn-fixer-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i> Nueva Solicitud
    </a>
</div>

<?php if (empty($requests)): ?>
    <div class="card fixer-card p-5 text-center">
        <i class="bi bi-file-earmark-text text-muted fs-1 mb-3"></i>
        <h5 class="fw-bold">No tienes solicitudes registradas</h5>
        <p class="text-muted small mb-3">Cuando reportes una falla en tus equipos o instalaciones, podrás seguir aquí sus cotizaciones y citas.</p>
        <a href="<?= Url::public('client/fault_report.php') ?>" class="btn btn-fixer-primary mx-auto">Reportar una falla ahora</a>
    </div>
<?php else: ?>
    <div class="card fixer-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Folio</th>
                        <th>Problema / Título</th>
                        <th>Categoría</th>
                        <th>Urgencia</th>
                        <th>Cotizaciones</th>
                        <th>Estado</th>
                        <th class="text-end pe-4">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $r): ?>
                        <?php
                            $badgeClass = match($r['status']) {
                                'pending' => 'bg-secondary',
                                'quoted' => 'bg-info text-dark',
                                'quote_selected' => 'bg-primary',
                                'completed' => 'bg-success',
                                'cancelled' => 'bg-danger',
                                default => 'bg-light text-dark'
                            };
                            $badgeText = match($r['status']) {
                                'pending' => 'En espera',
                                'quoted' => "{$r['quotes_count']} cotizaciones",
                                'quote_selected' => 'Cita en proceso',
                                'completed' => 'Finalizado',
                                'cancelled' => 'Cancelado',
                                default => $r['status']
                            };
                        ?>
                        <tr>
                            <td class="ps-4 font-monospace fw-bold small text-dark"><?= htmlspecialchars($r['folio'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <strong class="d-block text-dark small"><?= htmlspecialchars($r['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span class="text-muted" style="font-size: 0.75rem;">Creado: <?= date('d/m/Y', strtotime($r['created_at'])) ?></span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border small">
                                    <i class="bi bi-tag me-1 text-primary"></i> <?= htmlspecialchars($r['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= $r['urgency_level'] === 'urgent' ? 'bg-danger' : ($r['urgency_level'] === 'high' ? 'bg-warning text-dark' : 'bg-light text-muted border') ?> text-uppercase" style="font-size: 0.7rem;">
                                    <?= $r['urgency_level'] ?>
                                </span>
                            </td>
                            <td>
                                <span class="fw-bold text-dark"><?= $r['quotes_count'] ?></span>
                            </td>
                            <td>
                                <span class="badge <?= $badgeClass ?>"><?= $badgeText ?></span>
                            </td>
                            <td class="text-end pe-4">
                                <?php if ($r['status'] === 'quoted'): ?>
                                    <a href="<?= Url::public('client/quotes.php?request_id=' . $r['id']) ?>" class="btn btn-sm btn-fixer-primary">
                                        Ver Ofertas (<?= $r['quotes_count'] ?>)
                                    </a>
                                <?php elseif (!empty($r['appointment_id'])): ?>
                                    <a href="<?= Url::public('client/appointment_tracking.php?id=' . $r['appointment_id']) ?>" class="btn btn-sm btn-fixer-outline">
                                        Seguimiento Cita
                                    </a>
                                <?php else: ?>
                                    <a href="<?= Url::public('client/request_detail.php?id=' . $r['id']) ?>" class="btn btn-sm btn-light border">
                                        Detalle
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
