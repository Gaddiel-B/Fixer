<?php use App\Helpers\Url; ?>
<?php
$labels = ['confirmed'=>'Confirmada','in_transit'=>'Técnico en camino','in_progress'=>'Trabajo en proceso','completed'=>'Servicio terminado','cancelled'=>'Cancelada'];
$destinationLat = $appointment['destination_latitude'] !== null ? (float)$appointment['destination_latitude'] : null;
$destinationLng = $appointment['destination_longitude'] !== null ? (float)$appointment['destination_longitude'] : null;
$hasDestination = $destinationLat !== null && $destinationLng !== null;
$tileUrl = (string)($maps['tile_url'] ?? 'https://tile.openstreetmap.org/{z}/{x}/{y}.png');
$tileAttribution = (string)($maps['tile_attribution'] ?? '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>');
$routingUrl = rtrim((string)($maps['routing_url'] ?? 'https://router.project-osrm.org/route/v1/driving'), '/');
$defaultCenter = $maps['default_center'] ?? [19.4326, -99.1332];
$defaultZoom = (int)($maps['default_zoom'] ?? 12);
?>
<div class="mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div><a href="<?= Url::public('client/appointments.php') ?>" class="small text-decoration-none">← Mis citas</a><h1 class="h3 fw-bold mt-2 mb-1">Seguimiento de servicio</h1><p class="text-muted mb-0">Folio <?= htmlspecialchars($appointment['folio'], ENT_QUOTES, 'UTF-8') ?></p></div>
    <span class="badge rounded-pill bg-primary-subtle text-primary px-3 py-2"><?= htmlspecialchars($labels[$appointment['status']] ?? $appointment['status'], ENT_QUOTES, 'UTF-8') ?></span>
</div>
<div class="card fixer-card p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div><span class="small text-uppercase text-primary fw-semibold">Servicio asignado</span><h2 class="h5 fw-bold mt-1 mb-1"><?= htmlspecialchars($appointment['problem_title'], ENT_QUOTES, 'UTF-8') ?></h2><p class="text-muted mb-1">Técnico: <?= htmlspecialchars($appointment['tech_first_name'].' '.$appointment['tech_last_name'], ENT_QUOTES, 'UTF-8') ?></p><p class="text-muted mb-0"><?= htmlspecialchars($appointment['category_name'], ENT_QUOTES, 'UTF-8') ?></p></div>
        <div class="text-start text-lg-end"><span class="small text-muted d-block">Costo acordado</span><strong class="fs-5">$<?= number_format((float)$appointment['quote_amount'],2) ?> MXN</strong></div>
    </div>
    <hr>
    <div class="row g-3">
        <div class="col-sm-4"><small class="text-muted">Fecha</small><div class="fw-semibold"><?= htmlspecialchars(date('d/m/Y',strtotime($appointment['scheduled_date'])), ENT_QUOTES, 'UTF-8') ?></div></div>
        <div class="col-sm-4"><small class="text-muted">Horario</small><div class="fw-semibold"><?= htmlspecialchars(substr($appointment['scheduled_time_start'],0,5).'–'.substr($appointment['scheduled_time_end'],0,5), ENT_QUOTES, 'UTF-8') ?></div></div>
        <div class="col-sm-4"><small class="text-muted">Contacto del técnico</small><div class="fw-semibold"><?php if (!empty($appointment['tech_phone'])): ?><a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/','',$appointment['tech_phone']), ENT_QUOTES, 'UTF-8') ?>" class="text-decoration-none"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($appointment['tech_phone'], ENT_QUOTES, 'UTF-8') ?></a><?php else: ?>No disponible<?php endif; ?></div></div>
        <div class="col-12"><small class="text-muted">Dirección del servicio</small><div><?= htmlspecialchars(trim($appointment['street_address'].' '.$appointment['interior_number'].', '.$appointment['neighborhood'].', '.$appointment['city'].', '.$appointment['state']), ENT_QUOTES, 'UTF-8') ?></div></div>
    </div>
</div>

