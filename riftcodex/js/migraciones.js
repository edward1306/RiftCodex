(() => {
    const page = document.querySelector('[data-migration-manager]');
    if (!page) return;
    const cards = Array.from(page.querySelectorAll('[data-migration-name]'));
    const search = document.getElementById('migrationSearch');
    const stateFilter = document.getElementById('migrationState');
    const feedback = page.querySelector('[data-migration-feedback]');
    const progress = page.querySelector('[data-migration-progress]');
    const progressBar = document.getElementById('migrationProgress');
    const progressLabel = page.querySelector('[data-progress-label]');
    let pending = cards.filter(card => ['pending', 'failed'].includes(card.dataset.state)).map(card => card.dataset.migrationName);
    let busy = false;
    const labels = {applied: 'Aplicada', pending: 'Pendiente', failed: 'Con error', missing: 'Archivo ausente'};

    const filter = () => {
        const query = search.value.trim().toLowerCase();
        let visible = 0;
        cards.forEach(card => {
            const matchesState = stateFilter.value === 'all'
                || (stateFilter.value === 'pending' && ['pending', 'failed'].includes(card.dataset.state))
                || (stateFilter.value === 'failed' && card.dataset.hasError === '1')
                || card.dataset.state === stateFilter.value;
            card.hidden = !matchesState || !card.querySelector('.migration-card-title').textContent.toLowerCase().includes(query);
            if (!card.hidden) visible++;
        });
        page.querySelector('[data-migration-visible]').textContent = `${visible} de ${cards.length} migraciones`;
        page.querySelector('[data-migration-empty]').hidden = visible > 0;
    };

    const syncButtons = () => {
        page.querySelector('[data-apply-all]').disabled = busy || !pending.length;
        cards.forEach(card => {
            const apply = card.querySelector('[data-apply-one]');
            if (apply) {
                apply.disabled = busy || card.dataset.migrationName !== pending[0];
                apply.textContent = card.dataset.state === 'applied' ? 'Aplicada'
                    : (card.dataset.migrationName === pending[0] ? 'Aplicar' : 'Espera las anteriores');
            }
            const repeat = card.querySelector('[data-repeat-migration]');
            if (repeat) repeat.disabled = busy || card.dataset.state !== 'applied';
        });
    };

    const updateSnapshot = result => {
        if (!result.catalog) return;
        pending = result.pending;
        page.querySelector('[data-migration-total]').textContent = result.catalog.length;
        page.querySelector('[data-migration-applied]').textContent = result.catalog.filter(row => row.applied).length;
        page.querySelector('[data-migration-pending]').textContent = pending.length;
        page.querySelector('[data-migration-errors]').textContent = result.catalog.filter(row => row.parse_error || row.missing || row.last_run?.status === 'failed').length;
        result.catalog.forEach(migration => {
            const card = cards.find(row => row.dataset.migrationName === migration.name);
            if (!card) return;
            const lastError = migration.parse_error || (migration.last_run?.status === 'failed' ? migration.last_run.error_message : '');
            card.dataset.state = migration.state;
            card.dataset.hasError = lastError || migration.missing ? '1' : '0';
            card.querySelector('[data-state-label]').textContent = labels[migration.state];
            card.querySelector('[data-executed-at]').textContent = migration.executed_at ? `Aplicada: ${migration.executed_at}` : 'Aun no aplicada';
            const error = card.querySelector('[data-row-error]');
            error.textContent = lastError || '';
            if (lastError && migration.last_run?.statement_count > 0) {
                error.textContent += ` Se completaron ${migration.last_run.statement_count} sentencias antes del error. Revisa el SQL antes de reintentar.`;
            }
            error.hidden = !lastError;
        });
        const history = page.querySelector('[data-migration-history]');
        history.replaceChildren();
        result.runs.forEach(run => {
            const row = document.createElement('div');
            row.className = 'migration-history-row';
            const name = document.createElement('code');
            name.textContent = run.migration;
            const date = document.createElement('span');
            date.textContent = run.created_at;
            const count = document.createElement('span');
            count.textContent = `${run.statement_count} sentencias`;
            const state = document.createElement('strong');
            state.textContent = {applied: 'Correcta', failed: 'Con error', running: 'Iniciada'}[run.status] || 'Desconocida';
            state.classList.toggle('is-error', run.status === 'failed');
            row.append(name, date, count, state);
            history.appendChild(row);
        });
        syncButtons();
        // Mantener la fila visible durante una ejecucion, aunque cambie de estado.
        if (!busy) filter();
    };

    search.addEventListener('input', filter);
    stateFilter.addEventListener('change', filter);
    filter();
    if (!('fetch' in window)) return;

    page.addEventListener('submit', async event => {
        const form = event.target.closest('[data-migration-form]');
        if (!form) return;
        event.preventDefault();
        if (busy) return;
        const action = form.elements.action.value;
        const plan = action === 'apply_all' ? [...pending] : [form.elements.migration.value];
        if (!plan.length) return;
        busy = true;
        syncButtons();
        progress.hidden = false;
        progressBar.max = plan.length;
        progressBar.value = 0;
        feedback.classList.remove('is-error');
        page.setAttribute('aria-busy', 'true');
        try {
            for (let index = 0; index < plan.length; index++) {
                const name = plan[index];
                progressLabel.textContent = `Ejecutando ${index + 1} de ${plan.length}: ${name}`;
                feedback.textContent = 'Espera a que termine la ejecucion.';
                const body = new FormData(form);
                body.set('action', action === 'repeat' ? 'repeat' : 'apply_one');
                body.set('migration', name);
                const response = await fetch(form.getAttribute('action'), {method: 'POST', body, credentials: 'same-origin', headers: {Accept: 'application/json'}});
                if (!response.headers.get('content-type')?.includes('application/json')) {
                    throw new Error('No se pudo confirmar el resultado. Actualiza el estado de la pagina antes de reintentar.');
                }
                const result = await response.json();
                updateSnapshot(result);
                if (!response.ok || !result.success) throw new Error(`${name}: ${result.message}`);
                progressBar.value = index + 1;
            }
            feedback.textContent = plan.length === 1 ? 'Migracion completada correctamente.' : `${plan.length} migraciones aplicadas correctamente.`;
            progressLabel.textContent = 'Ejecucion completada';
        } catch (error) {
            feedback.classList.add('is-error');
            feedback.textContent = error instanceof TypeError
                ? 'Se perdio la conexion. Actualiza el estado antes de reintentar para comprobar que migraciones terminaron.'
                : error.message;
            progressLabel.textContent = 'Ejecucion detenida';
        } finally {
            busy = false;
            page.removeAttribute('aria-busy');
            syncButtons();
        }
    });
})();
