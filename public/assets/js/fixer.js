/**
 * FIXER — Interactive Client Scripts
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Dynamic next maintenance date preview on Equipment form
    const lastMaintInput = document.getElementById('last_maintenance_date');
    const freqInput = document.getElementById('maintenance_frequency_days');
    const previewBadge = document.getElementById('next_maintenance_preview');

    function updateNextDatePreview() {
        if (!lastMaintInput || !freqInput || !previewBadge) return;
        const lastVal = lastMaintInput.value;
        const freqVal = parseInt(freqInput.value, 10);

        if (lastVal && freqVal > 0) {
            const date = new Date(lastVal + 'T00:00:00');
            date.setDate(date.getDate() + freqVal);
            const yyyy = date.getFullYear();
            const mm = String(date.getMonth() + 1).padStart(2, '0');
            const dd = String(date.getDate()).padStart(2, '0');
            previewBadge.textContent = `${yyyy}-${mm}-${dd}`;
            previewBadge.className = 'badge bg-success-subtle text-success border border-success-subtle';
        } else {
            previewBadge.textContent = 'Sin fecha registrada';
            previewBadge.className = 'badge bg-light text-muted border';
        }
    }

    if (lastMaintInput && freqInput) {
        lastMaintInput.addEventListener('change', updateNextDatePreview);
        freqInput.addEventListener('input', updateNextDatePreview);
        updateNextDatePreview();
    }

    // 2. Comparison checkboxes limiter (Max 3)
    const quoteCheckboxes = document.querySelectorAll('.quote-compare-check');
    const compareBtn = document.getElementById('btn-compare-quotes');

    function updateCompareButton() {
        if (!quoteCheckboxes.length || !compareBtn) return;
        const checkedCount = document.querySelectorAll('.quote-compare-check:checked').length;
        compareBtn.disabled = (checkedCount < 1 || checkedCount > 3);
        const countBadge = document.getElementById('compare-count-badge');
        if (countBadge) countBadge.textContent = checkedCount;
    }

    quoteCheckboxes.forEach(cb => {
        cb.addEventListener('change', (e) => {
            const checkedCount = document.querySelectorAll('.quote-compare-check:checked').length;
            if (checkedCount > 3) {
                e.target.checked = false;
                alert('Solo puede comparar un máximo de 3 cotizaciones simultáneamente.');
            }
            updateCompareButton();
        });
    });

    // 3. Interactive Star Rating
    const starInputs = document.querySelectorAll('.star-rating-input input[type="radio"]');
    const starLabels = document.querySelectorAll('.star-rating-input label');

    starInputs.forEach(input => {
        input.addEventListener('change', () => {
            const val = parseInt(input.value, 10);
            starLabels.forEach((lbl, idx) => {
                const starVal = idx + 1;
                const icon = lbl.querySelector('i');
                if (icon) {
                    if (starVal <= val) {
                        icon.className = 'bi bi-star-fill text-warning';
                    } else {
                        icon.className = 'bi bi-star text-muted';
                    }
                }
            });
        });
    });
});

/**
 * Asistente Fixer (chatbot de la página principal).
 *
 * Si el contenedor .fixer-chat tiene data-chat-endpoint, envía POST JSON {message}
 * y espera una respuesta con esta forma:
 *   {
 *     reply: "texto",
 *     safety_notice: "texto opcional",
 *     technicians: [{ name, avatar_url, avg_rating, review_count, zones, in_zone, profile_url }]
 *   }
 * Sin endpoint, responde con un mensaje provisional (solo interfaz).
 * Todo el contenido se inserta con textContent: nunca se interpreta HTML recibido.
 */