<div class="card fixer-card p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div><h2 class="h5 fw-bold mb-1"><i class="bi bi-map text-primary me-1"></i> Mapa de seguimiento</h2><p class="small text-muted mb-0">La ubicación del técnico solo aparece cuando él activa voluntariamente la compartición durante el traslado.</p></div>
        <span class="badge bg-light text-dark" id="trackingState">Consultando seguimiento…</span>
    </div>
    <div id="fixerTrackingMap" class="fixer-map rounded-4" role="img" aria-label="Mapa de seguimiento de servicio"></div>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <div class="small text-muted" id="trackingMessage" aria-live="polite">Preparando el mapa…</div>
        <div class="small fw-semibold" id="routeSummary"></div>
    </div>
    <div class="alert alert-info small mt-3 mb-0" id="mapPrivacyNote"><i class="bi bi-shield-check me-1"></i> El mapa no guarda un historial de recorridos. La ubicación se elimina al detener la compartición o terminar/cancelar el servicio.</div>
    <?php if (!$hasDestination): ?><div class="alert alert-warning small mt-3 mb-0">Esta dirección no tiene coordenadas. Pide al cliente que abra su perfil y marque el punto exacto de entrega en el mapa para habilitar la ruta.</div><?php elseif (!empty($appointment['coordinates_is_approximate'])): ?><div class="alert alert-warning small mt-3 mb-0">El marcador del destino es aproximado y se utiliza únicamente para demostración; no debe usarse como indicación para llegar al domicilio.</div><?php endif; ?>
</div>

