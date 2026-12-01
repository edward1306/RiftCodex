(() => {
    const page = document.querySelector('[data-wildrift-stats]');
    if (!page) return;

    const roles = {top: 'Top', jungla: 'Jungle', mid: 'Mid', adc: 'ADC', support: 'Support'};
    const ranks = {all: 'All', diamond_plus: 'Diamond+', master_plus: 'Master+', challenger_plus: 'Challenger+', super_server: 'Super Server'};
    const metrics = ['win_rate', 'pick_rate', 'ban_rate'];
    const roleButtons = Array.from(page.querySelectorAll('[data-stats-role]'));
    const rankSelect = document.getElementById('wildriftStatsRank');
    const search = document.getElementById('wildriftStatsSearch');
    const sortSelect = document.getElementById('wildriftStatsSort');
    const rows = page.querySelector('[data-stats-rows]');
    const notice = page.querySelector('[data-stats-notice]');
    const statusPill = page.querySelector('[data-stats-status]');
    const refresh = page.querySelector('[data-stats-refresh]');
    const results = page.querySelector('.wildrift-stats-results');
    const positionKey = 'riftcodexStatsPosition';
    let state;
    let snapshot = null;
    let lastAccepted = null;
    let request = null;
    let requestSequence = 0;
    let csrf = null;
    let allowRefresh = false;

    const readState = () => {
        const params = new URL(window.location.href).searchParams;
        return {
            role: Object.prototype.hasOwnProperty.call(roles, params.get('rol')) ? params.get('rol') : page.dataset.role,
            rank: Object.prototype.hasOwnProperty.call(ranks, params.get('rango')) ? params.get('rango') : page.dataset.rank,
            query: params.get('q') || '',
            sort: metrics.includes(params.get('orden')) ? params.get('orden') : 'win_rate',
            direction: params.get('direccion') === 'asc' ? 'asc' : 'desc'
        };
    };

    const stateUrl = next => {
        const url = new URL('meta.php', window.location.href);
        url.searchParams.set('vista', 'estadisticas');
        url.searchParams.set('rol', next.role);
        url.searchParams.set('rango', next.rank);
        if (next.query) url.searchParams.set('q', next.query);
        if (next.sort !== 'win_rate') url.searchParams.set('orden', next.sort);
        if (next.direction !== 'desc') url.searchParams.set('direccion', next.direction);
        return url;
    };

    const updateHistory = push => {
        const previousScroll = window.scrollY;
        const nextUrl = stateUrl(state);
        if (push && nextUrl.href !== window.location.href) {
            history.replaceState({wildriftStats: true, scrollY: previousScroll}, '', window.location.href);
            history.pushState({wildriftStats: true, scrollY: previousScroll}, '', nextUrl);
        } else {
            history.replaceState({wildriftStats: true, scrollY: previousScroll}, '', nextUrl);
        }
    };

    const syncControls = () => {
        rankSelect.value = state.rank;
        search.value = state.query;
        sortSelect.value = `${state.sort}_${state.direction}`;
        const tiersTab = document.querySelector('.meta-view-tabs a[href*="vista=tiers"]');
        if (tiersTab) {
            const tiersUrl = new URL('meta.php', window.location.href);
            tiersUrl.searchParams.set('vista', 'tiers');
            tiersUrl.searchParams.set('rol', state.role);
            tiersUrl.searchParams.set('rango', state.rank);
            tiersTab.href = tiersUrl.href;
        }
        roleButtons.forEach(button => {
            const active = button.dataset.statsRole === state.role;
            button.classList.toggle('is-active', active);
            if (active) button.setAttribute('aria-current', 'page');
            else button.removeAttribute('aria-current');
            button.href = stateUrl({...state, role: button.dataset.statsRole}).href;
        });
    };

    const normalize = value => String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]/g, '');

    const setNotice = (message, kind = '') => {
        notice.textContent = message;
        notice.classList.toggle('is-warning', kind === 'warning');
        notice.classList.toggle('is-error', kind === 'error');
    };

    const emptyRow = message => {
        const row = document.createElement('tr');
        row.className = 'wildrift-empty-row';
        const cell = document.createElement('td');
        cell.colSpan = 4;
        cell.textContent = message;
        row.appendChild(cell);
        rows.replaceChildren(row);
    };

    const sourceDate = value => {
        const match = typeof value === 'string' && value.match(/^(\d{4})-(\d{2})-(\d{2})/);
        return match ? `${match[3]}/${match[2]}/${match[1]}` : 'No disponible';
    };

    const checkedDate = value => {
        if (!value) return 'No disponible';
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return 'No disponible';
        const parts = new Intl.DateTimeFormat('es-PA', {timeZone: 'America/Panama', day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hourCycle: 'h23'}).formatToParts(date);
        const values = {};
        parts.forEach(part => { if (part.type !== 'literal') values[part.type] = part.value; });
        return `${values.day}/${values.month}/${values.year} ${values.hour}:${values.minute}`;
    };

    const renderRows = () => {
        if (!snapshot) return;
        if (snapshot.status === 'unavailable') {
            emptyRow('Estadisticas no disponibles. Todavia no hay un conjunto de datos valido almacenado.');
            page.querySelector('[data-stats-visible]').textContent = '';
            return;
        }
        const query = normalize(state.query);
        const filtered = snapshot.champions.filter(champion => [champion.nombre, champion.id].some(value => normalize(value).includes(query)));
        const multiplier = state.direction === 'asc' ? 1 : -1;
        filtered.sort((left, right) => {
            const a = left[state.sort];
            const b = right[state.sort];
            if (typeof a !== 'number' || !Number.isFinite(a)) return 1;
            if (typeof b !== 'number' || !Number.isFinite(b)) return -1;
            return (a - b) * multiplier || String(left.nombre || left.id).localeCompare(String(right.nombre || right.id), 'es');
        });
        const borrowed = filtered.filter(champion => champion.is_fallback).length;
        page.querySelector('[data-stats-visible]').textContent = `${filtered.length} de ${snapshot.champions.length} campeones${borrowed ? ` · ${borrowed} de otro rango` : ''}`;
        if (!filtered.length) {
            emptyRow(query ? 'No hay campeones que coincidan con tu busqueda.' : 'La fuente no publica estadisticas para esta combinacion de posicion y rango.');
            return;
        }
        const fragment = document.createDocumentFragment();
        filtered.forEach(champion => {
            const row = document.createElement('tr');
            row.classList.toggle('is-fallback', champion.is_fallback === true);
            const identity = document.createElement('th');
            identity.scope = 'row';
            const localId = Number(champion.campeon_id);
            const name = champion.nombre || champion.id;
            const container = document.createElement(Number.isInteger(localId) && localId > 0 ? 'a' : 'div');
            if (container.tagName === 'A') container.href = `detalleCampeon.php?id=${localId}`;
            container.className = 'wildrift-champion-identity';
            const portrait = document.createElement('span');
            portrait.className = 'wildrift-champion-portrait';
            const initials = document.createElement('span');
            initials.textContent = name.slice(0, 2).toUpperCase();
            initials.setAttribute('aria-hidden', 'true');
            portrait.appendChild(initials);
            if (champion.imagen) {
                const image = document.createElement('img');
                image.src = champion.imagen;
                image.alt = '';
                image.loading = 'lazy';
                image.decoding = 'async';
                image.addEventListener('error', () => image.remove(), {once: true});
                portrait.appendChild(image);
            }
            const nameBlock = document.createElement('span');
            const nameText = document.createElement('strong');
            nameText.textContent = name;
            nameBlock.appendChild(nameText);
            if (champion.is_fallback === true) {
                const origin = document.createElement('small');
                origin.className = 'wildrift-fallback-label';
                origin.textContent = `Datos de ${ranks[champion.data_rank] || champion.data_rank}`;
                nameBlock.appendChild(origin);
            }
            if (!(Number.isInteger(localId) && localId > 0)) {
                const noProfile = document.createElement('small');
                noProfile.textContent = 'Sin ficha local';
                nameBlock.appendChild(noProfile);
            }
            container.append(portrait, nameBlock);
            identity.appendChild(container);
            row.appendChild(identity);
            metrics.forEach(metric => {
                const cell = document.createElement('td');
                const value = champion[metric];
                cell.textContent = typeof value === 'number' && Number.isFinite(value) && value >= 0 && value <= 100 ? `${value.toFixed(2)}%` : '—';
                cell.classList.toggle('is-sorted', state.sort === metric);
                if (metric === 'win_rate' && typeof value === 'number') {
                    cell.classList.toggle('is-positive', value >= 50);
                }
                row.appendChild(cell);
            });
            fragment.appendChild(row);
        });
        rows.replaceChildren(fragment);
    };

    const applySnapshot = data => {
        snapshot = data;
        lastAccepted = {role: state.role, rank: state.rank};
        page.dataset.statsState = data.status;
        statusPill.textContent = data.status === 'stale' ? 'Datos desactualizados' : data.status === 'fresh' ? 'Datos disponibles' : 'Sin datos disponibles';
        page.querySelector('[data-stats-date]').textContent = sourceDate(data.source_date);
        page.querySelector('[data-stats-checked]').textContent = checkedDate(data.last_checked_at);
        page.querySelector('[data-stats-count]').textContent = data.status === 'unavailable' ? '—' : data.champions.length;
        csrf = data.csrf || null;
        allowRefresh = data.can_refresh === true && !!csrf;
        refresh.hidden = !allowRefresh;
        if (data.status === 'unavailable') {
            emptyRow('Estadisticas no disponibles. Todavia no hay un conjunto de datos valido almacenado.');
            page.querySelector('[data-stats-visible]').textContent = '';
        } else {
            renderRows();
        }
        setNotice(data.warning || (data.status === 'stale'
            ? 'Mostrando los ultimos datos validos almacenados. No se pudo confirmar una actualizacion reciente.'
            : `Datos del servidor de China para ${roles[state.role]} · ${ranks[state.rank]}.`), data.status === 'fresh' ? '' : 'warning');
    };

    const load = async (force = false, restoreScroll = null) => {
        if (request) request.abort();
        const currentRequest = new AbortController();
        const sequence = ++requestSequence;
        request = currentRequest;
        page.classList.add('is-loading');
        results.setAttribute('aria-busy', 'true');
        refresh.disabled = true;
        refresh.textContent = force ? 'Actualizando...' : 'Actualizar datos';
        setNotice(force ? 'Comprobando si hay nuevos datos en la fuente...' : 'Consultando estadisticas para los filtros seleccionados...');
        const url = new URL('estadisticasWildRift.php', window.location.href);
        url.searchParams.set('rol', state.role);
        url.searchParams.set('rango', state.rank);
        url.searchParams.set('fallback', 'nearest');
        const options = {signal: currentRequest.signal, credentials: 'same-origin', headers: {Accept: 'application/json'}};
        if (force) {
            options.method = 'POST';
            options.body = new URLSearchParams({action: 'refresh', csrf, rol: state.role, rango: state.rank, fallback: 'nearest'});
        }
        try {
            const response = await fetch(url, options);
            if (!response.headers.get('content-type')?.includes('application/json')) {
                throw new Error(`El hosting devolvio una respuesta que no es JSON (HTTP ${response.status}).`);
            }
            let data;
            try {
                data = await response.json();
            } catch (parseError) {
                throw new Error(`El hosting devolvio un JSON incompleto (HTTP ${response.status}).`);
            }
            if (sequence !== requestSequence) return;
            if ([400, 401, 403, 429].includes(response.status)) {
                const error = new Error(data.warning || data.message || 'No se pudo completar la solicitud.');
                error.responseStatus = response.status;
                throw error;
            }
            if (!['fresh', 'stale', 'unavailable'].includes(data.status) || !Array.isArray(data.champions)) throw new Error('La respuesta de estadisticas esta incompleta.');
            if (data.rank !== state.rank || data.role !== state.role || data.fallback !== 'nearest') throw new Error('Los datos recibidos no corresponden a los filtros seleccionados.');
            if (data.status === 'unavailable' && snapshot && snapshot.status !== 'unavailable') {
                throw new Error(data.warning || data.message || 'El almacenamiento no esta disponible en este momento.');
            }
            const before = window.scrollY;
            applySnapshot(data);
            window.scrollTo({top: restoreScroll === null ? before : restoreScroll, left: window.scrollX, behavior: 'instant'});
        } catch (error) {
            if (error.name === 'AbortError' || sequence !== requestSequence) return;
            if (snapshot && snapshot.status !== 'unavailable') {
                state.role = lastAccepted.role;
                state.rank = lastAccepted.rank;
                syncControls();
                updateHistory(false);
                const retainedStatus = [400, 401, 403, 429].includes(error.responseStatus) ? snapshot.status : 'stale';
                page.dataset.statsState = retainedStatus;
                statusPill.textContent = retainedStatus === 'fresh' ? 'Datos disponibles' : 'Datos desactualizados';
                renderRows();
                setNotice(`${error.message} Se conservan los ultimos datos mostrados para ${roles[state.role]} · ${ranks[state.rank]}.`, 'warning');
            } else {
                statusPill.textContent = 'Sin datos disponibles';
                page.dataset.statsState = 'unavailable';
                emptyRow('Estadisticas no disponibles. No se mostraran porcentajes sin una fuente valida.');
                setNotice(error.message, 'error');
            }
        } finally {
            if (request === currentRequest) {
                request = null;
                page.classList.remove('is-loading');
                results.removeAttribute('aria-busy');
                refresh.disabled = false;
                refresh.textContent = 'Actualizar datos';
            }
        }
    };

    roleButtons.forEach(button => button.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (button.dataset.statsRole === state.role) return;
        state.role = button.dataset.statsRole;
        syncControls();
        updateHistory(true);
        load();
    }));
    rankSelect.addEventListener('change', () => {
        state.rank = rankSelect.value;
        syncControls();
        updateHistory(true);
        load();
    });
    search.addEventListener('input', () => {
        state.query = search.value;
        updateHistory(false);
        syncControls();
        renderRows();
    });
    sortSelect.addEventListener('change', () => {
        const match = sortSelect.value.match(/^(win_rate|pick_rate|ban_rate)_(asc|desc)$/);
        if (!match) return;
        state.sort = match[1];
        state.direction = match[2];
        updateHistory(true);
        syncControls();
        renderRows();
    });
    refresh.addEventListener('click', () => { if (allowRefresh && !request) load(true); });
    window.addEventListener('popstate', event => {
        if (new URL(window.location.href).searchParams.get('vista') === 'tiers') {
            window.location.reload();
            return;
        }
        state = readState();
        syncControls();
        load(false, Number.isFinite(event.state?.scrollY) ? event.state.scrollY : null);
    });
    window.addEventListener('beforeunload', () => {
        try { sessionStorage.setItem(positionKey, JSON.stringify({url: window.location.href, scrollY: window.scrollY})); } catch (error) {}
    });

    state = readState();
    syncControls();
    updateHistory(false);
    let restoreScroll = null;
    try {
        const saved = JSON.parse(sessionStorage.getItem(positionKey) || 'null');
        if (saved?.url === window.location.href && Number.isFinite(saved.scrollY)) restoreScroll = saved.scrollY;
    } catch (error) {}
    load(false, restoreScroll);
})();
