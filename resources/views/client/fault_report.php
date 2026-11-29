<?php
use App\Helpers\Csrf;
use App\Helpers\Url;
?>
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card fixer-card p-4">
            <div class="mb-4">
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle mb-2">Servicio Correctivo</span>
                <h3 class="fw-bold mb-1">Reportar una Falla o Avería</h3>
                <p class="text-muted small mb-0">Describe el problema para recibir cotizaciones de técnicos profesionales calificados</p>
            </div>

            <!-- Dynamic AI Safety / Preliminary Diagnosis Banner (Interactive) -->
            <div id="ai-diagnosis-container" class="mb-4 d-none">
                <div id="ai-diagnosis-card" class="card border p-3 rounded-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary"><i class="bi bi-cpu"></i> ASISTENCIA PRELIMINAR IA</span>
                            <span id="ai-source-badge" class="badge bg-light text-muted border">IA local · Ollama</span>
                        </div>
                        <button type="button" class="btn-close btn-sm" onclick="closeAiBanner()"></button>
                    </div>
                    <div id="ai-diagnosis-body" class="small">
                        <!-- Loaded dynamically -->
                    </div>
                    <div class="mt-2 text-muted" style="font-size: 0.72rem;">
                        <i class="bi bi-info-circle me-1"></i> Sugerencia generada por IA; el diagnóstico y presupuesto definitivos corresponden al técnico profesional.
                    </div>
                </div>
            </div>

            <form method="POST" action="<?= Url::public('client/fault_report.php') ?>" enctype="multipart/form-data">
                <?= Csrf::field() ?>

                <div class="row g-3">
                    <!-- Linked Equipment (required) -->
                    <div class="col-md-6">
                        <label for="equipment_id" class="form-label small fw-semibold">Equipo Afectado *</label>
                        <select class="form-select" id="equipment_id" name="equipment_id" required>
                            <option value="">Selecciona el equipo afectado</option>
                            <?php foreach ($equipments as $eq): ?>
                                <option value="<?= (int)$eq['id'] ?>" data-equipment-title="<?= htmlspecialchars(\App\Models\Equipment::displayTitle($eq), ENT_QUOTES, 'UTF-8') ?>" <?= (isset($selectedEquipmentId) && (int)$selectedEquipmentId === (int)$eq['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(\App\Models\Equipment::displayTitle($eq) . ' — ' . ($eq['category_name'] ?? 'Equipo'), ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text small">Seleccionar un equipo es obligatorio para mantener su historial y sus mantenimientos vinculados al reporte.</div>
                        <a class="small d-inline-block mt-2" href="<?= Url::public('client/equipment_add.php?return_to=fault-report') ?>"><i class="bi bi-plus-circle me-1"></i>¿No aparece en la lista? Registrar un equipo nuevo</a>
                    </div>

                    <!-- Category -->
                    <div class="col-md-6">
                        <label for="category_id" class="form-label small fw-semibold">Categoría del Problema *</label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <option value="">Seleccione especialidad</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= (isset($_POST['category_id']) && (int)$_POST['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Title -->
                    <div class="col-12">
                        <label for="title" class="form-label small fw-semibold">Título del Problema o Avería *</label>
                        <input type="text" class="form-control" id="title" name="title" 
                               value="<?= htmlspecialchars($_POST['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" 
                               placeholder="Ej: Falla de encendido en Laptop Dell XPS 15..." required>
                    </div>

                    <!-- Description -->
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="description" class="form-label small fw-semibold mb-0">Descripción Detallada del Síntoma *</label>
                            <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 text-primary small" id="btn-ai-assist">
                                <i class="bi bi-stars"></i> Orientación preliminar IA
                            </button>
                        </div>
                        <textarea class="form-control" id="description" name="description" rows="4" 
                                  placeholder="Explica qué ocurre, desde cuándo, ruidos anómalos o comportamientos inusuales..." required><?= htmlspecialchars($_POST['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <!-- Urgency Level -->
                    <div class="col-md-6">
                        <label for="urgency_level" class="form-label small fw-semibold">Nivel de Urgencia *</label>
                        <select class="form-select" id="urgency_level" name="urgency_level" required>
                            <option value="low">Baja (Revisión programada en próximos días)</option>
                            <option value="medium" selected>Media (Atención regular requerida)</option>
                            <option value="high">Alta (Afecta el uso normal de instalaciones)</option>
                            <option value="urgent">Urgente (Riesgo o fuga inminente)</option>
                        </select>
                    </div>

                    <!-- Service Address -->
                    <div class="col-md-6">
                        <label for="address_id" class="form-label small fw-semibold">Dirección de Atención *</label>
                        <select class="form-select" id="address_id" name="address_id" required>
                            <?php if (empty($addresses)): ?>
                                <option value="">Sin direcciones registradas (Por favor agregue una en su perfil)</option>
                            <?php else: ?>
                                <?php foreach ($addresses as $addr): ?>
                                    <option value="<?= $addr['id'] ?>">
                                        <?= htmlspecialchars($addr['label'] . ' — ' . $addr['street_address'] . ', ' . $addr['neighborhood'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <!-- Preferred Schedule -->
                    <div class="col-md-6">
                        <label for="preferred_schedule" class="form-label small fw-semibold">Disponibilidad Horaria Preferida</label>
                        <input type="text" class="form-control" id="preferred_schedule" name="preferred_schedule" 
                               value="<?= htmlspecialchars($_POST['preferred_schedule'] ?? '', ENT_QUOTES, 'UTF-8') ?>" 
                               placeholder="Ej: Mañanas 9:00 - 13:00, Sábado por la tarde...">
                    </div>

                    <!-- Photos -->
                    <div class="col-md-6">
                        <label for="photos" class="form-label small fw-semibold">Fotografías o Evidencias (Opcional)</label>
                        <input type="file" class="form-control" id="photos" name="photos[]" multiple accept="image/jpeg,image/png,image/webp">
                        <div class="form-text small">Formatos permitidos: JPG, PNG, WEBP (máx. 5 MB).</div>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                    <a href="<?= Url::public('client/dashboard.php') ?>" class="btn btn-fixer-outline">Cancelar</a>
                    <button type="submit" class="btn btn-fixer-primary px-4">
                        <i class="bi bi-send me-1"></i> Publicar Reporte y Solicitar Cotizaciones
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const fixerCsrfToken = document.querySelector('input[name="csrf_token"]')?.value || '';
const equipmentSelect = document.getElementById('equipment_id');
const faultTitle = document.getElementById('title');
const applyEquipmentTitle = () => {
    const option = equipmentSelect?.selectedOptions?.[0];
    const equipmentTitle = option?.dataset?.equipmentTitle;
    if (equipmentTitle && (!faultTitle.value.trim() || faultTitle.dataset.autogenerated === '1')) {
        faultTitle.value = 'Falla en ' + equipmentTitle;
        faultTitle.dataset.autogenerated = '1';
    } else if (!option?.value && faultTitle.dataset.autogenerated === '1') {
        faultTitle.value = '';
        delete faultTitle.dataset.autogenerated;
    }
};
equipmentSelect?.addEventListener('change', applyEquipmentTitle);
faultTitle?.addEventListener('input', () => { if (faultTitle.dataset.autogenerated === '1') delete faultTitle.dataset.autogenerated; });
applyEquipmentTitle();
document.getElementById('btn-ai-assist')?.addEventListener('click', async () => {
    const desc = document.getElementById('description').value.trim();
    const catSelect = document.getElementById('category_id');
    const catName = catSelect.options[catSelect.selectedIndex]?.text || 'General';
    const urgency = document.getElementById('urgency_level').value;
    if (!desc) { alert('Por favor describe primero el síntoma antes de consultar la orientación de IA.'); return; }
    const container = document.getElementById('ai-diagnosis-container');
    const body = document.getElementById('ai-diagnosis-body');
    const card = document.getElementById('ai-diagnosis-card');
    container.classList.remove('d-none');
    body.textContent = 'Analizando reporte con IA local Ollama y reglas de seguridad...';
    try {
        const formData = new FormData();
        formData.append('category', catName);
        formData.append('equipment', document.querySelector('#equipment_id option:checked')?.text || 'Equipo general');
        formData.append('description', desc);
        formData.append('urgency', urgency);
        formData.append('csrf_token', fixerCsrfToken);
        const resp = await fetch('<?= Url::public('api/ai_diagnosis.php') ?>', { method: 'POST', body: formData, headers: {'Accept':'application/json'} });
        const data = await resp.json();
        if (!resp.ok) throw new Error(data.error || 'El servicio no pudo responder.');
        body.replaceChildren();
        if (data.is_critical_hazard) {
            card.className = 'card border-danger bg-danger-subtle p-3 rounded-3';
            const warning=document.createElement('div'); warning.className='text-danger fw-bold mb-1'; warning.textContent=data.precaucion_seguridad || 'Se detectó un riesgo de seguridad.'; body.appendChild(warning);
            const specialist=document.createElement('div'); specialist.className='text-danger-emphasis'; specialist.textContent='Especialidad requerida: '+(data.especialidad_recomendada||'Servicio de emergencia'); body.appendChild(specialist);
            document.getElementById('urgency_level').value='urgent';
        } else {
            card.className = 'card border-success-subtle bg-success-subtle p-3 rounded-3';
            const summary=document.createElement('p'); summary.className='mb-2'; summary.textContent='Prioridad sugerida: '+(data.prioridad_sugerida||'medium')+' · Especialidad: '+(data.especialidad_recomendada||catName); body.appendChild(summary);
            const caution=document.createElement('p'); caution.textContent=data.precaucion_seguridad||''; body.appendChild(caution);
            if (Array.isArray(data.preguntas_aclaratorias) && data.preguntas_aclaratorias.length) {
                const heading=document.createElement('strong'); heading.textContent='Preguntas útiles para el técnico:'; body.appendChild(heading);
                const list=document.createElement('ul'); list.className='mb-1 ps-3';
                data.preguntas_aclaratorias.slice(0,3).forEach(q=>{const li=document.createElement('li');li.textContent=String(q);list.appendChild(li);}); body.appendChild(list);
            }
            if (['low','medium','high','urgent'].includes(data.prioridad_sugerida)) document.getElementById('urgency_level').value=data.prioridad_sugerida;
        }
        const source=document.getElementById('ai-source-badge'); if(source) source.textContent=data.source==='ollama_local'?'IA local (Ollama)' :(data.source==='safety_rules'?'Reglas de seguridad':'Reglas de respaldo');
    } catch (e) {
        body.textContent='Servicio de IA local en espera. '+(e.message||'Puedes continuar enviando tu reporte con normalidad.');
        card.className='card border p-3 rounded-3';
    }
});
function closeAiBanner(){document.getElementById('ai-diagnosis-container')?.classList.add('d-none');}
</script>