document.addEventListener('DOMContentLoaded', () => {
    const chat = document.querySelector('.fixer-chat');
    if (!chat) return;

    const log = chat.querySelector('.fixer-chat-log');
    const form = chat.querySelector('.fixer-chat-form');
    const input = chat.querySelector('#fixer-chat-input');
    const sendBtn = form.querySelector('button[type="submit"]');
    const endpoint = chat.dataset.chatEndpoint || '';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let busy = false;

    function scrollToBottom() {
        log.scrollTop = log.scrollHeight;
    }

    function addMessage(text, who) {
        const msg = document.createElement('div');
        msg.className = `fixer-chat-msg fixer-chat-msg-${who}`;
        msg.textContent = text;
        log.appendChild(msg);
        scrollToBottom();
        return msg;
    }

    function addTyping() {
        const msg = document.createElement('div');
        msg.className = 'fixer-chat-msg fixer-chat-msg-bot';
        msg.setAttribute('aria-label', 'El asistente está escribiendo');
        msg.innerHTML = '<span class="fixer-chat-typing"><span></span><span></span><span></span></span>';
        log.appendChild(msg);
        scrollToBottom();
        return msg;
    }

    function techCard(tech) {
        const link = document.createElement('a');
        link.className = 'fixer-chat-tech';
        link.href = tech.profile_url || '#';

        const img = document.createElement('img');
        img.src = tech.avatar_url || '';
        img.alt = '';
        link.appendChild(img);

        const body = document.createElement('div');
        body.className = 'flex-grow-1 small';
        const name = document.createElement('div');
        name.className = 'fw-bold';
        name.textContent = tech.name || 'Técnico';
        const meta = document.createElement('div');
        meta.className = 'text-muted';
        const rating = Number(tech.avg_rating || 0).toFixed(1);
        meta.textContent = `★ ${rating} · ${tech.review_count || 0} opiniones`;
        const zone = document.createElement('div');
        zone.className = tech.in_zone ? 'text-success' : 'text-muted';
        zone.textContent = tech.in_zone ? '📍 Atiende tu zona' : `📍 ${tech.zones || 'Zona no especificada'}`;
        body.append(name, meta, zone);
        link.appendChild(body);
        return link;
    }

    function renderReply(data, bubble) {
        bubble.textContent = data.reply || 'No encontré una respuesta.';
        if (data.safety_notice) {
            const alert = document.createElement('div');
            alert.className = 'alert alert-danger small py-2 px-3 mt-2 mb-0';
            alert.textContent = data.safety_notice;
            bubble.appendChild(alert);
        }
        (data.technicians || []).forEach(t => bubble.appendChild(techCard(t)));
        scrollToBottom();
    }

    async function send(text) {
        const message = text.trim();
        if (!message || busy) return;
        busy = true;
        sendBtn.disabled = true;
        addMessage(message, 'user');
        input.value = '';
        input.style.height = '';
        const bubble = addTyping();

        try {
            if (!endpoint) {
                await new Promise(r => setTimeout(r, 600));
                renderReply({ reply: 'Estoy en construcción 🛠️. Muy pronto podré buscar en Fixer y recomendarte a los técnicos mejor calificados para tu problema. Mientras tanto, puedes explorar el directorio de técnicos.' }, bubble);
                return;
            }
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
                body: JSON.stringify({ message }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                bubble.textContent = data.error || 'No pude responder en este momento. Intenta de nuevo en unos segundos.';
                return;
            }
            renderReply(data, bubble);
        } catch (err) {
            bubble.textContent = 'No pude responder en este momento. Intenta de nuevo en unos segundos.';
        } finally {
            busy = false;
            sendBtn.disabled = false;
            input.focus();
        }
    }

    form.addEventListener('submit', e => {
        e.preventDefault();
        send(input.value);
    });

    // Enter envía; Shift+Enter hace salto de línea.
    input.addEventListener('keydown', e => {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
            e.preventDefault();
            send(input.value);
        }
    });

    // Crece con el texto hasta el máximo definido en CSS.
    input.addEventListener('input', () => {
        input.style.height = 'auto';
        input.style.height = `${input.scrollHeight}px`;
    });

    chat.querySelectorAll('.fixer-chat-chip').forEach(chip => {
        chip.addEventListener('click', () => send(chip.textContent));
    });
});
