(() => {
    const grid = document.getElementById('gridCampeones');
    const rankSelect = document.getElementById('championStatsRank');
    const toolbar = document.querySelector('.champions-statistics-toolbar');
    if (!grid || !rankSelect || !toolbar) return;
    const cards = Array.from(grid.querySelectorAll('[data-champion-id]'));
    const feedback = toolbar.querySelector('[data-champion-stats-feedback]');
    const roleLabels = {top: 'Top', jungla: 'Jungle', mid: 'Mid', adc: 'ADC', support: 'Support'};
    const rankLabels = Object.fromEntries(Array.from(rankSelect.options).map(option => [option.value, option.textContent]));
    let snapshot = null;
    let byChampion = new Map();
    let pending = null;
    let sequence = 0;
    const snapshots = new Map();

    const updateUrl = () => {
        const url = new URL(window.location.href);
        if (rankSelect.value === 'all') url.searchParams.delete('rango');
        else url.searchParams.set('rango', rankSelect.value);
        history.replaceState(history.state, '', url);
    };

    const renderCards = () => {
        const selectedRole = document.querySelector('.champion-role-filter.is-active')?.dataset.role || 'todos';
        cards.forEach(card => {
            const available = byChampion.get(card.dataset.championId) || new Map();
            const localRoles = (card.dataset.roles || '').split(' ').filter(role => roleLabels[role]);
            const candidates = localRoles.length ? localRoles : Object.keys(roleLabels);
            const role = selectedRole === 'todos'
                ? (candidates.find(candidate => available.has(candidate) && !available.get(candidate).is_fallback)
                    || candidates.find(candidate => available.has(candidate)) || candidates[0])
                : selectedRole;
            const row = available.get(role);
            const position = card.querySelector('[data-card-stats-position]');
            position.textContent = snapshot ? `${roleLabels[role] || 'Sin posicion'} · ${rankLabels[snapshot.rank]}` : 'Estadisticas no disponibles';
            card.querySelectorAll('[data-card-stat]').forEach(value => {
                const number = row?.[value.dataset.cardStat];
                value.textContent = typeof number === 'number' && Number.isFinite(number) && number >= 0 && number <= 100 ? `${number.toFixed(2)}%` : '—';
            });
            card.querySelector('[data-card-stats-note]').textContent = row?.is_fallback
                ? `Datos de ${rankLabels[row.data_rank]}`
                : row ? '' : (snapshot ? `Sin datos publicados para ${roleLabels[role] || 'esta posicion'} en ${rankLabels[snapshot.rank]}` : 'Sin estadisticas disponibles');
            card.querySelector('[data-card-stats-note]').classList.toggle('is-fallback', !!row?.is_fallback);
            card.querySelectorAll('[data-card-role]').forEach(icon => icon.classList.toggle('is-stats-role', !!row && icon.dataset.cardRole === role));
        });
    };

    const applySnapshot = data => {
        snapshot = data;
        byChampion = new Map();
        data.champions.forEach(row => {
            if (!Number.isInteger(row.campeon_id) || row.campeon_id <= 0 || !roleLabels[row.role]) return;
            const key = String(row.campeon_id);
            if (!byChampion.has(key)) byChampion.set(key, new Map());
            byChampion.get(key).set(row.role, row);
        });
        toolbar.dataset.state = data.status;
        const date = data.source_date?.slice(0, 10).split('-').reverse().join('/') || 'no disponible';
        feedback.textContent = `Datos: ${date} · ${rankLabels[data.rank]}. ${data.status === 'stale' ? 'Datos desactualizados: se muestran los ultimos datos validos. ' : ''}Las tarjetas indican cuando usan otro rango.`;
        renderCards();
    };

    const load = async () => {
        if (pending) pending.abort();
        const request = new AbortController();
        pending = request;
        const current = ++sequence;
        const rank = rankSelect.value;
        const cached = snapshots.get(rank);
        if (cached && Date.now() - cached.receivedAt < 60000) {
            applySnapshot(cached.data);
            grid.dataset.statsLoading = 'false';
            pending = null;
            updateUrl();
            return;
        }
        grid.dataset.statsLoading = 'true';
        feedback.textContent = `Consultando estadisticas de ${rankLabels[rank]}...`;
        try {
            const url = new URL('estadisticasWildRift.php', window.location.href);
            url.searchParams.set('rol', 'todos');
            url.searchParams.set('rango', rank);
            url.searchParams.set('fallback', 'nearest');
            const response = await fetch(url, {signal: request.signal, credentials: 'same-origin', headers: {Accept: 'application/json'}});
            if (!response.headers.get('content-type')?.includes('application/json')) throw new Error('No se pudieron consultar las estadisticas.');
            const data = await response.json();
            if (current !== sequence) return;
            if (!response.ok || !['fresh', 'stale'].includes(data.status) || !Array.isArray(data.champions) || data.rank !== rank || data.role !== 'todos' || data.fallback !== 'nearest') throw new Error(data.warning || data.message || 'Estadisticas no disponibles.');
            snapshots.set(rank, {data, receivedAt: Date.now()});
            const scroll = window.scrollY;
            applySnapshot(data);
            window.scrollTo({top: scroll, left: window.scrollX, behavior: 'instant'});
            updateUrl();
        } catch (error) {
            if (error.name === 'AbortError' || current !== sequence) return;
            if (snapshot) {
                rankSelect.value = snapshot.rank;
                toolbar.dataset.state = 'stale';
                feedback.textContent = 'No se pudo actualizar. Se conservan los ultimos datos mostrados para ' + rankLabels[snapshot.rank] + '.';
            } else {
                toolbar.dataset.state = 'unavailable';
                feedback.textContent = error.message;
            }
            renderCards();
            updateUrl();
        } finally {
            if (pending === request) {
                pending = null;
                grid.dataset.statsLoading = 'false';
            }
        }
    };

    document.addEventListener('champion-role-change', renderCards);
    rankSelect.addEventListener('change', load);
    load();
})();
