<?php
use App\Helpers\Csrf;

$trainMetrics = $mlStatus['training_metrics'] ?? null;
?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <span class="small text-uppercase text-primary fw-bold">PyTorch + Automatización n8n</span>
        <h1 class="h3 fw-bold mb-1">Clasificador de Urgencia y Alertas Inmediatas</h1>
        <p class="text-muted mb-0">Evalúa automáticamente el texto de reportes de falla en Alta, Media o Baja, persiste en MariaDB y dispara alertas inmediatas con n8n cuando detecta prioridad Alta.</p>
    </div>
    <form method="post">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="backfill">
        <button class="btn btn-fixer-primary" type="submit">
            <i class="bi bi-lightning-charge me-1"></i> Clasificar reportes pendientes (<?= (int)($overview['pending_reports'] ?? 0) ?>)
        </button>
    </form>
</div>

<div class="card fixer-card p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <strong>Modelo PyTorch:</strong>
            <?php if (!empty($mlStatus['available'])): ?>
                <span class="badge bg-success-subtle text-success ms-1">Activo (<?= htmlspecialchars((string)($mlStatus['model'] ?? 'urgency_pytorch.pt'), ENT_QUOTES, 'UTF-8') ?>)</span>
            <?php else: ?>
                <span class="badge bg-warning-subtle text-warning-emphasis ms-1">Modo respaldo por reglas</span>
            <?php endif; ?>
            <?php if (is_array($trainMetrics)): ?>
                <span class="small text-muted ms-2">
                    Validación: <?= number_format((float)($trainMetrics['val_accuracy'] ?? 0) * 100, 1) ?>% exactitud · Macro-F1 <?= number_format((float)($trainMetrics['val_macro_f1'] ?? 0), 3) ?>
                </span>
            <?php endif; ?>
        </div>
        <small class="text-muted">Workflow n8n: <code>FixerUrgenciaAl1</code> (<code>/webhook/fixer/alerta-urgencia</code>)</small>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card fixer-card p-3 h-100">
            <small class="text-muted">Reportes clasificados</small>
            <div class="display-6 fw-bold"><?= (int)($overview['total_classified'] ?? 0) ?></div>
            <small class="text-muted">Con PyTorch: <?= (int)($overview['pytorch_count'] ?? 0) ?></small>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card fixer-card p-3 h-100">
            <small class="text-muted">Prioridad Alta</small>
            <div class="display-6 fw-bold text-danger"><?= (int)($overview['high_count'] ?? 0) ?></div>
            <small class="text-muted">Requiere atención inmediata</small>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card fixer-card p-3 h-100">
            <small class="text-muted">Prioridad Media / Baja</small>
            <div class="fs-3 fw-bold">
                <span class="text-warning-emphasis"><?= (int)($overview['medium_count'] ?? 0) ?></span>
                <span class="text-muted fs-6">/</span>
                <span class="text-success"><?= (int)($overview['low_count'] ?? 0) ?></span>
            </div>
            <small class="text-muted">Media · Baja</small>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card fixer-card p-3 h-100">
            <small class="text-muted">Alertas n8n despachadas</small>
            <div class="display-6 fw-bold text-primary"><?= (int)($overview['alerts_dispatched'] ?? 0) ?></div>
            <small class="text-muted">En cola: <?= (int)($overview['alerts_queued'] ?? 0) ?></small>
        </div>
    </div>
</div>

