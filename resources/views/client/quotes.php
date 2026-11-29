<?php
use App\Helpers\Url;
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="<?= Url::public('client/requests.php') ?>">Mis Servicios</a></li>
                <li class="breadcrumb-item active">Cotizaciones de <?= htmlspecialchars($request['folio'], ENT_QUOTES, 'UTF-8') ?></li>
            </ol>
        </nav>
        <h3 class="fw-bold mb-0">Cotizaciones Recibidas</h3>
        <p class="text-muted small mb-0"><?= htmlspecialchars($request['title'], ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <div>
        <span class="badge bg-light text-dark border px-3 py-2">
            <?= count($quotes) ?> propuesta(s) técnica(s)
        </span>
    </div>
</div>

<!-- ========================================== -->
<!-- 9. GADDIEL: MÓDULO DE ESTIMACIÓN DINÁMICA  -->
<!-- ========================================== -->
<?php if (!empty($mlPrediction) && $mlPrediction['status'] !== 'error'): ?>
    <div class="card fixer-card mb-4 border-0 shadow-sm" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-2 mb-3">
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-2">
                    <i class="bi bi-cpu-fill me-1"></i> Análisis Inteligente de Fixer
                </span>
            </div>
            <div class="row align-items-center">
                <div class="col-md-6 mb-3 mb-md-0">
                    <h5 class="fw-bold mb-1">Tarifa Justa Sugerida</h5>
                    <p class="text-muted small mb-2">Basado en la categoría de la falla, prioridad, distancia y horario.</p>
                    <div class="d-flex align-items-end gap-3">
                        <h2 class="fw-bold text-success mb-0">$<?= number_format($mlPrediction['tarifa_sugerida'], 2) ?></h2>
                        <span class="text-muted mb-1 small">MXN</span>
                    </div>
                    <div class="mt-2 text-secondary small">
                        <i class="bi bi-graph-up-arrow me-1"></i>
                        Rango del mercado: <strong>$<?= number_format($mlPrediction['rango_mercado']['minimo'], 2) ?></strong> 
                        a <strong>$<?= number_format($mlPrediction['rango_mercado']['maximo'], 2) ?></strong>
                    </div>
                </div>
                <div class="col-md-6 border-md-start">
                    <h5 class="fw-bold mb-1">Tiempo Estimado</h5>
                    <p class="text-muted small mb-2">Tiempo de traslado y atención proyectado por nuestro modelo.</p>
                    <div class="d-flex align-items-center gap-3">
                        <h2 class="fw-bold text-primary mb-0">
                            <?php 
                                $minutos = $mlPrediction['tiempo_estimado_minutos'];
                                $horas = floor($minutos / 60);
                                $min_restantes = $minutos % 60;
                                echo $horas > 0 ? "{$horas}h {$min_restantes}m" : "{$min_restantes} min";
                            ?>
                        </h2>
                        <i class="bi bi-clock-history fs-1 text-primary opacity-50"></i>
                    </div>
                    <div class="mt-2 text-secondary small">
                        <i class="bi bi-info-circle me-1"></i>
                        Modelo: <strong><?= htmlspecialchars($mlPrediction['modelo_version']) ?></strong>
                    </div>
                </div>
            </div>
            <?php if ($mlPrediction['status'] === 'fallback'): ?>
                <div class="alert alert-warning py-2 mt-3 mb-0 small">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> 
                    Nota: El servidor de Machine Learning está desconectado. Se muestra una estimación de respaldo.
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<!-- FIN DEL MÓDULO GADDIEL -->

<?php if (empty($quotes)): ?>
    <div class="card fixer-card p-5 text-center">
        <i class="bi bi-clock-history text-muted fs-1 mb-2"></i>
        <h5 class="fw-bold">Aún no se reciben cotizaciones</h5>
        <p class="text-muted small mb-0">Los técnicos asignados han recibido tu solicitud y se encuentran elaborando su propuesta económica.</p>
    </div>
<?php else: ?>
    <!-- Form to compare up to 3 quotes -->
    <form method="GET" action="<?= Url::public('client/compare_quotes.php') ?>">
        <input type="hidden" name="request_id" value="<?= $request['id'] ?>">

        <div class="alert alert-info d-flex align-items-center justify-content-between shadow-sm mb-4">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-info-circle-fill fs-5"></i>
                <span class="small">Selecciona hasta 3 cotizaciones para compararlas lado a lado antes de tomar una decisión.</span>
            </div>
            <button type="submit" id="btn-compare-quotes" class="btn btn-fixer-primary btn-sm px-3" disabled>
                <i class="bi bi-layout-three-columns me-1"></i> Comparar (<span id="compare-count-badge">0</span>)
            </button>
        </div>

        <div class="row g-4">
            <?php foreach ($quotes as $q): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100 fixer-card <?= $q['status'] === 'accepted' ? 'border-success' : '' ?>">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="form-check">
                                <input class="form-check-input quote-compare-check" type="checkbox" name="quote_ids[]" value="<?= (int)$q['id'] ?>" id="quote_check_<?= (int)$q['id'] ?>" <?= in_array($q['status'], ['pending','accepted'], true) ? '' : 'disabled' ?>>
                                <label class="form-check-label small fw-semibold" for="quote_check_<?= $q['id'] ?>">
                                    Comparar
                                </label>
                            </div>
                            <?php if ($q['status'] === 'accepted'): ?>
                                <span class="badge bg-success">Seleccionada</span>
                            <?php elseif ($q['status'] === 'pending'): ?>
                                <span class="badge bg-light text-muted border">Vigente hasta <?= date('d/m/Y', strtotime($q['valid_until'])) ?></span>
                            <?php else: ?>
                                <span class="badge bg-secondary"><?= $q['status'] ?></span>
                            <?php endif; ?>
                        </div>

                        <!-- Technician Header -->
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <img src="<?= htmlspecialchars(Url::asset($q['avatar_url'] ?? 'img/avatars/default.svg'), ENT_QUOTES, 'UTF-8') ?>" 
                                 alt="<?= htmlspecialchars($q['first_name'], ENT_QUOTES, 'UTF-8') ?>" 
                                 class="rounded-circle border" style="width: 50px; height: 50px; object-fit: cover;">
                            <div>
                                <h6 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($q['first_name'] . ' ' . $q['last_name'], ENT_QUOTES, 'UTF-8') ?></h6>
                                <span class="text-muted small"><?= $q['years_experience'] ?> años de experiencia</span>
                                <div class="d-flex align-items-center gap-1 mt-1">
                                    <span class="rating-stars small"><i class="bi bi-star-fill"></i></span>
                                    <span class="fw-bold small"><?= number_format($q['avg_rating'], 1) ?></span>
                                    <span class="text-muted small">(<?= $q['review_count'] ?>)</span>
                                </div>
                            </div>
                        </div>

                        <!-- Price Highlight -->
                        <div class="p-3 bg-light rounded-3 text-center mb-3 border">
                            <span class="text-muted small d-block">Monto Propuesto</span>
                            <h3 class="fw-bold text-dark mb-0">$<?= number_format($q['amount'], 2) ?></h3>
                            <span class="text-muted" style="font-size: 0.75rem;">Estimado: <?= $q['estimated_duration_hours'] ?> hrs &bull; <?= $q['warranty_months'] ?> mes(es) garantía</span>
                        </div>

                        <!-- AI Summary -->
                        <?php if (!empty($q['ai_summary'])): ?>
                            <div class="fixer-ai-summary-box mb-3 small">
                                <span class="fixer-ai-badge mb-1"><i class="bi bi-cpu"></i> Resumen IA local</span>
                                <em>"<?= htmlspecialchars($q['ai_summary'], ENT_QUOTES, 'UTF-8') ?>"</em>
                            </div>
                        <?php endif; ?>

                        <!-- Scope -->
                        <div class="small text-secondary mb-3 flex-grow-1">
                            <strong>Alcance del trabajo:</strong>
                            <p class="mb-2"><?= nl2br(htmlspecialchars($q['scope_description'], ENT_QUOTES, 'UTF-8')) ?></p>

                            <?php if (!empty($q['materials_included'])): ?>
                                <div class="mb-1">
                                    <i class="bi bi-check-circle-fill text-success me-1"></i> <strong>Incluye:</strong> <?= htmlspecialchars($q['materials_included'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($q['materials_not_included'])): ?>
                                <div class="text-muted">
                                    <i class="bi bi-x-circle text-danger me-1"></i> <strong>No incluye:</strong> <?= htmlspecialchars($q['materials_not_included'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="pt-3 border-top mt-auto">
                            <?php if ($q['status'] === 'pending'): ?>
                                <a href="<?= Url::public('client/schedule_appointment.php?quote_id=' . $q['id']) ?>" class="btn btn-fixer-primary w-100">
                                    Elegir y Programar Cita
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </form>
<?php endif; ?>