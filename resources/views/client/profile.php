<?php
use App\Helpers\Csrf;
use App\Helpers\Url;
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card fixer-card p-4 text-center">
            <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px; font-size: 2rem;">
                <?= strtoupper(substr($user['first_name'] ?? 'U', 0, 1)) ?>
            </div>
            <h4 class="fw-bold mb-1"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name'], ENT_QUOTES, 'UTF-8') ?></h4>
            <span class="badge bg-primary text-uppercase mb-3">Cliente Fixer</span>
            <p class="text-muted small mb-3"><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></p>

            <div class="d-grid gap-2 border-top pt-3">
                <a href="<?= Url::public('client/equipment.php') ?>" class="btn btn-fixer-outline btn-sm text-start">
                    <i class="bi bi-laptop me-2"></i> Mis Equipos
                </a>
                <a href="<?= Url::public('client/reminders.php') ?>" class="btn btn-fixer-outline btn-sm text-start">
                    <i class="bi bi-clock-history me-2"></i> Mis Recordatorios
                </a>
                <a href="<?= Url::public('logout.php') ?>" class="btn btn-outline-danger btn-sm text-start">
                    <i class="bi bi-box-arrow-right me-2"></i> Cerrar Sesión
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <!-- Addresses -->
        <div class="card fixer-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-geo-alt text-primary me-2"></i> Mis Direcciones de Servicio</h5>
                <button type="button" class="btn btn-sm btn-fixer-primary" data-bs-toggle="modal" data-bs-target="#modalAddAddress">
                    <i class="bi bi-plus-lg me-1"></i> Nueva Dirección
                </button>
            </div>

            <?php if (empty($addresses)): ?>
                <p class="text-muted small mb-0">No tienes direcciones guardadas aún.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($addresses as $addr): ?>
                        <div class="p-3 border rounded-3 d-flex justify-content-between align-items-center bg-white">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <strong class="text-dark"><?= htmlspecialchars($addr['label'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <?php if ($addr['is_default']): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle small">Predeterminada</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-muted small mb-0">
                                    <?= htmlspecialchars($addr['street_address'] . ($addr['interior_number'] ? ' ' . $addr['interior_number'] : '') . ', ' . $addr['neighborhood'] . ', ' . $addr['city'] . ', C.P. ' . $addr['postal_code'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <?php if (!empty($addr['reference_notes'])): ?>
                                    <span class="text-secondary small fst-italic">Ref: <?= htmlspecialchars($addr['reference_notes'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                                <div class="small mt-1 <?= !empty($addr['latitude']) && !empty($addr['longitude']) ? 'text-success' : 'text-warning-emphasis' ?>">
                                    <i class="bi bi-geo-alt me-1"></i><?= !empty($addr['latitude']) && !empty($addr['longitude']) ? (!empty($addr['coordinates_is_approximate']) ? 'Ubicación aproximada de demostración' : 'Ubicación disponible para seguimiento en mapa') : 'Sin coordenadas: añade un punto al registrar la dirección' ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Nueva Dirección -->
<div class="modal fade" id="modalAddAddress" tabindex="-1" aria-labelledby="modalAddAddressLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="modalAddAddressLabel">Agregar Dirección de Servicio</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form method="POST" action="<?= Url::public('client/profile.php') ?>">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="add_address">

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Etiqueta (Ej: Casa, Oficina, Taller) *</label>
                        <input type="text" class="form-control" name="label" placeholder="Casa" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-8">
                            <label class="form-label small fw-semibold">Calle y Número Exterior *</label>
                            <input type="text" class="form-control" name="street_address" placeholder="Av. Insurgentes Sur 1450" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Int / Depto</label>
                            <input type="text" class="form-control" name="interior_number" placeholder="Depto 302">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Colonia *</label>
                            <input type="text" class="form-control" name="neighborhood" placeholder="Actipan" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Alcaldía / Municipio *</label>
                            <input type="text" class="form-control" name="city" placeholder="Benito Juárez" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Código Postal *</label>
                            <input type="text" class="form-control" name="postal_code" placeholder="03230" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Estado *</label>
                            <input type="text" class="form-control" name="state" value="Ciudad de México" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Referencias de Ubicación</label>
                        <input type="text" class="form-control" name="reference_notes" placeholder="Entre calles, color de fachada o zaguán...">
                    </div>
                    <div class="border rounded-3 p-3">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                            <div><strong class="small">Ubicación para el mapa</strong><p class="small text-muted mb-0">El punto se comparte con el técnico únicamente para atender este servicio.</p></div>
                            <button type="button" class="btn btn-sm btn-fixer-outline" id="detectAddressLocation"><i class="bi bi-crosshair me-1"></i> Usar mi ubicación</button>
                        </div>
                        <div id="addressLocationMap" class="fixer-location-picker" role="application" aria-label="Seleccionar ubicación de servicio en el mapa"></div>
                        <input type="hidden" name="latitude" id="addressLatitude">
                        <input type="hidden" name="longitude" id="addressLongitude">
                        <input type="hidden" name="coordinates_source" id="addressCoordinateSource" value="manual">
                        <div id="addressCoordinateStatus" class="small text-muted mt-2">Toca el mapa o mueve el marcador para seleccionar el domicilio. También puedes dejarlo vacío.</div>
                    </div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-fixer-outline" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-fixer-primary">Guardar Dirección</button>
                </div>
            </form>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous">
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous"></script>
<script>
(() => {
    const modal = document.getElementById('modalAddAddress');
    const mapElement = document.getElementById('addressLocationMap');
    if (!modal || !mapElement) return;
    const latInput = document.getElementById('addressLatitude');
    const lngInput = document.getElementById('addressLongitude');
    const sourceInput = document.getElementById('addressCoordinateSource');
    const status = document.getElementById('addressCoordinateStatus');
    const detect = document.getElementById('detectAddressLocation');
    let map = null, marker = null;
    const defaultPoint = <?= json_encode(array_values($maps['default_center'] ?? [19.4326, -99.1332])) ?>;
    const tileUrl = <?= json_encode($maps['tile_url'] ?? 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', JSON_UNESCAPED_SLASHES) ?>;
    const tileAttribution = <?= json_encode($maps['tile_attribution'] ?? '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>', JSON_UNESCAPED_SLASHES) ?>;
    const defaultZoom = <?= (int)($maps['default_zoom'] ?? 12) ?>;
    function setPoint(lat, lng, label, source = 'manual') {
        const point = [Number(lat), Number(lng)];
        latInput.value = point[0].toFixed(7);
        lngInput.value = point[1].toFixed(7);
        sourceInput.value = source;
        if (!marker) marker = L.marker(point, {draggable:true}).addTo(map);
        else marker.setLatLng(point);
        marker.off('dragend').on('dragend', () => { const p = marker.getLatLng(); setPoint(p.lat, p.lng, 'Punto ajustado manualmente.'); });
        map.setView(point, Math.max(map.getZoom(), 16));
        status.textContent = label + ' Coordenadas: ' + latInput.value + ', ' + lngInput.value;
    }
    modal.addEventListener('shown.bs.modal', () => {
        if (!window.L) { status.textContent = 'No se pudo cargar Leaflet. Puedes dejar las coordenadas vacías y continuar.'; return; }
        if (!map) {
            map = L.map(mapElement).setView(defaultPoint, defaultZoom);
            L.tileLayer(tileUrl, { maxZoom:19, attribution:tileAttribution, crossOrigin:true }).addTo(map);
            map.on('click', e => setPoint(e.latlng.lat, e.latlng.lng, 'Ubicación seleccionada en el mapa.'));
        }
        setTimeout(() => map.invalidateSize(), 150);
    });
    detect?.addEventListener('click', () => {
        if (!navigator.geolocation) { status.textContent = 'Este navegador no permite obtener la ubicación.'; return; }
        detect.disabled = true; status.textContent = 'Solicitando permiso de ubicación al navegador...';
        navigator.geolocation.getCurrentPosition(pos => { setPoint(pos.coords.latitude, pos.coords.longitude, 'Ubicación detectada con tu permiso.', 'browser_gps'); detect.disabled = false; }, err => {
            status.textContent = err.code === 1 ? 'No se concedió el permiso. Puedes seleccionar el punto manualmente.' : 'No se pudo obtener la ubicación. Puedes seleccionar el punto manualmente.';
            detect.disabled = false;
        }, {enableHighAccuracy:true, timeout:12000, maximumAge:60000});
    });
})();
</script>
