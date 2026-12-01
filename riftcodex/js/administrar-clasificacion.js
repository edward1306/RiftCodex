(() => {
    const feedback = document.querySelector('[data-tier-drag-feedback]');
    if (!feedback || !window.fetch || !window.refreshMetaTier) return;
    let busy = false;

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!form.matches('.tier-admin-form, .tier-card-update, .tier-card-remove') || event.defaultPrevented) return;
        event.preventDefault();
        if (busy || window.metaTierMutationBusy) return;

        busy = true;
        window.metaTierMutationBusy = true;
        form.setAttribute('aria-busy', 'true');
        const button = event.submitter || form.querySelector('button[type="submit"]');
        if (button) button.disabled = true;
        const isDelete = form.classList.contains('tier-card-remove');
        const championId = form.querySelector('[name="campeon_id"]')?.value;
        const role = form.querySelector('[name="rol"]')?.value;
        const body = new URLSearchParams(new FormData(form));
        body.set('ajax', '1');
        body.set('rol_actual', new URL(window.location.href).searchParams.get('rol') || 'todos');
        body.set('rango_actual', document.getElementById('tierStatsRank')?.value || 'all');
        feedback.textContent = isDelete ? 'Quitando campeón...' : 'Guardando tier...';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded'},
                body
            });
            if (!response.headers.get('content-type')?.includes('application/json')) {
                throw new Error('La sesión ha caducado. Recarga la página.');
            }
            const data = await response.json();
            if (!response.ok || !data.ok) throw new Error(data.message || 'No se pudo actualizar el tier.');
            const refreshed = await window.refreshMetaTier();
            if (!refreshed) throw new Error('Se guardó el cambio, pero no se pudo actualizar la vista.');
            feedback.textContent = data.message;
            if (!isDelete && championId && role) {
                const card = Array.from(document.querySelectorAll('.tier-card-admin')).find(item =>
                    item.dataset.tierChampionId === championId && item.dataset.tierRole === role);
                (card?.querySelector('.tier-card-update select') || feedback).focus({preventScroll: true});
            } else {
                feedback.focus({preventScroll: true});
            }
        } catch (error) {
            feedback.textContent = error.message || 'No se pudo actualizar el tier.';
            feedback.focus({preventScroll: true});
        } finally {
            busy = false;
            window.metaTierMutationBusy = false;
            form.removeAttribute('aria-busy');
            if (button) button.disabled = false;
        }
    });
})();
