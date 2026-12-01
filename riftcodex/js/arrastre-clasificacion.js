(() => {
    const stack = document.querySelector('.meta-tier-stack');
    const feedback = document.querySelector('[data-tier-drag-feedback]');
    if (!stack || !feedback) return;

    let candidate = null;
    let active = null;
    let ghost = null;
    let targetTier = null;
    let timer = null;
    let busy = false;
    let suppressClick = false;

    const clearTimer = () => { if (timer) clearTimeout(timer); timer = null; };
    const clearTarget = () => {
        if (targetTier) targetTier.classList.remove('is-tier-drop-target');
        targetTier = null;
    };
    const reset = () => {
        clearTimer();
        clearTarget();
        if (candidate?.card) candidate.card.classList.remove('is-tier-drag-source');
        if (ghost) ghost.remove();
        candidate = null;
        active = null;
        ghost = null;
    };
    const positionGhost = (x, y) => {
        if (!ghost) return;
        ghost.style.left = `${x + 14}px`;
        ghost.style.top = `${y + 14}px`;
    };
    const start = () => {
        if (!candidate || active) return;
        active = candidate;
        const rect = active.card.getBoundingClientRect();
        ghost = active.card.cloneNode(true);
        ghost.classList.add('tier-drag-ghost');
        ghost.setAttribute('aria-hidden', 'true');
        ghost.querySelectorAll('[id]').forEach(node => node.removeAttribute('id'));
        ghost.style.width = `${Math.min(rect.width, 300)}px`;
        document.body.appendChild(ghost);
        active.card.classList.add('is-tier-drag-source');
        positionGhost(active.x, active.y);
        feedback.textContent = 'Suelta la tarjeta sobre el tier de destino.';
    };
    const updateTarget = (x, y) => {
        const next = document.elementFromPoint(x, y)?.closest('.meta-tier-stack .tier[data-tier]') || null;
        if (next !== targetTier) {
            clearTarget();
            targetTier = next;
            if (next) next.classList.add('is-tier-drop-target');
        }
    };

    const draggableCard = target => {
        const card = target.closest('.tier-card-admin');
        if (!card || !document.querySelector('.meta-tier-stack')?.contains(card)) return null;
        if (target.closest('select, input, form, .btn-eliminar')) return null;
        if (target.closest('button') && !target.closest('.tier-drag-handle')) return null;
        return card;
    };
    const begin = (card, x, y, identifier, touch) => {
        candidate = {card, id: card.dataset.tierChampionId, role: card.dataset.tierRole, identifier, x, y, startX: x, startY: y, touch};
        if (touch) timer = setTimeout(start, 350);
    };
    const move = (x, y) => {
        candidate.x = x;
        candidate.y = y;
        positionGhost(x, y);
        updateTarget(x, y);
        if (y < 70) window.scrollBy(0, -16);
        else if (y > window.innerHeight - 70) window.scrollBy(0, 16);
    };
    const finish = async () => {
        const source = candidate;
        const destination = targetTier?.dataset.tier;
        const sourceTier = source.card.closest('.tier')?.dataset.tier;
        const wasActive = !!active;
        reset();
        if (wasActive) {
            suppressClick = true;
            setTimeout(() => { suppressClick = false; }, 150);
        }
        if (!wasActive || !destination || destination === sourceTier) return;
        busy = true;
        window.metaTierMutationBusy = true;
        feedback.textContent = `Guardando ${source.role} en tier ${destination}...`;
        const body = new URLSearchParams({
            ajax: '1',
            csrf: document.querySelector('.tier-admin-form input[name="csrf"]').value,
            campeon_id: source.id,
            rol: source.role,
            tier: destination,
            rol_actual: new URL(window.location.href).searchParams.get('rol') || 'todos',
            rango_actual: document.getElementById('tierStatsRank')?.value || 'all'
        });
        try {
            const response = await fetch('guardarTier.php', {method: 'POST', credentials: 'same-origin', headers: {'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded'}, body});
            if (!response.headers.get('content-type')?.includes('application/json')) throw new Error('La sesion ha caducado. Recarga la pagina.');
            const data = await response.json();
            if (!response.ok || !data.ok) throw new Error(data.message || 'No se pudo mover el campeon.');
            const refreshed = await window.refreshMetaTier();
            if (!refreshed) throw new Error('Se guardó el cambio, pero no se pudo actualizar la vista.');
            feedback.textContent = data.message;
        } catch (error) {
            feedback.textContent = error.message || 'No se pudo mover el campeon.';
        } finally {
            busy = false;
            window.metaTierMutationBusy = false;
        }
    };

    document.addEventListener('pointerdown', event => {
        if (busy || window.metaTierMutationBusy || event.pointerType === 'touch' || event.button !== 0 || candidate) return;
        const card = draggableCard(event.target);
        if (card) begin(card, event.clientX, event.clientY, event.pointerId, false);
    });
    document.addEventListener('pointermove', event => {
        if (!candidate || candidate.touch || event.pointerId !== candidate.identifier) return;
        const distance = Math.hypot(event.clientX - candidate.startX, event.clientY - candidate.startY);
        if (!active && distance > 6) start();
        if (!active) return;
        event.preventDefault();
        move(event.clientX, event.clientY);
    }, {passive: false});
    document.addEventListener('pointerup', event => {
        if (!candidate || candidate.touch || event.pointerId !== candidate.identifier) return;
        if (active) event.preventDefault();
        finish();
    });
    document.addEventListener('pointercancel', event => {
        if (candidate && !candidate.touch && event.pointerId === candidate.identifier) reset();
    });

    document.addEventListener('touchstart', event => {
        if (busy || window.metaTierMutationBusy || candidate || event.touches.length !== 1) return;
        const card = draggableCard(event.target);
        if (!card) return;
        const touch = event.changedTouches[0];
        begin(card, touch.clientX, touch.clientY, touch.identifier, true);
    }, {passive: true});
    document.addEventListener('touchmove', event => {
        if (!candidate?.touch) return;
        const touch = Array.from(event.changedTouches).find(item => item.identifier === candidate.identifier);
        if (!touch) return;
        const distance = Math.hypot(touch.clientX - candidate.startX, touch.clientY - candidate.startY);
        if (!active && distance > 10) { reset(); return; }
        if (!active) return;
        event.preventDefault();
        move(touch.clientX, touch.clientY);
    }, {passive: false});
    document.addEventListener('touchend', event => {
        if (!candidate?.touch || !Array.from(event.changedTouches).some(item => item.identifier === candidate.identifier)) return;
        if (active) event.preventDefault();
        finish();
    }, {passive: false});
    document.addEventListener('touchcancel', reset);
    document.addEventListener('contextmenu', event => { if (active) event.preventDefault(); });
    document.addEventListener('click', event => {
        if (!suppressClick) return;
        event.preventDefault();
        event.stopPropagation();
        suppressClick = false;
    }, true);
    document.addEventListener('meta-tier-content-updated', reset);
    window.addEventListener('blur', reset);
})();
