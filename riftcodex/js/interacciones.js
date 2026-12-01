// Filtro de búsqueda de campeones por nombre - soporte completo
function filtrarCampeonesBase() {
    const buscador = document.getElementById('buscadorCampeones');
    const mensajeSinResultados = document.getElementById('mensajeSinResultados');
    const filtroEstadoCounters = document.getElementById('filtroEstadoCounters');
    const filtroRevisionCampeones = document.getElementById('filtroRevisionCampeones');
    const contadorCampeones = document.getElementById('contadorCampeones');
    if (!buscador) return;

    const texto = buscador.value.toLowerCase().trim();
    const estadoSeleccionado = filtroEstadoCounters ? filtroEstadoCounters.value : 'todos';
    const revisionSeleccionada = filtroRevisionCampeones ? filtroRevisionCampeones.value : 'todos';
    const rolSeleccionado = document.querySelector('.champion-role-filter.is-active')?.dataset.role || 'todos';
    const cartas = document.querySelectorAll('.card-campeon');
    let encontrados = 0;

    cartas.forEach(carta => {
        const nombre = carta.querySelector('h3').textContent.toLowerCase();
        const estadoCarta = carta.dataset.counterStatus || '';
        const revisionCarta = carta.dataset.reviewStatus || 'sin-revisar';
        const rolesCarta = (carta.dataset.roles || '').split(' ').filter(Boolean);
        const coincideTexto = nombre.includes(texto) || texto === '';
        const coincideEstado = !filtroEstadoCounters || estadoSeleccionado === 'todos' || estadoCarta === estadoSeleccionado;
        const coincideRevision = revisionSeleccionada === 'todos' || revisionCarta === revisionSeleccionada;
        const coincideRol = rolSeleccionado === 'todos' || rolesCarta.includes(rolSeleccionado);
        const visible = coincideTexto && coincideEstado && coincideRevision && coincideRol;

        carta.style.display = visible ? 'block' : 'none';
        if (visible) encontrados++;
    });

    if (mensajeSinResultados) {
        mensajeSinResultados.style.display = encontrados === 0 ? 'block' : 'none';
    }

    if (contadorCampeones) {
        contadorCampeones.textContent = encontrados;
    }
}

