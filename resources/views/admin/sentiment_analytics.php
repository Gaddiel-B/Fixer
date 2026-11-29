<?php
use App\Helpers\Csrf;
use App\Models\SentimentAnalysis;

$total = max(1, (int)($overview['total_analyzed'] ?? 0));
$posPct = (int)round(((int)($overview['positive_count'] ?? 0) / $total) * 100);
$neuPct = (int)round(((int)($overview['neutral_count'] ?? 0) / $total) * 100);
$negPct = (int)round(((int)($overview['negative_count'] ?? 0) / $total) * 100);
$trainMetrics = $mlStatus['training_metrics'] ?? null;
?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <span class="small text-uppercase text-primary fw-bold">NLP Post-Servicio · TensorFlow</span>
        <h1 class="h3 fw-bold mb-1">Satisfacción y Análisis de Sentimiento</h1>
        <p class="text-muted mb-0">Evaluación automática de reseñas y comentarios dirigidos a técnicos, detección de quejas recurrentes y alertas críticas.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <form method="post">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="backfill">
            <button class="btn btn-fixer-primary" type="submit">
                <i class="bi bi-cpu me-1"></i> Analizar reseñas pendientes (<?= (int)($overview['pending_reviews'] ?? 0) ?>)
            </button>
        </form>
        <form method="post">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="backfill">
            <input type="hidden" name="force" value="1">
            <button class="btn btn-fixer-outline" type="submit">
                <i class="bi bi-arrow-repeat me-1"></i> Re-evaluar todas
            </button>
        </form>
    </div>
</div>