<div class="card fixer-card p-3 p-lg-4">
    <h2 class="h5 fw-bold">Historial del servicio</h2>
    <?php if (empty($appointment['status_history'])): ?><p class="text-muted mb-0">Todavía no hay cambios registrados.</p><?php else: ?><ol class="list-group list-group-numbered list-group-flush mt-2"><?php foreach ($appointment['status_history'] as $h): ?><li class="list-group-item px-0"><strong><?= htmlspecialchars($labels[$h['new_status']] ?? $h['new_status'], ENT_QUOTES, 'UTF-8') ?></strong><div class="small text-muted"><?= htmlspecialchars(date('d/m/Y H:i',strtotime($h['created_at'])), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($h['first_name'].' '.$h['last_name'], ENT_QUOTES, 'UTF-8') ?></div><?php if (!empty($h['comment'])): ?><div class="small mt-1"><?= htmlspecialchars($h['comment'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?></li><?php endforeach; ?></ol><?php endif; ?>
    <?php if ($appointment['status'] === 'completed' && empty($appointment['review_id'])): ?><a class="btn btn-fixer-primary mt-3" href="<?= Url::public('client/review_service.php?appointment_id='.(int)$appointment['id']) ?>">Calificar servicio</a><?php endif; ?>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(() => {
    const mapElement = document.getElementById('fixerTrackingMap');
    const stateElement = document.getElementById('trackingState');
    const messageElement = document.getElementById('trackingMessage');
    const routeElement = document.getElementById('routeSummary');
    if (!mapElement || !window.L) { if (messageElement) messageElement.textContent = 'No se pudo cargar el mapa. Comprueba tu conexión a Internet.'; return; }

    const appointmentId = <?= (int)$appointment['id'] ?>;
    const status = <?= json_encode((string)$appointment['status']) ?>;
    const endpoint = <?= json_encode(Url::public('api/appointment_location.php?id='.(int)$appointment['id']), JSON_UNESCAPED_SLASHES) ?>;
    const tileUrl = <?= json_encode($tileUrl, JSON_UNESCAPED_SLASHES) ?>;
    const attribution = <?= json_encode($tileAttribution, JSON_UNESCAPED_SLASHES) ?>;
    const routingUrl = <?= json_encode($routingUrl, JSON_UNESCAPED_SLASHES) ?>;
    const defaultCenter = <?= json_encode(array_values($defaultCenter)) ?>;
    const defaultZoom = <?= max(3, min(18, $defaultZoom)) ?>;
    const destination = <?= json_encode($hasDestination ? ['lat'=>$destinationLat,'lng'=>$destinationLng] : null) ?>;
    const destinationApproximate = <?= !empty($appointment['coordinates_is_approximate']) ? 'true' : 'false' ?>;
    const map = L.map(mapElement, {scrollWheelZoom:false}).setView(destination ? [destination.lat,destination.lng] : defaultCenter, destination ? 14 : defaultZoom);
    L.tileLayer(tileUrl, {maxZoom:19, attribution, crossOrigin:true}).addTo(map);

    let destinationMarker = null;
    let technicianMarker = null;
    let routeLine = null;
    let pollingTimer = null;
    let lastRouteKey = '';
    if (destination) {
        destinationMarker = L.marker([destination.lat,destination.lng]).addTo(map).bindPopup(destinationApproximate ? 'Destino aproximado (DEMO)' : 'Dirección del servicio');
    }
    const setState = (text, mode='secondary') => { stateElement.textContent=text; stateElement.className='badge rounded-pill bg-'+mode+'-subtle text-'+mode; };
    const setMessage = text => { messageElement.textContent=text; };
    const drawRoute = async (lat,lng) => {
        if (!destination || !routingUrl) return;
        const key = `${lat.toFixed(4)},${lng.toFixed(4)}>${destination.lat.toFixed(4)},${destination.lng.toFixed(4)}`;
        if (key === lastRouteKey) return;
        lastRouteKey = key;
        try {
            const url = `${routingUrl}/${lng},${lat};${destination.lng},${destination.lat}?overview=full&geometries=geojson&steps=false`;
            const response = await fetch(url, {headers:{'Accept':'application/json'}});
            if (!response.ok) throw new Error('No se pudo calcular la ruta.');
            const data = await response.json();
            if (data.code !== 'Ok' || !data.routes || !data.routes[0]) throw new Error('No hay una ruta disponible entre los puntos.');
            const route = data.routes[0];
            const points = route.geometry.coordinates.map(point => [point[1],point[0]]);
            if (routeLine) routeLine.remove();
            routeLine = L.polyline(points, {color:'#2563eb',weight:5,opacity:.78}).addTo(map);
            const km = (route.distance/1000).toFixed(1);
            const minutes = Math.max(1,Math.round(route.duration/60));
            routeElement.textContent = `Ruta estimada: ${km} km · ${minutes} min (sin tráfico en tiempo real)`;
            const group = [routeLine]; if (destinationMarker) group.push(destinationMarker); if (technicianMarker) group.push(technicianMarker);
            map.fitBounds(L.featureGroup(group).getBounds().pad(0.16), {maxZoom:15});
        } catch (error) {
            routeElement.textContent = 'No fue posible calcular la ruta; se muestran los puntos disponibles.';
        }
    };
    const updateLocation = async () => {
        try {
            const response = await fetch(endpoint, {headers:{'Accept':'application/json'},cache:'no-store'});
            const payload = await response.json();
            if (!response.ok || !payload.success) throw new Error(payload.error || 'No se pudo consultar la ubicación.');
            const loc = payload.location;
            if (Number(loc.is_demo) === 1 && loc.latitude !== null && loc.longitude !== null) {
                const point = [Number(loc.latitude),Number(loc.longitude)];
                if (!technicianMarker) technicianMarker = L.marker(point).addTo(map);
                else technicianMarker.setLatLng(point);
                technicianMarker.bindPopup('Ubicación simulada DEMO — no es la posición real de un técnico.');
                setState('Ubicación DEMO','warning'); setMessage('Este folio contiene un punto de demostración. No representa un seguimiento en vivo.');
                if (destination) map.fitBounds(L.featureGroup([technicianMarker,destinationMarker]).getBounds().pad(0.18)); else map.setView(point,14);
                return;
            }
            if (Number(loc.sharing_enabled) !== 1 || loc.latitude === null || loc.longitude === null) {
                setState('Sin ubicación en vivo','secondary');
                setMessage(status === 'completed' ? 'El servicio terminó. La compartición de ubicación está cerrada.' : status === 'cancelled' ? 'La cita fue cancelada.' : 'El técnico todavía no ha activado la ubicación o el navegador no ha enviado un punto.');
                return;
            }
            const lat = Number(loc.latitude), lng = Number(loc.longitude);
            if (!Number.isFinite(lat) || !Number.isFinite(lng)) throw new Error('Las coordenadas recibidas no son válidas.');
            const point = [lat,lng];
            if (!technicianMarker) technicianMarker = L.marker(point).addTo(map);
            else technicianMarker.setLatLng(point);
            technicianMarker.bindPopup('Ubicación compartida por el técnico');
            if (loc.is_stale) { setState('Ubicación desactualizada','warning'); setMessage('La última posición tiene más de 3 minutos. Esperando una nueva actualización.'); }
            else { setState('Ubicación en vivo','success'); setMessage('Última actualización: '+new Date(String(loc.updated_at).replace(' ','T')).toLocaleTimeString('es-MX')); }
            drawRoute(lat,lng);
        } catch (error) {
            setState('Seguimiento no disponible','danger'); setMessage(error.message);
        }
    };
    updateLocation();
    if (['confirmed','in_transit'].includes(status)) pollingTimer = window.setInterval(updateLocation,15000);
    window.addEventListener('pagehide', () => { if (pollingTimer) clearInterval(pollingTimer); });
    setTimeout(() => map.invalidateSize(),250);
})();
</script>