function inicializarContadorActualizacion() {
    const root = document.getElementById('patchCountdown');
    if (!root) return;

    const statusEl = document.getElementById('countdownStatus');
    const targetEl = document.getElementById('countdownTarget');
    const timezonesEl = document.getElementById('countdownTimezones');
    const nextChampionsListEl = document.getElementById('nextChampionsList');
    const nextChampionsCountEl = document.getElementById('nextChampionsCount');
    const daysEl = document.getElementById('countdownDays');
    const statePillEl = document.getElementById('countdownStatePill');
    const baseTimeEl = document.getElementById('countdownBaseTime');
    const dateInput = document.getElementById('countdownDate');
    const noDateInput = document.getElementById('countdownNoDate');
    const champ1Input = document.getElementById('nextChampion1');
    const champ2Input = document.getElementById('nextChampion2');
    const champ3Input = document.getElementById('nextChampion3');
    const saveDateBtn = document.getElementById('saveCountdownSettings');
    const saveChampionsBtn = document.getElementById('saveNextChampions');
    const patchNotesVideoInput = document.getElementById('patchNotesVideoUrl');
    const savePatchNotesVideoBtn = document.getElementById('savePatchNotesVideo');
    const nextPatchPageInput = document.getElementById('nextPatchPageUrl');
    const nextPatchPageTitleInput = document.getElementById('nextPatchPageTitle');
    const nextPatchPageDescriptionInput = document.getElementById('nextPatchPageDescription');
    const nextPatchNoNotesInput = document.getElementById('nextPatchNoNotes');
    const saveNextPatchPageBtn = document.getElementById('saveNextPatchPage');
    const currentPatchVideoInput = document.getElementById('currentPatchVideoUrl');
    const saveCurrentPatchVideoBtn = document.getElementById('saveCurrentPatchVideo');
    const patchNotesPageInput = document.getElementById('patchNotesPageUrl');
    const patchNotesPageTitleInput = document.getElementById('patchNotesPageTitle');
    const patchNotesPageDescriptionInput = document.getElementById('patchNotesPageDescription');
    const currentPatchNoNotesInput = document.getElementById('currentPatchNoNotes');
    const savePatchNotesPageBtn = document.getElementById('savePatchNotesPage');
    const saveDateMessageEl = document.getElementById('countdownSaveMessage');
    const saveChampionsMessageEl = document.getElementById('saveNextChampionsMessage');
    const savePatchNotesVideoMessageEl = document.getElementById('savePatchNotesVideoMessage');
    const saveNextPatchPageMessageEl = document.getElementById('saveNextPatchPageMessage');
    const saveCurrentPatchVideoMessageEl = document.getElementById('saveCurrentPatchVideoMessage');
    const savePatchNotesPageMessageEl = document.getElementById('savePatchNotesPageMessage');
    const patchNotesVideoFrame = document.getElementById('patchNotesVideoFrame');
    const patchNotesVideoEmptyEl = document.getElementById('patchNotesVideoEmpty');
    const currentPatchVideoFrame = document.getElementById('currentPatchVideoFrame');
    const currentPatchVideoEmptyEl = document.getElementById('currentPatchVideoEmpty');
    const nextPatchPageLinkEl = document.getElementById('nextPatchPageLink');
    const nextPatchPageLinkTitleEl = document.getElementById('nextPatchPageLinkTitle');
    const nextPatchPageLinkDescriptionEl = document.getElementById('nextPatchPageLinkDescription');
    const nextPatchPageEmptyEl = document.getElementById('nextPatchPageEmpty');
    const patchNotesPageLinkEl = document.getElementById('patchNotesPageLink');
    const patchNotesPageLinkTitleEl = document.getElementById('patchNotesPageLinkTitle');
    const patchNotesPageLinkDescriptionEl = document.getElementById('patchNotesPageLinkDescription');
    const patchNotesPageEmptyEl = document.getElementById('patchNotesPageEmpty');

    const canEdit = root.dataset.canEdit === '1';
    let nextChampionsData = ['', '', ''];
    let championImages = {};
    try {
        const parsed = JSON.parse(root.dataset.nextChampions || '[]');
        if (Array.isArray(parsed)) {
            nextChampionsData = parsed;
        }
    } catch (_) {
        nextChampionsData = ['', '', ''];
    }

    try {
        const parsedImages = JSON.parse(root.dataset.championImages || '{}');
        if (parsedImages && typeof parsedImages === 'object') {
            championImages = parsedImages;
        }
    } catch (_) {
        championImages = {};
    }

    const normalizarCampeones = values => {
        const normalized = Array.isArray(values) ? values.slice(0, 3) : [];
        while (normalized.length < 3) {
            normalized.push('');
        }

        return normalized.map(name => String(name || '').trim().slice(0, 40));
    };

    const defaultConfig = {
        noOfficialDate: root.dataset.noOfficialDate === '1',
        targetDate: root.dataset.targetDate || '2026-06-01T12:00',
        nextChampions: normalizarCampeones(nextChampionsData),
        patchNotesVideoUrl: String(root.dataset.patchNotesVideoUrl || '').trim().slice(0, 300),
        currentPatchVideoUrl: String(root.dataset.currentPatchVideoUrl || '').trim().slice(0, 300),
        nextPatchPageUrl: String(root.dataset.nextPatchPageUrl || '').trim().slice(0, 300),
        nextPatchPageTitle: String(root.dataset.nextPatchPageTitle || 'Ver notas del proximo parche').trim().slice(0, 80),
        nextPatchPageDescription: String(root.dataset.nextPatchPageDescription || 'Preview y cambios esperados del siguiente parche.').trim().slice(0, 180),
        nextPatchNoNotes: root.dataset.nextPatchPageNoNotes === '1',
        patchNotesPageUrl: String(root.dataset.patchNotesPageUrl || '').trim().slice(0, 300),
        patchNotesPageTitle: String(root.dataset.patchNotesPageTitle || 'Ver pagina oficial del parche').trim().slice(0, 80),
        patchNotesPageDescription: String(root.dataset.patchNotesPageDescription || 'Notas y detalles del siguiente parche.').trim().slice(0, 180),
        currentPatchNoNotes: root.dataset.currentPatchPageNoNotes === '1'
    };

    let config = Object.assign({}, defaultConfig);

    const setTimeValues = days => {
        daysEl.textContent = String(days).padStart(2, '0');
    };

    const setCountdownState = (label, state = '') => {
        if (!statePillEl) return;

        statePillEl.textContent = label;
        statePillEl.classList.remove('is-live', 'is-waiting', 'is-muted', 'is-error');
        if (state) {
            statePillEl.classList.add(state);
        }
    };

    const renderNextChampions = () => {
        if (!nextChampionsListEl) return;

        const champs = normalizarCampeones(config.nextChampions);
        let html = '';
        let hasData = false;
        let configuredCount = 0;

        champs.forEach((name, index) => {
            const safeName = name.replace(/</g, '&lt;').replace(/>/g, '&gt;');
            if (safeName) {
                hasData = true;
                configuredCount++;
                const imageSrc = championImages[name] || '';
                const imageHtml = imageSrc
                    ? `<img class="next-champion-image" src="${imageSrc}" alt="${safeName}" loading="lazy" decoding="async">`
                    : '<span class="next-champion-image placeholder"></span>';

                html += `<li>${imageHtml}<span class="next-champion-copy"><span class="next-champion-order">Slot ${index + 1}</span><span class="next-champion-name">${safeName}</span></span></li>`;
            }
        });

        if (!hasData) {
            html = '<li class="empty"><span class="next-champion-image placeholder"></span><span class="next-champion-copy"><span class="next-champion-order">Pendiente</span><span class="next-champion-name">Sin informacion oficial aun</span></span></li>';
        }

        nextChampionsListEl.innerHTML = html;
        if (nextChampionsCountEl) {
            nextChampionsCountEl.textContent = `${configuredCount}/3`;
        }
    };

    const parsePanamaDateTime = value => {
        const match = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/.exec(value || '');
        if (!match) return null;

        const year = Number(match[1]);
        const month = Number(match[2]);
        const day = Number(match[3]);
        const hour = Number(match[4]);
        const minute = Number(match[5]);

        // Panama usa UTC-5 todo el ano: para obtener UTC se suman 5 horas.
        return new Date(Date.UTC(year, month - 1, day, hour + 5, minute, 0));
    };

    const formatearZona = (date, timeZone) => {
        try {
            return new Intl.DateTimeFormat('es-419', {
                weekday: 'short',
                day: '2-digit',
                month: 'short',
                hour: 'numeric',
                minute: '2-digit',
                hour12: true,
                timeZone
            }).format(date);
        } catch (_) {
            return date.toLocaleString('es-MX');
        }
    };

    const renderTimezones = date => {
        if (!timezonesEl) return;

        const zones = [
            {
                codes: ['mx'],
                label: 'Mexico',
                tz: 'America/Mexico_City'
            },
            {
                codes: ['gt', 'hn', 'sv', 'ni', 'cr'],
                label: 'Centroamerica',
                tz: 'America/Guatemala'
            },
            {
                codes: ['pa'],
                label: 'Panama',
                tz: 'America/Panama'
            },
            {
                codes: ['co', 'pe', 'ec'],
                label: 'Sudamerica',
                tz: 'America/Bogota'
            },
            {
                codes: ['cl', 'bo', 've'],
                label: 'Sudamerica',
                tz: 'America/La_Paz'
            },
            {
                codes: ['ar', 'uy', 'py', 'br'],
                label: 'Sudamerica',
                tz: 'America/Argentina/Buenos_Aires'
            }
        ];

        let html = '';
        zones.forEach(zone => {
            const flagsHtml = zone.codes
                .map(code => `<img class="timezone-flag" src="https://flagcdn.com/w40/${code}.png" alt="Bandera ${code.toUpperCase()}" width="40" height="30" loading="lazy" decoding="async">`)
                .join('');

            html += `<div class="countdown-timezones-row"><strong class="timezone-label"><span class="timezone-flags">${flagsHtml}</span><span>${zone.label}</span></strong><span>${formatearZona(date, zone.tz)}</span></div>`;
        });
        timezonesEl.innerHTML = html;
    };

    const formatearFecha = date => {
        try {
            return date.toLocaleString('es-MX', {
                dateStyle: 'full',
                timeStyle: 'short'
            });
        } catch (_) {
            return date.toLocaleString('es-MX');
        }
    };

    const obtenerYouTubeId = url => {
        const value = String(url || '').trim();
        if (!value) return '';

        let parsed;
        try {
            parsed = new URL(value, window.location.origin);
        } catch (_) {
            return '';
        }

        const host = parsed.hostname.toLowerCase().replace(/^www\./, '');
        let videoId = '';

        if (host === 'youtu.be') {
            videoId = parsed.pathname.split('/').filter(Boolean)[0] || '';
        } else if (host.includes('youtube.com') || host.includes('youtube-nocookie.com')) {
            if (parsed.pathname === '/watch') {
                videoId = parsed.searchParams.get('v') || '';
            } else if (parsed.pathname.startsWith('/embed/')) {
                videoId = parsed.pathname.split('/embed/')[1].split('/')[0];
            } else if (parsed.pathname.startsWith('/shorts/')) {
                videoId = parsed.pathname.split('/shorts/')[1].split('/')[0];
            }
        }

        if (!/^[a-zA-Z0-9_-]{11}$/.test(videoId)) {
            return '';
        }

        return videoId;
    };

    const renderPatchNotesVideo = () => {
        if (!patchNotesVideoFrame || !patchNotesVideoEmptyEl) return;

        const videoId = obtenerYouTubeId(config.patchNotesVideoUrl);
        if (!videoId) {
            patchNotesVideoFrame.style.display = 'none';
            patchNotesVideoFrame.removeAttribute('src');
            patchNotesVideoEmptyEl.style.display = 'block';
            patchNotesVideoEmptyEl.textContent = config.patchNotesVideoUrl
                ? 'El enlace de YouTube no es valido. Usa un enlace de video o shorts.'
                : 'No hay video configurado todavia.';
            return;
        }

        patchNotesVideoFrame.style.display = 'block';
        patchNotesVideoFrame.src = `https://www.youtube.com/embed/${videoId}`;
        patchNotesVideoEmptyEl.style.display = 'none';
    };

    const renderCurrentPatchVideo = () => {
        if (!currentPatchVideoFrame || !currentPatchVideoEmptyEl) return;

        const videoId = obtenerYouTubeId(config.currentPatchVideoUrl);
        if (!videoId) {
            currentPatchVideoFrame.style.display = 'none';
            currentPatchVideoFrame.removeAttribute('src');
            currentPatchVideoEmptyEl.style.display = 'block';
            currentPatchVideoEmptyEl.textContent = config.currentPatchVideoUrl
                ? 'El enlace de YouTube no es valido. Usa un enlace de video o shorts.'
                : 'No hay video configurado todavia.';
            return;
        }

        currentPatchVideoFrame.style.display = 'block';
        currentPatchVideoFrame.src = `https://www.youtube.com/embed/${videoId}`;
        currentPatchVideoEmptyEl.style.display = 'none';
    };

    const normalizarUrl = value => {
        const raw = String(value || '').trim();
        if (!raw) return '';
        const withProtocol = /^https?:\/\//i.test(raw) ? raw : `https://${raw}`;
        try {
            const parsed = new URL(withProtocol);
            if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
                return '';
            }
            return parsed.toString().slice(0, 300);
        } catch (_) {
            return '';
        }
    };

    const renderPatchLink = (options) => {
        const {
            linkEl,
            titleEl,
            descriptionEl,
            emptyEl,
            title,
            description,
            url,
            noNotes
        } = options;

        if (!linkEl || !emptyEl) return;

        if (titleEl) {
            titleEl.textContent = title;
        }
        if (descriptionEl) {
            descriptionEl.textContent = description;
        }

        if (noNotes) {
            linkEl.style.display = 'none';
            linkEl.removeAttribute('href');
            emptyEl.style.display = 'block';
            emptyEl.textContent = 'No hay notas del parche de momento.';
            return;
        }

        const validUrl = normalizarUrl(url);
        if (!validUrl) {
            linkEl.style.display = 'none';
            linkEl.removeAttribute('href');
            emptyEl.style.display = 'block';
            emptyEl.textContent = url
                ? 'El enlace de la pagina no es valido.'
                : 'No hay enlace configurado todavia.';
            return;
        }

        linkEl.style.display = 'flex';
        linkEl.href = validUrl;
        emptyEl.style.display = 'none';
    };

    const renderNextPatchPageLink = () => {
        const title = String(config.nextPatchPageTitle || '').trim() || 'Ver notas del proximo parche';
        const description = String(config.nextPatchPageDescription || '').trim() || 'Preview y cambios esperados del siguiente parche.';
        renderPatchLink({
            linkEl: nextPatchPageLinkEl,
            titleEl: nextPatchPageLinkTitleEl,
            descriptionEl: nextPatchPageLinkDescriptionEl,
            emptyEl: nextPatchPageEmptyEl,
            title,
            description,
            url: config.nextPatchPageUrl,
            noNotes: !!config.nextPatchNoNotes
        });
    };

    const renderCurrentPatchPageLink = () => {
        const title = String(config.patchNotesPageTitle || '').trim() || 'Ver pagina oficial del parche';
        const description = String(config.patchNotesPageDescription || '').trim() || 'Notas y detalles del siguiente parche.';
        renderPatchLink({
            linkEl: patchNotesPageLinkEl,
            titleEl: patchNotesPageLinkTitleEl,
            descriptionEl: patchNotesPageLinkDescriptionEl,
            emptyEl: patchNotesPageEmptyEl,
            title,
            description,
            url: config.patchNotesPageUrl,
            noNotes: !!config.currentPatchNoNotes
        });
    };

    const renderCountdown = () => {
        if (config.noOfficialDate || !config.targetDate) {
            statusEl.textContent = 'Sin fecha oficial por ahora';
            targetEl.textContent = 'Riot aun no confirma la fecha del siguiente parche.';
            setCountdownState('Sin fecha', 'is-muted');
            if (baseTimeEl) {
                baseTimeEl.textContent = 'Por confirmar';
            }
            if (timezonesEl) {
                timezonesEl.innerHTML = '';
            }
            setTimeValues('--');
            return;
        }

        const targetDate = parsePanamaDateTime(config.targetDate);
        if (!targetDate || Number.isNaN(targetDate.getTime())) {
            statusEl.textContent = 'Fecha invalida';
            targetEl.textContent = 'Configura una nueva fecha para continuar.';
            setCountdownState('Revisar', 'is-error');
            if (baseTimeEl) {
                baseTimeEl.textContent = 'Fecha invalida';
            }
            if (timezonesEl) {
                timezonesEl.innerHTML = '';
            }
            setTimeValues('--');
            return;
        }

        const now = new Date();
        const diff = targetDate.getTime() - now.getTime();

        const targetDateString = formatearFecha(targetDate);
        targetEl.textContent = `Fecha estimada (hora de Panama): ${targetDateString}`;
        if (baseTimeEl) {
            baseTimeEl.textContent = formatearZona(targetDate, 'America/Panama');
        }
        renderTimezones(targetDate);

        if (diff <= 0) {
            statusEl.textContent = 'La actualizacion ya deberia estar disponible';
            setCountdownState('Disponible', 'is-live');
            setTimeValues(0);
            return;
        }

        statusEl.textContent = 'Dias restantes para la proxima actualizacion';
        setCountdownState('En espera', 'is-waiting');

        const days = Math.ceil(diff / 86400000);
        setTimeValues(days);
    };

    if (canEdit && dateInput && noDateInput) {
        dateInput.value = config.targetDate;
        noDateInput.checked = config.noOfficialDate;
        dateInput.disabled = config.noOfficialDate;
        if (champ1Input && champ2Input && champ3Input) {
            champ1Input.value = config.nextChampions[0] || '';
            champ2Input.value = config.nextChampions[1] || '';
            champ3Input.value = config.nextChampions[2] || '';
        }
        if (patchNotesVideoInput) {
            patchNotesVideoInput.value = config.patchNotesVideoUrl || '';
        }
        if (nextPatchPageInput) {
            nextPatchPageInput.value = config.nextPatchPageUrl || '';
        }
        if (nextPatchPageTitleInput) {
            nextPatchPageTitleInput.value = config.nextPatchPageTitle || '';
        }
        if (nextPatchPageDescriptionInput) {
            nextPatchPageDescriptionInput.value = config.nextPatchPageDescription || '';
        }
        if (nextPatchNoNotesInput) {
            nextPatchNoNotesInput.checked = !!config.nextPatchNoNotes;
        }
        if (currentPatchVideoInput) {
            currentPatchVideoInput.value = config.currentPatchVideoUrl || '';
        }
        if (patchNotesPageInput) {
            patchNotesPageInput.value = config.patchNotesPageUrl || '';
        }
        if (patchNotesPageTitleInput) {
            patchNotesPageTitleInput.value = config.patchNotesPageTitle || '';
        }
        if (patchNotesPageDescriptionInput) {
            patchNotesPageDescriptionInput.value = config.patchNotesPageDescription || '';
        }
        if (currentPatchNoNotesInput) {
            currentPatchNoNotesInput.checked = !!config.currentPatchNoNotes;
        }

        const setSaveMessage = (element, message, type = '') => {
            if (!element) return;
            element.textContent = message;
            element.classList.remove('success', 'error');
            if (type) {
                element.classList.add(type);
            }
        };

        const guardarConfiguracion = (payload, messageElement) => {
            fetch('guardarConfigCuentaRegresiva.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            })
                .then(response => {
                    return response.text().then(text => ({
                        ok: response.ok,
                        text
                    }));
                })
                .then(responseData => {
                    const ok = responseData.ok;
                    const text = responseData.text;
                    let result;
                    try {
                        result = JSON.parse(text);
                    } catch (_) {
                        setSaveMessage(messageElement, 'Respuesta invalida del servidor al guardar.', 'error');
                        return;
                    }

                    if (!ok || !result.ok) {
                        setSaveMessage(messageElement, (result && result.message) || 'No se pudo guardar la configuracion.', 'error');
                        return;
                    }

                    config = {
                        noOfficialDate: result.data.noOfficialDate,
                        targetDate: result.data.targetDate,
                        nextChampions: normalizarCampeones(result.data.nextChampions),
                        patchNotesVideoUrl: String(result.data.patchNotesVideoUrl || '').trim().slice(0, 300),
                        currentPatchVideoUrl: String(result.data.currentPatchVideoUrl || '').trim().slice(0, 300),
                        nextPatchPageUrl: String(result.data.nextPatchPageUrl || '').trim().slice(0, 300),
                        nextPatchPageTitle: String(result.data.nextPatchPageTitle || 'Ver notas del proximo parche').trim().slice(0, 80),
                        nextPatchPageDescription: String(result.data.nextPatchPageDescription || 'Preview y cambios esperados del siguiente parche.').trim().slice(0, 180),
                        nextPatchNoNotes: !!result.data.nextPatchNoNotes,
                        patchNotesPageUrl: String(result.data.patchNotesPageUrl || '').trim().slice(0, 300),
                        patchNotesPageTitle: String(result.data.patchNotesPageTitle || 'Ver pagina oficial del parche').trim().slice(0, 80),
                        patchNotesPageDescription: String(result.data.patchNotesPageDescription || 'Notas y detalles del siguiente parche.').trim().slice(0, 180),
                        currentPatchNoNotes: !!result.data.currentPatchNoNotes
                    };

                    dateInput.value = config.targetDate;
                    noDateInput.checked = config.noOfficialDate;
                    dateInput.disabled = config.noOfficialDate;
                    if (champ1Input && champ2Input && champ3Input) {
                        champ1Input.value = config.nextChampions[0] || '';
                        champ2Input.value = config.nextChampions[1] || '';
                        champ3Input.value = config.nextChampions[2] || '';
                    }
                    if (patchNotesVideoInput) {
                        patchNotesVideoInput.value = config.patchNotesVideoUrl || '';
                    }
                    if (nextPatchPageInput) {
                        nextPatchPageInput.value = config.nextPatchPageUrl || '';
                    }
                    if (nextPatchPageTitleInput) {
                        nextPatchPageTitleInput.value = config.nextPatchPageTitle || '';
                    }
                    if (nextPatchPageDescriptionInput) {
                        nextPatchPageDescriptionInput.value = config.nextPatchPageDescription || '';
                    }
                    if (nextPatchNoNotesInput) {
                        nextPatchNoNotesInput.checked = !!config.nextPatchNoNotes;
                    }
                    if (currentPatchVideoInput) {
                        currentPatchVideoInput.value = config.currentPatchVideoUrl || '';
                    }
                    if (patchNotesPageInput) {
                        patchNotesPageInput.value = config.patchNotesPageUrl || '';
                    }
                    if (patchNotesPageTitleInput) {
                        patchNotesPageTitleInput.value = config.patchNotesPageTitle || '';
                    }
                    if (patchNotesPageDescriptionInput) {
                        patchNotesPageDescriptionInput.value = config.patchNotesPageDescription || '';
                    }
                    if (currentPatchNoNotesInput) {
                        currentPatchNoNotesInput.checked = !!config.currentPatchNoNotes;
                    }

                    setSaveMessage(messageElement, 'Configuracion guardada correctamente.', 'success');
                    renderNextChampions();
                    renderCountdown();
                    renderPatchNotesVideo();
                    renderCurrentPatchVideo();
                    renderNextPatchPageLink();
                    renderCurrentPatchPageLink();
                })
                .catch(() => {
                    setSaveMessage(messageElement, 'Error de conexion al guardar la configuracion.', 'error');
                });
        };

        noDateInput.addEventListener('change', () => {
            dateInput.disabled = noDateInput.checked;
            setSaveMessage(saveDateMessageEl, '');
        });

        if (!window.fetch) {
            setSaveMessage(saveDateMessageEl, 'Tu navegador no soporta esta funcion. Actualiza el navegador.', 'error');
            if (saveChampionsMessageEl) {
                setSaveMessage(saveChampionsMessageEl, 'Tu navegador no soporta esta funcion. Actualiza el navegador.', 'error');
            }
            if (savePatchNotesVideoMessageEl) {
                setSaveMessage(savePatchNotesVideoMessageEl, 'Tu navegador no soporta esta funcion. Actualiza el navegador.', 'error');
            }
            if (saveNextPatchPageMessageEl) {
                setSaveMessage(saveNextPatchPageMessageEl, 'Tu navegador no soporta esta funcion. Actualiza el navegador.', 'error');
            }
            if (saveCurrentPatchVideoMessageEl) {
                setSaveMessage(saveCurrentPatchVideoMessageEl, 'Tu navegador no soporta esta funcion. Actualiza el navegador.', 'error');
            }
            if (savePatchNotesPageMessageEl) {
                setSaveMessage(savePatchNotesPageMessageEl, 'Tu navegador no soporta esta funcion. Actualiza el navegador.', 'error');
            }
        } else {
            if (saveDateBtn) {
                saveDateBtn.addEventListener('click', () => {
                    if (!noDateInput.checked && !dateInput.value) {
                        setSaveMessage(saveDateMessageEl, 'Debes seleccionar una fecha o activar Sin fecha oficial.', 'error');
                        return;
                    }

                    const payload = {
                        noOfficialDate: noDateInput.checked,
                        targetDate: dateInput.value,
                        nextChampions: normalizarCampeones(config.nextChampions),
                        patchNotesVideoUrl: config.patchNotesVideoUrl,
                        currentPatchVideoUrl: config.currentPatchVideoUrl,
                        nextPatchPageUrl: config.nextPatchPageUrl,
                        nextPatchPageTitle: config.nextPatchPageTitle,
                        nextPatchPageDescription: config.nextPatchPageDescription,
                        nextPatchNoNotes: !!config.nextPatchNoNotes,
                        patchNotesPageUrl: config.patchNotesPageUrl,
                        patchNotesPageTitle: config.patchNotesPageTitle,
                        patchNotesPageDescription: config.patchNotesPageDescription,
                        currentPatchNoNotes: !!config.currentPatchNoNotes
                    };

                    guardarConfiguracion(payload, saveDateMessageEl);
                });
            }

            if (saveChampionsBtn && champ1Input && champ2Input && champ3Input) {
                saveChampionsBtn.addEventListener('click', () => {
                    const selected = normalizarCampeones([
                        champ1Input.value,
                        champ2Input.value,
                        champ3Input.value
                    ]);

                    const payload = {
                        noOfficialDate: noDateInput.checked,
                        targetDate: dateInput.value,
                        nextChampions: selected,
                        patchNotesVideoUrl: config.patchNotesVideoUrl,
                        currentPatchVideoUrl: config.currentPatchVideoUrl,
                        nextPatchPageUrl: config.nextPatchPageUrl,
                        nextPatchPageTitle: config.nextPatchPageTitle,
                        nextPatchPageDescription: config.nextPatchPageDescription,
                        nextPatchNoNotes: !!config.nextPatchNoNotes,
                        patchNotesPageUrl: config.patchNotesPageUrl,
                        patchNotesPageTitle: config.patchNotesPageTitle,
                        patchNotesPageDescription: config.patchNotesPageDescription,
                        currentPatchNoNotes: !!config.currentPatchNoNotes
                    };

                    guardarConfiguracion(payload, saveChampionsMessageEl || saveDateMessageEl);
                });
            }

            if (savePatchNotesVideoBtn && patchNotesVideoInput) {
                savePatchNotesVideoBtn.addEventListener('click', () => {
                    const videoUrl = String(patchNotesVideoInput.value || '').trim().slice(0, 300);

                    const payload = {
                        noOfficialDate: noDateInput.checked,
                        targetDate: dateInput.value,
                        nextChampions: normalizarCampeones(config.nextChampions),
                        patchNotesVideoUrl: videoUrl,
                        currentPatchVideoUrl: config.currentPatchVideoUrl,
                        nextPatchPageUrl: config.nextPatchPageUrl,
                        nextPatchPageTitle: config.nextPatchPageTitle,
                        nextPatchPageDescription: config.nextPatchPageDescription,
                        nextPatchNoNotes: !!config.nextPatchNoNotes,
                        patchNotesPageUrl: config.patchNotesPageUrl,
                        patchNotesPageTitle: config.patchNotesPageTitle,
                        patchNotesPageDescription: config.patchNotesPageDescription,
                        currentPatchNoNotes: !!config.currentPatchNoNotes
                    };

                    guardarConfiguracion(payload, savePatchNotesVideoMessageEl || saveDateMessageEl);
                });
            }

            if (saveNextPatchPageBtn && nextPatchPageInput) {
                saveNextPatchPageBtn.addEventListener('click', () => {
                    const pageUrl = String(nextPatchPageInput.value || '').trim().slice(0, 300);
                    const pageTitle = String((nextPatchPageTitleInput && nextPatchPageTitleInput.value) || '').trim().slice(0, 80) || 'Ver notas del proximo parche';
                    const pageDescription = String((nextPatchPageDescriptionInput && nextPatchPageDescriptionInput.value) || '').trim().slice(0, 180) || 'Preview y cambios esperados del siguiente parche.';
                    const noNotes = !!(nextPatchNoNotesInput && nextPatchNoNotesInput.checked);

                    const payload = {
                        noOfficialDate: noDateInput.checked,
                        targetDate: dateInput.value,
                        nextChampions: normalizarCampeones(config.nextChampions),
                        patchNotesVideoUrl: config.patchNotesVideoUrl,
                        currentPatchVideoUrl: config.currentPatchVideoUrl,
                        nextPatchPageUrl: pageUrl,
                        nextPatchPageTitle: pageTitle,
                        nextPatchPageDescription: pageDescription,
                        nextPatchNoNotes: noNotes,
                        patchNotesPageUrl: config.patchNotesPageUrl,
                        patchNotesPageTitle: config.patchNotesPageTitle,
                        patchNotesPageDescription: config.patchNotesPageDescription,
                        currentPatchNoNotes: !!config.currentPatchNoNotes
                    };

                    guardarConfiguracion(payload, saveNextPatchPageMessageEl || saveDateMessageEl);
                });
            }

            if (saveCurrentPatchVideoBtn && currentPatchVideoInput) {
                saveCurrentPatchVideoBtn.addEventListener('click', () => {
                    const videoUrl = String(currentPatchVideoInput.value || '').trim().slice(0, 300);

                    const payload = {
                        noOfficialDate: noDateInput.checked,
                        targetDate: dateInput.value,
                        nextChampions: normalizarCampeones(config.nextChampions),
                        patchNotesVideoUrl: config.patchNotesVideoUrl,
                        currentPatchVideoUrl: videoUrl,
                        nextPatchPageUrl: config.nextPatchPageUrl,
                        nextPatchPageTitle: config.nextPatchPageTitle,
                        nextPatchPageDescription: config.nextPatchPageDescription,
                        nextPatchNoNotes: !!config.nextPatchNoNotes,
                        patchNotesPageUrl: config.patchNotesPageUrl,
                        patchNotesPageTitle: config.patchNotesPageTitle,
                        patchNotesPageDescription: config.patchNotesPageDescription,
                        currentPatchNoNotes: !!config.currentPatchNoNotes
                    };

                    guardarConfiguracion(payload, saveCurrentPatchVideoMessageEl || saveDateMessageEl);
                });
            }

            if (savePatchNotesPageBtn && patchNotesPageInput) {
                savePatchNotesPageBtn.addEventListener('click', () => {
                    const pageUrl = String(patchNotesPageInput.value || '').trim().slice(0, 300);
                    const pageTitle = String((patchNotesPageTitleInput && patchNotesPageTitleInput.value) || '').trim().slice(0, 80) || 'Ver pagina oficial del parche';
                    const pageDescription = String((patchNotesPageDescriptionInput && patchNotesPageDescriptionInput.value) || '').trim().slice(0, 180) || 'Notas y detalles del siguiente parche.';
                    const noNotes = !!(currentPatchNoNotesInput && currentPatchNoNotesInput.checked);

                    const payload = {
                        noOfficialDate: noDateInput.checked,
                        targetDate: dateInput.value,
                        nextChampions: normalizarCampeones(config.nextChampions),
                        patchNotesVideoUrl: config.patchNotesVideoUrl,
                        currentPatchVideoUrl: config.currentPatchVideoUrl,
                        nextPatchPageUrl: config.nextPatchPageUrl,
                        nextPatchPageTitle: config.nextPatchPageTitle,
                        nextPatchPageDescription: config.nextPatchPageDescription,
                        nextPatchNoNotes: !!config.nextPatchNoNotes,
                        patchNotesPageUrl: pageUrl,
                        patchNotesPageTitle: pageTitle,
                        patchNotesPageDescription: pageDescription,
                        currentPatchNoNotes: noNotes
                    };

                    guardarConfiguracion(payload, savePatchNotesPageMessageEl || saveDateMessageEl);
                });
            }
        }
    }

    const audioEl = document.getElementById('countdownAudio');
    const playBtn = document.getElementById('countdownPlayBtn');
    const iconPlay = document.getElementById('iconPlay');
    const iconPause = document.getElementById('iconPause');

    const setPlayState = playing => {
        if (iconPlay) iconPlay.style.display = playing ? 'none' : '';
        if (iconPause) iconPause.style.display = playing ? '' : 'none';
    };

    if (audioEl && playBtn) {
        audioEl.volume = 0.2;

        playBtn.addEventListener('click', () => {
            if (audioEl.paused) {
                const playPromise = audioEl.play();
                if (playPromise !== undefined) {
                    playPromise.then(() => setPlayState(true)).catch(() => {});
                } else {
                    setPlayState(true);
                }
            } else {
                audioEl.pause();
                setPlayState(false);
            }
        });

        audioEl.addEventListener('ended', () => setPlayState(false));
    }

    renderNextChampions();
    renderPatchNotesVideo();
    renderCurrentPatchVideo();
    renderNextPatchPageLink();
    renderCurrentPatchPageLink();
    renderCountdown();
    setInterval(renderCountdown, 1000);
}

