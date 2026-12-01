(() => {
    const page = document.querySelector('.item-admin-page');
    if (!page) return;

    const grid = page.querySelector('.item-admin-grid');
    const createForm = page.querySelector('[data-item-action="create"]');
    const search = document.getElementById('itemSearch');
    const categoryFilter = document.getElementById('itemCategoryFilter');
    const searchCount = document.getElementById('itemSearchCount');
    const clearSearch = document.getElementById('itemSearchClear');
    const noResults = document.getElementById('itemNoResults');
    const cardTemplate = document.getElementById('itemCardTemplate');
    const notice = document.getElementById('itemAdminNotice');
    let noticeTimer;

    const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    const cards = () => Array.from(grid.querySelectorAll('[data-item-id]'));

    const keepPosition = change => {
        const position = {x: window.scrollX, y: window.scrollY, listX: grid.scrollLeft, listY: grid.scrollTop};
        change();
        grid.scrollLeft = position.listX;
        grid.scrollTop = position.listY;
        window.scrollTo({left: position.x, top: position.y, behavior: 'instant'});
    };

    const filterItems = () => {
        const query = normalize(search.value);
        const allCards = cards();
        let visible = 0;
        allCards.forEach(card => {
            // El item recien editado permanece a la vista aunque cambie su nombre.
            const categories = (card.dataset.itemCategories || '').split(',').filter(Boolean);
            const matches = normalize(card.dataset.itemName).includes(query)
                && (categoryFilter.value === 'all' || (categoryFilter.value === '' ? !categories.length : categories.includes(categoryFilter.value)));
            card.hidden = !matches && !card.hasAttribute('data-item-pinned');
            if (!card.hidden) visible++;
        });
        searchCount.textContent = query || categoryFilter.value !== 'all'
            ? `${visible} de ${allCards.length} items`
            : `${allCards.length} ${allCards.length === 1 ? 'item' : 'items'}`;
        page.querySelector('[data-item-total]').textContent = allCards.length;
        clearSearch.hidden = !search.value;
        noResults.style.display = visible === 0 && allCards.length > 0 ? 'block' : 'none';
        let empty = grid.querySelector('[data-items-empty]');
        if (!allCards.length && !empty) {
            empty = document.createElement('p');
            empty.className = 'no-data';
            empty.dataset.itemsEmpty = '';
            empty.textContent = 'No hay items registrados todavia.';
            grid.appendChild(empty);
        } else if (allCards.length && empty) {
            empty.remove();
        }
    };

    const updatePreview = form => {
        const image = form.querySelector('[name="imagen"]').value.trim();
        const preview = form.querySelector('.item-create-preview, .item-edit-preview');
        const img = preview.querySelector('img');
        preview.classList.remove('image-error');
        preview.classList.toggle('has-image', !!image);
        if (image) img.src = image;
        else img.removeAttribute('src');
    };

    const feedback = (form, message, error = false) => {
        const output = form.querySelector('[data-item-feedback]');
        if (!output) return;
        output.textContent = message;
        output.classList.toggle('is-error', error);
        output.classList.toggle('is-success', !!message && !error);
    };

    const showNotice = (message, error = false) => {
        clearTimeout(noticeTimer);
        notice.textContent = message;
        notice.classList.toggle('is-error', error);
        notice.hidden = false;
        noticeTimer = setTimeout(() => { notice.hidden = true; }, error ? 10000 : 5000);
    };

    const updateCard = (card, item) => {
        card.dataset.itemId = item.id;
        card.dataset.itemName = item.nombre;
        const categories = item.categorias || [];
        card.dataset.itemCategories = categories.join(',');
        card.querySelector('h3').textContent = item.nombre;
        const image = card.querySelector('.item-admin-card-summary img');
        image.src = item.imagen;
        image.alt = item.nombre;
        card.querySelectorAll('[name="id"]').forEach(input => { input.value = item.id; });
        const editForm = card.querySelector('[data-item-action="edit"]');
        ['nombre', 'imagen'].forEach(name => {
            const input = editForm.querySelector(`[name="${name}"]`);
            input.value = item[name];
            input.defaultValue = item[name];
        });
        const selectedLabels = [];
        editForm.querySelectorAll('input[type="checkbox"][name="categorias[]"]').forEach(input => {
            input.checked = categories.includes(input.value);
            input.defaultChecked = input.checked;
            if (input.checked) selectedLabels.push(input.parentElement.querySelector('span').textContent);
        });
        card.querySelector('[data-item-category-label]').textContent = selectedLabels.length ? selectedLabels.join(' · ') : 'Sin clasificar';
        updatePreview(editForm);
    };

    search.addEventListener('input', () => {
        cards().forEach(card => card.removeAttribute('data-item-pinned'));
        filterItems();
    });
    clearSearch.addEventListener('click', () => {
        search.value = '';
        search.dispatchEvent(new Event('input'));
        search.focus({preventScroll: true});
    });

    categoryFilter.addEventListener('change', () => {
        cards().forEach(card => card.removeAttribute('data-item-pinned'));
        filterItems();
    });

    page.addEventListener('input', event => {
        const form = event.target.closest('form[data-item-action]');
        if (!form) return;
        if (event.target.name === 'imagen') updatePreview(form);
        feedback(form, 'Cambios sin guardar');
    });

    page.addEventListener('error', event => {
        if (!event.target.matches('.item-create-preview img, .item-edit-preview img')) return;
        event.target.parentElement.classList.add('image-error');
    }, true);

    page.addEventListener('click', event => {
        const button = event.target.closest('[data-cancel-item]');
        if (!button) return;
        const form = button.closest('form');
        keepPosition(() => {
            form.reset();
            updatePreview(form);
            feedback(form, '');
            const disclosure = form.closest('details');
            disclosure.open = false;
            disclosure.querySelector('summary').focus({preventScroll: true});
        });
    });

    if ('fetch' in window && cardTemplate) {
        page.addEventListener('submit', async event => {
            const form = event.target.closest('form[data-item-action]');
            if (!form || event.defaultPrevented) return;
            event.preventDefault();
            if (form.getAttribute('aria-busy') === 'true') return;

            const body = new FormData(form);
            const card = form.closest('[data-item-id]');
            const action = form.dataset.itemAction;
            const controls = Array.from((card || form).querySelectorAll('input, select, button'));
            const previousDisabled = controls.map(control => control.disabled);
            const submit = form.querySelector('[type="submit"]');
            const originalText = submit.textContent;
            controls.forEach(control => { control.disabled = true; });
            form.setAttribute('aria-busy', 'true');
            submit.textContent = action === 'delete' ? 'Eliminando...' : 'Guardando...';
            feedback(form, 'Guardando...');

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body,
                    credentials: 'same-origin',
                    headers: {'Accept': 'application/json'}
                });
                if (!response.headers.get('content-type')?.includes('application/json')) {
                    throw new Error('No se pudo confirmar el cambio. Revisa tu sesion y recarga la lista antes de reintentar.');
                }
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'No se pudo guardar el cambio.');
                }

                keepPosition(() => {
                    if (action === 'delete') {
                        card.remove();
                    } else if (action === 'edit') {
                        updateCard(card, result.item);
                        card.dataset.itemPinned = '';
                    } else {
                        let savedCard = cards().find(candidate => candidate.dataset.itemId === String(result.item.id));
                        if (!savedCard) {
                            savedCard = cardTemplate.content.firstElementChild.cloneNode(true);
                            grid.appendChild(savedCard);
                        }
                        updateCard(savedCard, result.item);
                        savedCard.dataset.itemPinned = '';
                        createForm.reset();
                        updatePreview(createForm);
                    }
                    filterItems();
                    feedback(form, result.message);
                });
                showNotice(result.message);
            } catch (error) {
                const message = error instanceof TypeError
                    ? 'No se pudo confirmar el cambio. Revisa tu conexion y recarga la lista antes de reintentar; tus datos siguen aqui.'
                    : error.message;
                keepPosition(() => feedback(form, message, true));
                showNotice(message, true);
            } finally {
                controls.forEach((control, index) => { control.disabled = previousDisabled[index]; });
                form.removeAttribute('aria-busy');
                submit.textContent = originalText;
            }
        });
    }

    updatePreview(createForm);
    filterItems();
})();
