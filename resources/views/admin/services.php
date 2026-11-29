<?php
use App\Helpers\{Csrf, Url};

$labels = ['confirmed' => 'Confirmada', 'in_transit' => 'En camino', 'in_progress' => 'En proceso', 'completed' => 'Completada', 'cancelled' => 'Cancelada'];
$next = ['confirmed' => ['in_transit', 'cancelled'], 'in_transit' => ['in_progress', 'cancelled'], 'in_progress' => ['completed', 'cancelled']];
$riskMeta = [
    'low' => ['Confiable', 'bg-success-subtle text-success', '🟢'],
    'medium' => ['Precaución', 'bg-warning-subtle text-warning-emphasis', '🟡'],
    'high' => ['Sospechosa / Falsa', 'bg-danger-subtle text-danger', '🔴'],
];
?>
<div class="mb-4"><h1 class="h3 fw-bold">Servicios y citas</h1><p class="text-muted">Supervisión de solicitudes, cotizaciones, estado de los servicios y riesgo ML de las citas.</p></div>

<div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
    <h2 class="h5">Solicitudes</h2>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Folio</th><th>Problema</th><th>Cliente</th><th>Urgencia</th><th>Cotizaciones</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach ($requests as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['folio']) ?></td>
                    <td><?= htmlspecialchars($r['title']) ?></td>
                    <td><?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) ?></td>
                    <td><?= htmlspecialchars($r['urgency_level']) ?></td>
                    <td><?= (int)$r['quote_count'] ?></td>
                    <td><?= htmlspecialchars($r['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 p-3">
    <h2 class="h5">Citas</h2>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Folio</th><th>Servicio</th><th>Cliente / Técnico</th><th>Fecha</th><th>Estado</th><th>Riesgo ML</th><th>Actualizar</th></tr></thead>
            <tbody>
            <?php foreach ($appointments as $a): ?>
                <?php
                    $appointmentId = (int)$a['id'];
                    $riskLabel = $a['fraud_risk_label'] ?? null;
                    $riskScore = isset($a['fraud_risk_score']) && $a['fraud_risk_score'] !== null ? (float)$a['fraud_risk_score'] : null;
                    $feedback = $a['is_verified_genuine'] ?? null;
                    $fraudDecoded = [];
                    if (!empty($a['fraud_factors'])) {
                        $decoded = json_decode((string)$a['fraud_factors'], true);
                        if (is_array($decoded)) $fraudDecoded = $decoded;
                    }
                    $fraudPayload = [
                        'score' => $riskScore,
                        'label' => $riskLabel,
                        'feedback' => $feedback,
                        'source' => $fraudDecoded['source'] ?? null,
                        'model_version' => $fraudDecoded['model_version'] ?? null,
                        'evaluated_at' => $fraudDecoded['evaluated_at'] ?? null,
                        'factors' => $fraudDecoded['factors'] ?? [],
                        'rule_path' => $fraudDecoded['rule_path'] ?? [],
                    ];
                    $fraudJson = json_encode($fraudPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
                ?>
                <tr>
                    <td><?= htmlspecialchars($a['folio']) ?></td>
                    <td><?= htmlspecialchars($a['title']) ?></td>
                    <td><?= htmlspecialchars($a['customer_name'] . ' / ' . $a['tech_name']) ?></td>
                    <td><?= htmlspecialchars(date('d/m/Y', strtotime($a['scheduled_date']))) ?></td>
                    <td><?= htmlspecialchars($labels[$a['status']] ?? $a['status']) ?></td>
                    <td>
                        <?php if ($riskLabel !== null && isset($riskMeta[$riskLabel])): ?>
                            <span class="badge <?= $riskMeta[$riskLabel][1] ?>"><?= $riskMeta[$riskLabel][2] . ' ' . htmlspecialchars($riskMeta[$riskLabel][0]) ?></span>
                            <div class="small text-muted"><?= number_format($riskScore * 100, 0) ?>% de riesgo</div>
                            <button type="button" class="btn btn-sm btn-fixer-outline mt-1" data-bs-toggle="modal" data-bs-target="#fraudModal" data-fraud-id="<?= $appointmentId ?>">
                                <i class="bi bi-diagram-3 me-1"></i>Ver explicación
                            </button>
                            <form method="post" class="d-inline">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="action" value="evaluate">
                                <input type="hidden" name="appointment_id" value="<?= $appointmentId ?>">
                                <button class="btn btn-sm btn-link p-0 mt-1 text-decoration-none" type="submit">Recalcular</button>
                            </form>
                        <?php else: ?>
                            <span class="badge bg-secondary-subtle text-secondary">Sin evaluar</span>
                            <form method="post" class="mt-1">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="action" value="evaluate">
                                <input type="hidden" name="appointment_id" value="<?= $appointmentId ?>">
                                <button class="btn btn-sm btn-fixer-outline" type="submit">Evaluar ahora</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($feedback !== null): ?>
                            <div class="mt-2">
                                <?php if ((int)$feedback === 1): ?>
                                    <span class="badge bg-success-subtle text-success">Feedback: legítima</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger">Feedback: falsa</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <form method="post" class="d-flex flex-wrap gap-1 mt-2">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="action" value="feedback">
                            <input type="hidden" name="appointment_id" value="<?= $appointmentId ?>">
                            <button class="btn btn-sm btn-outline-success" name="is_verified_genuine" value="1" type="submit" title="Validar como cita legítima"><i class="bi bi-check2-circle me-1"></i>Legítima</button>
                            <button class="btn btn-sm btn-outline-danger" name="is_verified_genuine" value="0" type="submit" title="Marcar como cita falsa"><i class="bi bi-x-circle me-1"></i>Falsa</button>
                        </form>
                        <script type="application/json" id="fraud-data-<?= $appointmentId ?>"><?= $fraudJson ?></script>
                    </td>
                    <td>
                        <?php if (!empty($next[$a['status']])): ?>
                            <form method="post" class="d-flex gap-1">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="appointment_id" value="<?= $appointmentId ?>">
                                <select class="form-select form-select-sm" name="status">
                                    <?php foreach ($next[$a['status']] as $st): ?>
                                        <option value="<?= $st ?>"><?= htmlspecialchars($labels[$st]) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm btn-fixer-primary">Guardar</button>
                            </form>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="fraudModal" tabindex="-1" aria-labelledby="fraudModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="fraudModalTitle">Explicación del riesgo ML</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="fraudSummary" class="alert alert-light border mb-3"></div>
                <h3 class="h6">Factores detectados</h3>
                <ul id="fraudFactors" class="small mb-3"></ul>
                <h3 class="h6">Ruta del árbol de decisión</h3>
                <div id="fraudPath" class="small text-muted"></div>
                <p id="fraudSource" class="small text-muted mt-3 mb-0"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-fixer-outline" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const modalElement = document.getElementById('fraudModal');
    if (!modalElement) return;
    const summary = document.getElementById('fraudSummary');
    const factorsList = document.getElementById('fraudFactors');
    const pathBox = document.getElementById('fraudPath');
    const sourceBox = document.getElementById('fraudSource');
    const labelNames = {low: 'Confiable', medium: 'Precaución', high: 'Sospechosa / Falsa'};

    const clear = (element) => { while (element.firstChild) element.removeChild(element.firstChild); };
    const addLine = (element, text) => {
        const line = document.createElement('div');
        line.textContent = text;
        element.appendChild(line);
    };

    document.querySelectorAll('[data-fraud-id]').forEach((button) => {
        button.addEventListener('click', () => {
            const id = button.getAttribute('data-fraud-id');
            const dataElement = document.getElementById('fraud-data-' + id);
            if (!dataElement) return;
            let data;
            try { data = JSON.parse(dataElement.textContent); } catch (error) { return; }

            clear(summary);
            clear(factorsList);
            clear(pathBox);

            const score = Number(data.score || 0);
            const label = labelNames[data.label] || 'Sin evaluar';
            let text = `Puntaje de riesgo: ${(score * 100).toFixed(0)}% · Clasificación: ${label}.`;
            if (data.feedback === 1 || data.feedback === '1') text += ' Retroalimentación: legítima.';
            else if (data.feedback === 0 || data.feedback === '0') text += ' Retroalimentación: falsa.';
            summary.textContent = text;

            if (Array.isArray(data.factors) && data.factors.length) {
                data.factors.forEach((factor) => {
                    const item = document.createElement('li');
                    item.textContent = factor;
                    factorsList.appendChild(item);
                });
            } else {
                const item = document.createElement('li');
                item.textContent = 'Sin factores relevantes registrados.';
                factorsList.appendChild(item);
            }

            if (Array.isArray(data.rule_path) && data.rule_path.length) {
                data.rule_path.forEach((rule) => addLine(pathBox, `• ${rule.description || rule.feature} (valor: ${rule.value}, corte: ${rule.threshold})`));
            } else {
                pathBox.textContent = 'La evaluación se generó con la heurística local; no hay ruta de árbol disponible.';
            }

            sourceBox.textContent = `Fuente: ${data.source || 'desconocida'} · Modelo: ${data.model_version || 'desconocido'}${data.evaluated_at ? ' · Evaluado: ' + data.evaluated_at : ''}`;
        });
    });
})();
</script>
