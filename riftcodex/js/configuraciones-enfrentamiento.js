(function () {
    'use strict';

    var panel = document.getElementById('matchupChampionBuilds');
    var championName = document.getElementById('matchupBuildChampionName');
    var status = document.getElementById('matchupBuildStatus');
    var list = document.getElementById('matchupBuildList');
    var select = document.getElementById('miCampeonSelect');
    var request = null;

    if (!panel || !championName || !status || !list || !select) {
        return;
    }

    function escapeText(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function renderBuild(build) {
        var items = (build.items || []).map(function (item) {
            return '<img src="' + escapeText(item.imagen) + '" alt="' + escapeText(item.nombre) + '" title="' + escapeText(item.orden + '. ' + item.nombre) + '" width="30" height="30" loading="lazy" decoding="async">';
        }).join('');
        var alternative = Number(build.alternatives) > 0
            ? '<small>+' + Number(build.alternatives) + ' alt.</small>'
            : '';
        var roleIcons = (build.role_icons || []).map(function (role) {
            var labels = { top: 'Top', jungla: 'Jungla', mid: 'Mid', adc: 'ADC', support: 'Support' };
            return '<img class="matchup-build-role-icon" src="assets/roles/' + escapeText(role) + '.svg" alt="' + escapeText(labels[role] || role) + '" width="18" height="18" loading="lazy">';
        }).join('');

        return '<a class="matchup-build-chip" href="detalleCampeon.php?id=' + Number(select.value) + '#builds">'
            + '<span><strong>' + escapeText(build.nombre) + '</strong><small class="matchup-build-role">' + roleIcons + '<span>' + escapeText(build.rol || 'General') + '</span></small></span>'
            + '<span class="matchup-build-items">' + items + '</span>'
            + alternative
            + '</a>';
    }

    async function loadBuilds(championId) {
        championId = Number(championId) || 0;
        if (!championId) {
            panel.hidden = true;
            list.innerHTML = '';
            return;
        }

        if (request) request.abort();
        request = new AbortController();
        panel.hidden = false;
        championName.textContent = select.options[select.selectedIndex] ? select.options[select.selectedIndex].textContent : 'campeon';
        status.textContent = 'Cargando...';
        list.innerHTML = '';

        try {
            var response = await fetch('configuracionesEnfrentamiento.php?campeon_id=' + encodeURIComponent(championId), {
                signal: request.signal,
                headers: { 'Accept': 'application/json' }
            });
            var data = await response.json();
            if (!response.ok || !data.ok) throw new Error(data.message || 'No se pudieron cargar las builds.');

            championName.textContent = data.champion.nombre;
            status.textContent = data.builds.length
                ? data.builds.length + (data.builds.length === 1 ? ' build' : ' builds')
                : 'Sin builds registradas';
            list.innerHTML = data.builds.length
                ? data.builds.map(renderBuild).join('')
                : '<span class="matchup-build-empty">Este campeon aun no tiene builds.</span>';
        } catch (error) {
            if (error.name === 'AbortError') return;
            status.textContent = 'No disponible';
            list.innerHTML = '<span class="matchup-build-empty">No se pudieron cargar las builds.</span>';
        }
    }

    window.loadMatchupChampionBuilds = loadBuilds;
    select.addEventListener('change', function () {
        loadBuilds(select.value);
    });
    loadBuilds(select.value);
}());
