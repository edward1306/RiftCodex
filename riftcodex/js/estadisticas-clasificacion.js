(() => {
    const page = document.querySelector('[data-meta-view="tiers"]');
    const rankSelect = document.getElementById('tierStatsRank');
    const feedback = document.querySelector('[data-tier-stats-feedback]');
    if (!page || !rankSelect || !feedback) return;

    const roles = {top: 'Top', jungla: 'Jungla', mid: 'Mid', adc: 'ADC', support: 'Support'};
    const ranks = Object.fromEntries(Array.from(rankSelect.options).map(option => [option.value, option.textContent]));
    let snapshot = null;
    let byChampion = new Map();
    let request = null;
    let sequence = 0;

    const syncRankLinks = () => {
        const url = new URL(window.location.href);
        url.searchParams.set('rango', rankSelect.value);
        history.replaceState(history.state, '', url);
        document.querySelectorAll('.meta-view-tabs a, .meta-role-filter-button').forEach(link => {
            const next = new URL(link.href);
            next.searchParams.set('rango', rankSelect.value);
            link.href = next.href;
        });
        document.querySelectorAll('input[name="rango_actual"]').forEach(input => { input.value = rankSelect.value; });
    };

    const render = () => {
        page.querySelectorAll('[data-tier-champion-id]').forEach(card => {
            const available = byChampion.get(card.dataset.tierChampionId) || new Map();
            const role = card.dataset.tierRole;
            const row = available.get(role);
            const context = card.querySelector('[data-tier-stats-context]');
            context.textContent = snapshot ? `${roles[role] || 'Sin posicion'} · ${ranks[snapshot.rank]}` : 'Estadisticas no disponibles';
            card.querySelectorAll('[data-tier-stat]').forEach(value => {
                const number = row?.[value.dataset.tierStat];
                value.textContent = typeof number === 'number' && Number.isFinite(number) && number >= 0 && number <= 100 ? `${number.toFixed(2)}%` : '—';
            });
            const note = card.querySelector('[data-tier-stats-note]');
            note.textContent = row?.is_fallback ? `Datos de ${ranks[row.data_rank]}` : row ? '' : (snapshot ? 'Sin datos para esta posicion' : 'Sin estadisticas disponibles');
            note.classList.toggle('is-fallback', !!row?.is_fallback);
        });
    };

    const apply = data => {
        snapshot = data;
        byChampion = new Map();
        data.champions.forEach(row => {
            if (!Number.isInteger(row.campeon_id) || row.campeon_id <= 0 || !roles[row.role]) return;
            const id = String(row.campeon_id);
            if (!byChampion.has(id)) byChampion.set(id, new Map());
            byChampion.get(id).set(row.role, row);
        });
        const date = data.source_date?.slice(0, 10).split('-').reverse().join('/') || 'no disponible';
        feedback.textContent = `Datos de China: ${date} · ${ranks[data.rank]}.${data.status === 'stale' ? ' Datos desactualizados.' : ''} Cada tarjeta indica la posicion y el rango de origen.`;
        feedback.classList.toggle('is-warning', data.status === 'stale');
        render();
    };

    const load = async () => {
        if (request) request.abort();
        const current = new AbortController();
        request = current;
        const thisSequence = ++sequence;
        const rank = rankSelect.value;
        feedback.textContent = `Consultando estadisticas de ${ranks[rank]}...`;
        try {
            const url = new URL('estadisticasWildRift.php', window.location.href);
            url.searchParams.set('rol', 'todos');
            url.searchParams.set('rango', rank);
            url.searchParams.set('fallback', 'nearest');
            const response = await fetch(url, {signal: current.signal, credentials: 'same-origin', headers: {Accept: 'application/json'}});
            if (!response.headers.get('content-type')?.includes('application/json')) throw new Error('No se pudieron consultar las estadisticas.');
            const data = await response.json();
            if (thisSequence !== sequence) return;
            if (!response.ok || !['fresh', 'stale'].includes(data.status) || !Array.isArray(data.champions) || data.rank !== rank || data.role !== 'todos' || data.fallback !== 'nearest') throw new Error(data.warning || data.message || 'Estadisticas no disponibles.');
            apply(data);
            syncRankLinks();
        } catch (error) {
            if (error.name === 'AbortError' || thisSequence !== sequence) return;
            if (snapshot) {
                rankSelect.value = snapshot.rank;
                feedback.textContent = `No se pudo actualizar. Se conservan los datos de ${ranks[snapshot.rank]}.`;
            } else {
                feedback.textContent = error.message;
            }
            feedback.classList.add('is-warning');
            render();
            syncRankLinks();
        } finally {
            if (request === current) request = null;
        }
    };

    document.addEventListener('meta-tier-content-updated', render);
    rankSelect.addEventListener('change', () => {
        syncRankLinks();
        load();
    });
    window.addEventListener('popstate', () => {
        const rank = new URL(window.location.href).searchParams.get('rango') || 'all';
        if (ranks[rank] && rankSelect.value !== rank) {
            rankSelect.value = rank;
            load();
        }
    });
    load();
})();
