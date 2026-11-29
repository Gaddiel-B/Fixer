<?php
use App\Helpers\Url;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="<?= Url::public('client/requests.php') ?>">Mis Servicios</a></li>
                <li class="breadcrumb-item active"><?= htmlspecialchars($request['folio'], ENT_QUOTES, 'UTF-8') ?></li>
            </ol>
        </nav>
        <h3 class="fw-bold mb-0"><?= htmlspecialchars($request['title'], ENT_QUOTES, 'UTF-8') ?></h3>
    </div>
    <div>
        <?php if (!empty($quotes)): ?>
            <a href="<?= Url::public('client/quotes.php?request_id=' . $request['id']) ?>" class="btn btn-fixer-primary">
                Ver Cotizaciones (<?= count($quotes) ?>)
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card fixer-card p-4 mb-4">
            <h5 class="fw-bold mb-3">Detalle del Reporte de Falla</h5>
            <p class="text-secondary mb-4"><?= nl2br(htmlspecialchars($request['description'], ENT_QUOTES, 'UTF-8')) ?></p>

            <div class="row g-3 small">
                <div class="col-sm-6">
                    <span class="text-muted d-block">Categoría:</span>
                    <strong class="text-dark"><?= htmlspecialchars($request['category_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted d-block">Urgencia:</span>
                    <?php if (!empty($urgencyClassification['priority_label'])): ?>
                        <?php
                        $pCode = (string)($urgencyClassification['predicted_priority'] ?? 'medium');
                        $pCls = $pCode === 'high' ? 'bg-danger' : ($pCode === 'medium' ? 'bg-warning text-dark' : 'bg-success');
                        ?>
                        <span class="badge <?= $pCls ?>">Prioridad <?= htmlspecialchars((string)$urgencyClassification['priority_label'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if ($pCode === 'high' && !empty($urgencyClassification['alert_triggered'])): ?>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1"><i class="bi bi-broadcast me-1"></i>Alerta inmediata enviada</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="badge bg-secondary text-uppercase"><?= htmlspecialchars((string)$request['urgency_level'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted d-block">Dirección de Atención:</span>
                    <span class="text-dark"><?= htmlspecialchars($request['street_address'] . ', ' . $request['neighborhood'] . ', ' . $request['city'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted d-block">Horario Preferido:</span>
                    <span class="text-dark"><?= htmlspecialchars($request['preferred_schedule'] ?? 'Abierto', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card fixer-card p-4">
            <h6 class="fw-bold mb-3">Estado de la Solicitud</h6>
            <div class="p-3 bg-light rounded-3 mb-3 border text-center">
                <span class="badge bg-primary text-uppercase mb-1"><?= $request['status'] ?></span>
                <span class="d-block small text-muted font-monospace"><?= htmlspecialchars($request['folio'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="small text-muted">Abierta el <?= date('d/m/Y H:i', strtotime($request['created_at'])) ?></span>
            </div>

            <div class="d-grid gap-2">
                <?php if (!empty($quotes)): ?>
                    <a href="<?= Url::public('client/quotes.php?request_id=' . $request['id']) ?>" class="btn btn-fixer-primary">
                        Comparar Cotizaciones
                    </a>
                <?php else: ?>
                    <button class="btn btn-light border" disabled>Esperando respuesta de técnicos</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>


<?php if (!empty($request['photo_urls'])): $photoList=json_decode($request['photo_urls'],true) ?: []; ?>
<div class="card border-0 shadow-sm rounded-4 p-4 mt-4"><h2 class="h5">Fotografías del reporte</h2><div class="d-flex flex-wrap gap-2"><?php foreach($photoList as $photo): ?><a target="_blank" rel="noopener" href="<?= Url::public('media/fault_photo.php?file='.rawurlencode(basename($photo))) ?>"><img src="<?= Url::public('media/fault_photo.php?file='.rawurlencode(basename($photo))) ?>" alt="Evidencia del reporte" loading="lazy" style="width:130px;height:100px;object-fit:cover;border-radius:10px"></a><?php endforeach; ?></div></div>
<?php endif; ?>
