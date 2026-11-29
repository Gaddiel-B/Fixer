<?php
use App\Helpers\{Csrf, Url};

$items = [
    ['Ollama + Llama 3.2 1B', 'Modelo local para diagnóstico y resumen de reseñas', $ollama],
    ['Servicio ML Python (PyTorch + TensorFlow)', 'Prioridad de fallas, pronóstico de demanda y árbol de citas sospechosas', $ml],
    ['n8n', 'Automatización de resúmenes y recordatorios', $n8n],
];

$fraudAvailable = is_array($fraud ?? null);
$report = $fraudAvailable && is_array($fraud['metrics'] ?? null) ? $fraud['metrics'] : [];
$metrics = is_array($report['metrics'] ?? null) ? $report['metrics'] : [];
$trainedAt = $report['trained_at'] ?? null;
$dataSourceLabels = [
    'real_feedback' => 'Solo retroalimentación real',
    'hybrid_synthetic_demo' => 'Híbrido: feedback real + dataset DEMO',
    'synthetic_demo' => 'Dataset DEMO (sin feedback real suficiente)',
];
$formatPercent = static function ($value): string {
    return is_numeric($value) ? number_format((float)$value * 100, 1) . '%' : '—';
};
?>
<div class="mb-4">
    <h1 class="h3 fw-bold">Inteligencia artificial e integraciones</h1>
    <p class="text-muted">Estado detectado desde el servidor PHP de Fixer. Las pruebas requieren que los servicios estén iniciados en tu PC.</p>
</div>

<div class="row g-3">
    <?php foreach ($items as $it): ?>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="d-flex justify-content-between gap-2">
                    <h2 class="h5"><?= htmlspecialchars($it[0]) ?></h2>
                    <span class="badge <?= $it[2] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= $it[2] ? 'Disponible' : 'Sin conexión' ?></span>
                </div>
                <p class="text-muted mb-0"><?= htmlspecialchars($it[1]) ?></p>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card border-0 shadow-sm rounded-4 p-4 mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <span class="small text-uppercase text-primary fw-bold">Detección de citas falsas</span>
            <h2 class="h5 mt-1 mb-1">Árbol de decisión supervisado</h2>
            <p class="text-muted mb-0">Clasifica cada cita como confiable, precaución o sospechosa, y explica los factores que influyeron en la decisión.</p>
        </div>
        <?php if (!$fraudAvailable): ?>
            <span class="badge bg-secondary-subtle text-secondary">Microservicio ML no disponible</span>
        <?php elseif (!empty($fraud['loaded'])): ?>
            <span class="badge bg-success-subtle text-success">Modelo cargado</span>
        <?php elseif (!empty($fraud['available'])): ?>
            <span class="badge bg-warning-subtle text-warning-emphasis">Modelo entrenado, sin cargar</span>
        <?php else: ?>
            <span class="badge bg-danger-subtle text-danger">Modelo sin entrenar</span>
        <?php endif; ?>
    </div>

    <?php if (!$fraudAvailable): ?>
        <div class="alert alert-warning mt-3 mb-0">
            No se pudo consultar el microservicio ML. Verifica que el contenedor <code>ml</code> esté iniciado con <code>docker compose up -d</code>.
            Mientras tanto, el sistema usa la heurística local de respaldo y las citas no se quedan sin evaluación.
        </div>
    <?php else: ?>
        <div class="row g-3 mt-3">
            <div class="col-md-4">
                <div class="p-3 rounded-3 bg-light h-100">
                    <span class="small text-muted d-block">Archivo del modelo</span>
                    <strong><?= htmlspecialchars((string)($fraud['model'] ?? 'fake_appointment_tree.joblib')) ?></strong>
                    <div class="small text-muted mt-1">scikit-learn instalado: <?= !empty($fraud['installed']) ? 'sí' : 'no' ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3 bg-light h-100">
                    <span class="small text-muted d-block">Último entrenamiento</span>
                    <strong><?= $trainedAt ? htmlspecialchars(date('d/m/Y H:i', strtotime((string)$trainedAt))) : 'Sin registro' ?></strong>
                    <div class="small text-muted mt-1"><?= htmlspecialchars($dataSourceLabels[$report['data_source'] ?? ''] ?? 'Sin datos de entrenamiento') ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3 bg-light h-100">
                    <span class="small text-muted d-block">Muestras usadas</span>
                    <strong><?= isset($report['samples']) ? (int)$report['samples'] : 0 ?></strong>
                    <div class="small text-muted mt-1">
                        Reales: <?= (int)($report['real_feedback_samples'] ?? 0) ?> ·
                        Débiles: <?= (int)($report['weak_completed_samples'] ?? 0) ?> ·
                        DEMO: <?= (int)($report['synthetic_samples'] ?? 0) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mt-1">
            <?php
            $metricCards = [
                ['Exactitud', $metrics['accuracy'] ?? null],
                ['Precisión', $metrics['precision'] ?? null],
                ['Sensibilidad', $metrics['recall'] ?? null],
                ['F1', $metrics['f1'] ?? null],
            ];
            foreach ($metricCards as $card): ?>
                <div class="col-6 col-lg-3">
                    <div class="p-3 rounded-3 border h-100">
                        <span class="small text-muted d-block"><?= htmlspecialchars($card[0]) ?></span>
                        <strong class="fs-5"><?= $formatPercent($card[1]) ?></strong>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($report['note'])): ?>
            <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle me-1"></i><?= htmlspecialchars((string)$report['note']) ?></p>
        <?php endif; ?>

        <div class="d-flex flex-wrap align-items-center gap-3 mt-3">
            <form method="post" class="d-inline">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="retrain_fraud">
                <button class="btn btn-fixer-primary" type="submit" <?= $ml ? '' : 'disabled' ?>>
                    <i class="bi bi-arrow-repeat me-1"></i>Re-entrenar modelo
                </button>
            </form>
            <span class="small text-muted">Usa el feedback de administración y el dataset DEMO cuando aún no hay suficientes etiquetas reales.</span>
        </div>
        <p class="small text-muted mt-2 mb-0">Equivalente por terminal: <code>docker compose exec ml python train_models.py decision_tree</code></p>
    <?php endif; ?>
</div>

<div class="card border-0 shadow-sm rounded-4 p-4 mt-4">
    <h2 class="h5">Configuración del modelo local Ollama</h2>
    <p>Modelo configurado: <strong><?= htmlspecialchars($model) ?></strong></p>
    <p class="small text-muted">El modelo debe existir en Ollama. Ejecuta <code>docker exec ollama ollama list</code> para verificarlo si usas el contenedor Docker.</p>
    <a href="https://ollama.com/library/llama3.2" target="_blank" rel="noopener" class="btn btn-fixer-outline btn-sm align-self-start">Documentación de Ollama</a>
</div>