<div class="card fixer-card p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <strong>Motor NLP TensorFlow:</strong>
            <?php if (!empty($mlStatus['available'])): ?>
                <span class="badge bg-success-subtle text-success ms-1">Modelo entrenado disponible (<?= htmlspecialchars((string)($mlStatus['model'] ?? 'sentiment_tensorflow.keras'), ENT_QUOTES, 'UTF-8') ?>)</span>
            <?php else: ?>
                <span class="badge bg-warning-subtle text-warning ms-1">Modo respaldo por reglas (modelo .keras pendiente)</span>
            <?php endif; ?>
            <?php if (is_array($trainMetrics)): ?>
                <span class="small text-muted ms-2">
                    Validación: <?= number_format((float)($trainMetrics['val_accuracy'] ?? 0) * 100, 1) ?>% exactitud · Macro-F1 <?= number_format((float)($trainMetrics['val_macro_f1'] ?? 0), 3) ?> (<?= (int)($trainMetrics['total_samples'] ?? 0) ?> muestras)
                </span>
            <?php endif; ?>
        </div>
        <small class="text-muted">Inferencias TensorFlow registradas: <?= (int)($overview['tensorflow_count'] ?? 0) ?> / <?= (int)($overview['total_analyzed'] ?? 0) ?></small>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card fixer-card p-3 h-100">
            <small class="text-muted">Comentarios analizados</small>
            <div class="display-6 fw-bold"><?= (int)($overview['total_analyzed'] ?? 0) ?></div>
            <small class="text-muted">Pendientes: <?= (int)($overview['pending_reviews'] ?? 0) ?></small>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card fixer-card p-3 h-100">
            <small class="text-muted">Índice global de satisfacción</small>
            <div class="display-6 fw-bold text-primary"><?= number_format((float)($overview['satisfaction_index'] ?? 0), 1) ?><span class="fs-5 text-muted">/100</span></div>
            <small class="text-muted">Score medio: <?= number_format((float)($overview['avg_sentiment_score'] ?? 0), 3) ?></small>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card fixer-card p-3 h-100">
            <small class="text-muted">Polaridad positiva / negativa</small>
            <div class="fs-4 fw-bold">
                <span class="text-success"><?= (int)($overview['positive_count'] ?? 0) ?></span>
                <span class="text-muted fs-6">/</span>
                <span class="text-secondary"><?= (int)($overview['neutral_count'] ?? 0) ?></span>
                <span class="text-muted fs-6">/</span>
                <span class="text-danger"><?= (int)($overview['negative_count'] ?? 0) ?></span>
            </div>
            <small class="text-muted">Positivos · Neutrales · Negativos</small>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card fixer-card p-3 h-100">
            <small class="text-muted">Alertas críticas abiertas</small>
            <div class="display-6 fw-bold <?= ((int)($overview['open_alerts'] ?? 0)) > 0 ? 'text-danger' : 'text-success' ?>"><?= (int)($overview['open_alerts'] ?? 0) ?></div>
            <small class="text-muted">Histórico crítico: <?= (int)($overview['critical_total'] ?? 0) ?></small>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card fixer-card p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Distribución de polaridad</h2>
            <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1"><span>Positivo</span><span><?= (int)($overview['positive_count'] ?? 0) ?> (<?= $posPct ?>%)</span></div>
                <div class="progress" style="height:10px"><div class="progress-bar bg-success" style="width:<?= $posPct ?>%"></div></div>
            </div>
            <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1"><span>Neutral</span><span><?= (int)($overview['neutral_count'] ?? 0) ?> (<?= $neuPct ?>%)</span></div>
                <div class="progress" style="height:10px"><div class="progress-bar bg-secondary" style="width:<?= $neuPct ?>%"></div></div>
            </div>
            <div class="mb-4">
                <div class="d-flex justify-content-between small mb-1"><span>Negativo</span><span><?= (int)($overview['negative_count'] ?? 0) ?> (<?= $negPct ?>%)</span></div>
                <div class="progress" style="height:10px"><div class="progress-bar bg-danger" style="width:<?= $negPct ?>%"></div></div>
            </div>

            <h3 class="h6 fw-bold mb-2">Áreas de oportunidad / quejas recurrentes</h3>
            <?php if (!$topics): ?>
                <p class="text-muted small mb-0">Sin quejas o áreas de oportunidad detectadas en los comentarios analizados.</p>
            <?php else: ?>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($topics as $t): ?>
                        <span class="badge bg-danger-subtle text-danger px-3 py-2">
                            <?= htmlspecialchars((string)$t['label'], ENT_QUOTES, 'UTF-8') ?>: <?= (int)$t['count'] ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card fixer-card p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Probar evaluación de comentario post-servicio</h2>
            <form method="post" class="row g-3">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="evaluate_comment">
                <div class="col-md-8">
                    <label class="form-label small fw-semibold" for="nlp-tech">Técnico evaluado</label>
                    <select class="form-select" id="nlp-tech" name="technician_id">
                        <?php foreach ($technicians as $tech): ?>
                            <option value="<?= (int)$tech['id'] ?>"><?= htmlspecialchars((string)$tech['full_name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string)$tech['email'], ENT_QUOTES, 'UTF-8') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold" for="nlp-rating">Calificación (opcional)</label>
                    <select class="form-select" id="nlp-rating" name="rating">
                        <option value="">Solo texto NLP</option>
                        <option value="5">5 estrellas</option>
                        <option value="4">4 estrellas</option>
                        <option value="3">3 estrellas</option>
                        <option value="2">2 estrellas</option>
                        <option value="1">1 estrella</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold" for="nlp-comment">Comentario del cliente / soporte</label>
                    <textarea class="form-control" id="nlp-comment" name="comment" rows="3" minlength="5" maxlength="2000" required placeholder="Ej. El técnico llegó tarde, no resolvió la falla y dejó sucio el área de trabajo."></textarea>
                </div>
                <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="nlp-persist" name="persist" value="1">
                        <label class="form-check-label small" for="nlp-persist">Guardar en MariaDB, recalcular reputación del técnico y disparar alerta si es crítica</label>
                    </div>
                    <button class="btn btn-fixer-primary" type="submit">Analizar comentario</button>
                </div>
            </form>

            <?php if (is_array($previewResult)): ?>
                <?php
                $lbl = (string)($previewResult['sentiment_label'] ?? 'neutral');
                $badge = $lbl === 'positive' ? 'bg-success' : ($lbl === 'negative' ? 'bg-danger' : 'bg-secondary');
                ?>
                <div class="border rounded-3 p-3 mt-3 bg-light">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <div>
                            <span class="badge <?= $badge ?> text-uppercase"><?= htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8') ?></span>
                            <strong class="ms-2">Confianza: <?= number_format((float)($previewResult['confidence'] ?? 0) * 100, 1) ?>%</strong>
                            <span class="text-muted small ms-2">(Score: <?= number_format((float)($previewResult['sentiment_score'] ?? 0), 3) ?>)</span>
                        </div>
                        <small class="text-muted">Motor: <?= htmlspecialchars((string)($previewResult['model_version'] ?? ''), ENT_QUOTES, 'UTF-8') ?></small>
                    </div>
                    <?php if (!empty($previewResult['detected_topic_labels'])): ?>
                        <div class="small mb-1"><strong>Temas detectados:</strong> <?= htmlspecialchars(implode(', ', $previewResult['detected_topic_labels']), ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                    <?php if (!empty($previewResult['is_critical'])): ?>
                        <div class="alert alert-danger py-2 px-3 mb-0 mt-2 small">
                            <strong>Alerta automática activada (<?= htmlspecialchars((string)($previewResult['critical_severity'] ?? 'high'), ENT_QUOTES, 'UTF-8') ?>):</strong>
                            <?= htmlspecialchars((string)($previewResult['critical_reason'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card fixer-card p-4 mb-4">
    <h2 class="h5 fw-bold mb-3">Alertas automáticas de experiencias críticas</h2>
    <?php if (!$alerts): ?>
        <p class="text-muted mb-0">No se han registrado alertas críticas hasta el momento.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Severidad</th>
                        <th>Técnico</th>
                        <th>Cita</th>
                        <th>Resumen y comentario</th>
                        <th>Estado</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alerts as $alert): ?>
                        <tr>
                            <td>
                                <span class="badge <?= $alert['severity'] === 'critical' ? 'bg-danger' : 'bg-warning text-dark' ?>">
                                    <?= htmlspecialchars((string)$alert['severity'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars((string)$alert['technician_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($alert['appointment_folio'] ?? 'Soporte'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <div class="fw-semibold small"><?= htmlspecialchars((string)$alert['summary'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-muted small"><?= htmlspecialchars(mb_strimwidth((string)$alert['comment_text'], 0, 120, '...', 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td>
                                <span class="badge <?= $alert['status'] === 'open' ? 'bg-danger-subtle text-danger' : ($alert['status'] === 'acknowledged' ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success') ?>">
                                    <?= htmlspecialchars((string)$alert['status'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <?php if ($alert['status'] !== 'resolved'): ?>
                                    <form method="post" class="d-inline">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="alert_status">
                                        <input type="hidden" name="alert_id" value="<?= (int)$alert['id'] ?>">
                                        <input type="hidden" name="status" value="<?= $alert['status'] === 'open' ? 'acknowledged' : 'resolved' ?>">
                                        <button class="btn btn-sm btn-fixer-outline" type="submit">
                                            <?= $alert['status'] === 'open' ? 'Atender' : 'Resolver' ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="small text-muted">Cerrada</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card fixer-card p-4 mb-4">
    <h2 class="h5 fw-bold mb-3">Métricas de satisfacción por técnico</h2>
    <?php if (!$technicianMetrics): ?>
        <p class="text-muted mb-0">Ejecuta «Analizar reseñas pendientes» para poblar las métricas de reputación NLP por técnico.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Técnico</th>
                        <th>Índice NLP</th>
                        <th>Estrellas</th>
                        <th>Analizadas</th>
                        <th>Pos / Neu / Neg</th>
                        <th>Alertas</th>
                        <th>Temas de mejora</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($technicianMetrics as $row): ?>
                        <?php $tTopics = json_decode((string)($row['top_complaint_topics'] ?? '{}'), true) ?: []; ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars((string)$row['technician_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="badge <?= (float)$row['satisfaction_index'] >= 75 ? 'bg-success-subtle text-success' : ((float)$row['satisfaction_index'] >= 50 ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger') ?>">
                                    <?= number_format((float)$row['satisfaction_index'], 1) ?> / 100
                                </span>
                            </td>
                            <td><?= number_format((float)$row['avg_star_rating'], 1) ?> ★</td>
                            <td><?= (int)$row['total_analyzed'] ?></td>
                            <td>
                                <span class="text-success"><?= (int)$row['positive_count'] ?></span> /
                                <span class="text-secondary"><?= (int)$row['neutral_count'] ?></span> /
                                <span class="text-danger"><?= (int)$row['negative_count'] ?></span>
                            </td>
                            <td><?= (int)$row['critical_alerts_count'] ?></td>
                            <td class="small">
                                <?php if (!$tTopics): ?>
                                    <span class="text-muted">Sin quejas</span>
                                <?php else: ?>
                                    <?php
                                    $parts = [];
                                    foreach (array_slice($tTopics, 0, 3, true) as $k => $v) {
                                        $parts[] = (SentimentAnalysis::TOPIC_LABELS[$k] ?? $k) . " ({$v})";
                                    }
                                    echo htmlspecialchars(implode(', ', $parts), ENT_QUOTES, 'UTF-8');
                                    ?>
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
    <h2 class="h5 fw-bold mb-3">Evaluaciones recientes</h2>
    <?php if (!$recentAnalyses): ?>
        <p class="text-muted mb-0">Aún no hay comentarios evaluados.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Técnico</th>
                        <th>Polaridad</th>
                        <th>Confianza</th>
                        <th>Comentario</th>
                        <th>Motor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentAnalyses as $item): ?>
                        <?php
                        $lbl = (string)$item['sentiment_label'];
                        $badge = $lbl === 'positive' ? 'bg-success-subtle text-success' : ($lbl === 'negative' ? 'bg-danger-subtle text-danger' : 'bg-secondary-subtle text-secondary');
                        ?>
                        <tr>
                            <td class="small text-muted"><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string)$item['analyzed_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small fw-semibold"><?= htmlspecialchars((string)$item['technician_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="small"><?= number_format((float)$item['confidence'] * 100, 1) ?>%</td>
                            <td class="small"><?= htmlspecialchars(mb_strimwidth((string)$item['comment_text'], 0, 110, '...', 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small text-muted"><?= htmlspecialchars((string)$item['source_engine'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
