<?php use App\Helpers\{Csrf, Url}; ?>
<div class="mb-4">
    <a href="<?= Url::public('client/appointment_tracking.php?id=' . (int)$appointment['id']) ?>" class="small text-decoration-none">← Regresar al seguimiento</a>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mt-2">
        <div><span class="small text-uppercase text-primary fw-bold">Tu opinión importa</span><h1 class="h3 fw-bold mb-1">Califica tu servicio</h1><p class="text-muted mb-0">Ayuda a otras personas a elegir con información de experiencias reales.</p></div>
        <span class="badge bg-success-subtle text-success">Servicio completado</span>
    </div>
</div>
<div class="row g-4">
    <div class="col-lg-4">
        <section class="card fixer-card p-4 h-100">
            <div class="small text-uppercase text-muted fw-semibold mb-2">Servicio recibido</div>
            <h2 class="h5 fw-bold"><?= htmlspecialchars($appointment['problem_title'], ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="text-muted mb-3">Atendido por <?= htmlspecialchars($appointment['tech_first_name'] . ' ' . $appointment['tech_last_name'], ENT_QUOTES, 'UTF-8') ?></p>
            <div class="border-top pt-3 small"><div class="d-flex justify-content-between mb-2"><span class="text-muted">Folio</span><strong><?= htmlspecialchars($appointment['folio'], ENT_QUOTES, 'UTF-8') ?></strong></div><div class="d-flex justify-content-between mb-2"><span class="text-muted">Fecha</span><strong><?= htmlspecialchars(date('d/m/Y', strtotime($appointment['scheduled_date']))) ?></strong></div><div class="d-flex justify-content-between"><span class="text-muted">Horario</span><strong><?= htmlspecialchars(substr($appointment['scheduled_time_start'],0,5) . '–' . substr($appointment['scheduled_time_end'],0,5)) ?></strong></div></div>
        </section>
    </div>
    <div class="col-lg-8">
        <section class="card fixer-card p-4">
            <?php if ($existing): ?>
                <div class="d-flex align-items-center gap-3 mb-3"><span class="fixer-stat-icon bg-success-subtle text-success"><i class="bi bi-check2-circle"></i></span><div><h2 class="h5 fw-bold mb-0">Ya compartiste tu opinión</h2><p class="small text-muted mb-0">Gracias por ayudar a mejorar la comunidad Fixer.</p></div></div>
                <div class="text-warning fs-4 mb-2"><?= str_repeat('★',(int)$existing['rating']) . str_repeat('☆',5-(int)$existing['rating']) ?></div>
                <p class="mb-3"><?= nl2br(htmlspecialchars($existing['comment'], ENT_QUOTES, 'UTF-8')) ?></p>
                <div class="row g-2 mb-3">
                    <?php foreach (['Puntualidad'=>'punctuality_rating','Calidad'=>'quality_rating','Limpieza'=>'cleanliness_rating','Comunicación'=>'communication_rating'] as $label=>$key): ?>
                        <?php if (!empty($existing[$key])): ?><div class="col-6 col-md-3"><div class="rounded-3 bg-light p-2"><small class="text-muted d-block"><?= $label ?></small><strong><?= (int)$existing[$key] ?>/5</strong></div></div><?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php if (!empty($existing['technician_reply'])): ?><div class="border-start border-3 border-primary ps-3 mt-3"><strong class="small">Respuesta del técnico</strong><p class="mb-1 mt-1"><?= nl2br(htmlspecialchars($existing['technician_reply'], ENT_QUOTES, 'UTF-8')) ?></p><small class="text-muted"><?= !empty($existing['replied_at']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($existing['replied_at']))) : '' ?></small></div><?php endif; ?>
            <?php else: ?>
                <form method="post" class="needs-validation" novalidate>
                    <?= Csrf::field() ?>
                    <input type="hidden" name="appointment_id" value="<?= (int)$appointment['id'] ?>">
                    <div class="mb-4">
                        <label for="rating" class="form-label fw-semibold">Calificación general</label>
                        <select class="form-select" id="rating" name="rating" required>
                            <option value="5" selected>5 — Excelente</option><option value="4">4 — Muy bueno</option><option value="3">3 — Bueno</option><option value="2">2 — Regular</option><option value="1">1 — Deficiente</option>
                        </select>
                    </div>
                    <h3 class="h6 fw-bold mb-3">Evalúa cada aspecto</h3>
                    <p class="small text-muted">Estas calificaciones ayudan a construir un perfil profesional más útil y equilibrado.</p>
                    <div class="row g-3 mb-4">
                        <?php foreach (['Puntualidad'=>'punctuality_rating','Calidad del trabajo'=>'quality_rating','Limpieza del área'=>'cleanliness_rating','Comunicación'=>'communication_rating'] as $label=>$key): ?>
                            <div class="col-sm-6"><label for="<?= $key ?>" class="form-label fw-semibold"><?= $label ?></label><select class="form-select" id="<?= $key ?>" name="<?= $key ?>" required><option value="5" selected>5 — Excelente</option><option value="4">4 — Muy bueno</option><option value="3">3 — Bueno</option><option value="2">2 — Regular</option><option value="1">1 — Deficiente</option></select></div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mb-3"><label for="comment" class="form-label fw-semibold">Cuéntanos tu experiencia</label><textarea class="form-control" id="comment" name="comment" rows="5" minlength="8" maxlength="1500" placeholder="¿El técnico llegó a tiempo? ¿Explicó el trabajo? ¿Dejó limpia el área? ¿El resultado cumplió tus expectativas?" required></textarea><div class="form-text">Entre 8 y 1500 caracteres. No incluyas teléfonos, domicilios ni información privada.</div></div>
                    <div class="d-flex align-items-start gap-2 small text-muted mb-3"><i class="bi bi-shield-check text-success"></i><span>Solo puedes publicar una reseña por servicio completado. Tu comentario podrá ser respondido públicamente por el técnico.</span></div>
                    <button class="btn btn-fixer-primary" type="submit"><i class="bi bi-send me-1"></i> Publicar reseña</button>
                </form>
            <?php endif; ?>
        </section>
    </div>
</div>
