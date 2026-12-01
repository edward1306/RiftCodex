(function () {
    var container = document.querySelector('.perfil-container');
    if (!container || !window.fetch || !window.DOMParser || !window.history.pushState) return;
    var pages = new Map();
    var pending = null;
    pages.set(window.location.href, container.outerHTML);

    async function showRole(url, addHistory) {
        if (pending) pending.abort();
        var controller = new AbortController();
        pending = controller;
        var nav = document.querySelector('.perfil-role-nav');
        if (nav) nav.setAttribute('aria-busy', 'true');
        var scrollY = window.scrollY;
        try {
            var html = pages.get(url);
            if (!html) {
                var response = await fetch(url, { credentials: 'same-origin', cache: 'no-store', signal: controller.signal });
                if (!response.ok) throw new Error('No se pudo cargar el rol.');
                var page = new DOMParser().parseFromString(await response.text(), 'text/html');
                var next = page.querySelector('.perfil-container');
                if (!next) throw new Error('La sesión cambió.');
                html = next.outerHTML;
                pages.set(url, html);
            }
            if (controller.signal.aborted) return;
            var parsed = new DOMParser().parseFromString(html, 'text/html');
            var replacement = parsed.querySelector('.perfil-container');
            var current = document.querySelector('.perfil-container');
            if (!replacement || !current) throw new Error('No se pudo actualizar el perfil.');
            current.replaceWith(document.importNode(replacement, true));
            if (addHistory) window.history.pushState({ perfilRol: true }, '', url);
            window.scrollTo(0, scrollY);
            if (addHistory) {
                var selected = document.querySelector('.perfil-role-nav a[aria-current="page"]');
                if (selected) selected.focus({ preventScroll: true });
            }
        } catch (error) {
            if (error.name !== 'AbortError') window.location.assign(url);
        } finally {
            if (pending === controller) {
                pending = null;
                var currentNav = document.querySelector('.perfil-role-nav');
                if (currentNav) currentNav.removeAttribute('aria-busy');
            }
        }
    }

    document.addEventListener('click', function (event) {
        var link = event.target.closest('.perfil-role-nav a');
        if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        var url = new URL(link.href);
        if (url.origin !== window.location.origin || url.pathname !== window.location.pathname) return;
        event.preventDefault();
        if (url.href !== window.location.href) showRole(url.href, true);
    });
    window.addEventListener('popstate', function () { showRole(window.location.href, false); });
})();