<div class="card fixer-card p-4 mb-4">
    <h2 class="h5 fw-bold mb-3">Probar clasificador PyTorch en vivo</h2>
    <form method="post" class="row g-3">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="simulate">
        <div class="col-md-5">
            <label class="form-label small fw-semibold" for="urg-title">Título del reporte</label>
            <input type="text" class="form-control" id="urg-title" name="title" placeholder="Ej. Chispas y humo en centro de carga">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold" for="urg-cat">Especialidad</label>
            <select class="form-select" id="urg-cat" name="category">
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars((string)$cat['name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$cat['name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold" for="urg-user">Urgencia del usuario</label>
            <select class="form-select" id="urg-user" name="user_urgency">
                <option value="low">Baja</option>
                <option value="medium" selected>Media</option>
                <option value="high">Alta</option>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label small fw-semibold" for="urg-desc">Descripción de la falla *</label>
            <textarea class="form-control" id="urg-desc" name="description" rows="2" required placeholder="Describe el síntoma para evaluar si PyTorch lo clasifica como Baja, Media o Alta..."></textarea>
        </div>
        <div class="col-12 d-flex justify-content-end">
            <button class="btn btn-fixer-primary" type="submit">Clasificar con PyTorch</button>
        </div>
    </form>

    <?php if (is_array($preview)): ?>
        <?php
        $pCode = (string)($preview['priority_code'] ?? 'medium');
        $pBadge = $pCode === 'high' ? 'bg-danger' : ($pCode === 'medium' ? 'bg-warning text-dark' : 'bg-success');
        ?>
        <div class="border rounded-3 p-3 mt-3 bg-light">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <span class="badge <?= $pBadge ?> fs-6">Prioridad <?= htmlspecialchars((string)($preview['priority_label'] ?? 'Media'), ENT_QUOTES, 'UTF-8') ?></span>
                    <strong class="ms-2">Confianza: <?= number_format((float)($preview['confidence'] ?? 0) * 100, 1) ?>%</strong>
                </div>
                <small class="text-muted">Motor: <?= htmlspecialchars((string)($preview['model_version'] ?? ''), ENT_QUOTES, 'UTF-8') ?></small>
            </div>
            <?php if (!empty($preview['risk_signals'])): ?>
                <div class="small mt-2"><strong>Señales de riesgo detectadas:</strong> <?= htmlspecialchars(implode(', ', $preview['risk_signals']), ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if (!empty($preview['trigger_alert'])): ?>
                <div class="alert alert-danger py-2 px-3 mb-0 mt-2 small">
                    <i class="bi bi-broadcast me-1"></i> Al guardarse un reporte real con esta prioridad, se dispara automáticamente el webhook de alerta inmediata en <strong>n8n</strong>.
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<div class="card fixer-card p-4 mb-4">
    <h2 class="h5 fw-bold mb-3">Reportes de Prioridad Alta y estado de alerta n8n</h2>
    <?php if (!$highAlerts): ?>
        <p class="text-muted mb-0">No hay reportes clasificados con prioridad Alta por el momento.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Folio</th>
                        <th>Cliente / Categoría</th>
                        <th>Reporte</th>
                        <th>Confianza</th>
                        <th>Alerta n8n</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($highAlerts as $row): ?>
                        <tr>
                            <td class="font-monospace small"><?= htmlspecialchars((string)$row['fault_folio'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <div class="fw-semibold small"><?= htmlspecialchars((string)$row['customer_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <small class="text-muted"><?= htmlspecialchars((string)$row['category_name'], ENT_QUOTES, 'UTF-8') ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold small"><?= htmlspecialchars((string)$row['fault_title'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-muted small"><?= htmlspecialchars(mb_strimwidth((string)$row['fault_description'], 0, 100, '...', 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td><span class="badge bg-danger">Alta · <?= number_format((float)$row['confidence'] * 100, 0) ?>%</span></td>
                            <td>
                                <?php if ($row['alert_status'] === 'dispatched'): ?>
                                    <span class="badge bg-success-subtle text-success">Despachada (<?= (int)$row['alert_recipients_count'] ?> notif.)</span>
                                <?php elseif ($row['alert_status'] === 'queued'): ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis">En cola n8n</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary">Histórico sin envío</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($row['alert_status'] !== 'dispatched'): ?>
                                    <form method="post" class="d-inline">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="dispatch_alert">
                                        <input type="hidden" name="fault_report_id" value="<?= (int)$row['fault_report_id'] ?>">
                                        <button class="btn btn-sm btn-fixer-outline" type="submit">Disparar alerta n8n</button>
                                    </form>
                                <?php else: ?>
                                    <span class="small text-muted">Enviada</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card fixer-card p-4">
    <h2 class="h5 fw-bold mb-3">Clasificaciones recientes en MariaDB</h2>
    <?php if (!$recent): ?>
        <p class="text-muted mb-0">Aún no hay reportes clasificados.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Folio</th>
                        <th>Categoría</th>
                        <th>Título</th>
                        <th>Prioridad PyTorch</th>
                        <th>Confianza</th>
                        <th>Motor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $item): ?>
                        <?php
                        $p = (string)$item['predicted_priority'];
                        $cls = $p === 'high' ? 'bg-danger-subtle text-danger' : ($p === 'medium' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-success-subtle text-success');
                        ?>
                        <tr>
                            <td class="small text-muted"><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string)$item['classified_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small font-monospace"><?= htmlspecialchars((string)$item['fault_folio'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small"><?= htmlspecialchars((string)$item['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small"><?= htmlspecialchars(mb_strimwidth((string)$item['fault_title'], 0, 80, '...', 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge <?= $cls ?>"><?= htmlspecialchars((string)$item['priority_label'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="small"><?= number_format((float)$item['confidence'] * 100, 1) ?>%</td>
                            <td class="small text-muted"><?= htmlspecialchars((string)$item['source_engine'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