document.addEventListener('DOMContentLoaded', () => {
    const buscador = document.getElementById('buscadorCampeones');
    const filtroRevisionCampeones = document.getElementById('filtroRevisionCampeones');
    const menuToggle = document.querySelector('.menu-toggle');
    const header = document.querySelector('.header');
    const navLinks = document.querySelectorAll('.menu a');
    const menuOverlay = document.querySelector('[data-close-menu]');

    const closeMenu = () => {
        if (!header || !menuToggle) return;

        header.classList.remove('nav-open');
        document.body.classList.remove('menu-open');
        menuToggle.setAttribute('aria-expanded', 'false');
    };

    if (menuToggle && header) {
        menuToggle.addEventListener('click', () => {
            const isOpen = header.classList.toggle('nav-open');
            document.body.classList.toggle('menu-open', isOpen);
            menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        if (menuOverlay) {
            menuOverlay.addEventListener('click', closeMenu);
        }

        navLinks.forEach(link => {
            link.addEventListener('click', () => {
                closeMenu();
            });
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                closeMenu();
            }
        });
    }

    inicializarContadorActualizacion();

    if (!buscador) return;

    const filtroEstadoCounters = document.getElementById('filtroEstadoCounters');
    buscador.addEventListener('input', filtrarCampeonesBase);
    if (filtroEstadoCounters) {
        filtroEstadoCounters.addEventListener('change', filtrarCampeonesBase);
    }
    if (filtroRevisionCampeones) {
        filtroRevisionCampeones.addEventListener('change', filtrarCampeonesBase);
    }
    filtrarCampeonesBase();
});
