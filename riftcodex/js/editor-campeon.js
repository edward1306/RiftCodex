const initializeChampionEditor = () => {
    const editorForm = document.querySelector('.champion-editor-form');
    const nameInput = document.getElementById('nombre');
    const imageInput = document.getElementById('imagen');
    const imageSource = document.getElementById('imagen_origen');
    const imageFile = document.getElementById('imagen_archivo');
    const imageLibrary = document.getElementById('imagen_biblioteca');
    let uploadedImagePreview = '';
    const iconImageInput = document.getElementById('imagen_icono');
    const backgroundImageInput = document.getElementById('imagen_fondo');
    const roleHiddenInput = document.getElementById('rol');
    const previewName = document.getElementById('championPreviewName');
    const previewRoles = document.getElementById('championPreviewRoles');
    const previewImage = document.getElementById('championPreviewImage');
    const previewImg = document.getElementById('championPreviewImg');
    const iconPreview = document.getElementById('championIconPreview');
    const backgroundPreview = document.getElementById('championBackgroundPreview');
    const positionXInput = document.getElementById('imagen_pos_x');
    const positionYInput = document.getElementById('imagen_pos_y');
    const zoomInput = document.getElementById('imagen_zoom');
    const positionXValue = document.getElementById('imagenPosXValue');
    const positionYValue = document.getElementById('imagenPosYValue');
    const zoomValue = document.getElementById('imagenZoomValue');
    const resetImagePosition = document.getElementById('resetImagePosition');
    const roleInputs = document.querySelectorAll('input[name="roles[]"]');
    const traitInputs = document.querySelectorAll('[data-trait-input]');
    const abilityEffectTemplate = document.getElementById('abilityEffectTemplate');
    let dragState = null;
    let initialFormState = '';
    let isSubmitting = false;

    const roleLabels = {
        top: 'Top',
        jungla: 'Jungla',
        mid: 'Mid',
        adc: 'ADC',
        support: 'Support'
    };

    const selectedCardImage = () => {
        if (imageSource && imageSource.value === 'archivo') return uploadedImagePreview;
        if (imageSource && imageSource.value === 'biblioteca') return imageLibrary ? imageLibrary.value : '';
        return imageInput ? imageInput.value.trim() : '';
    };

    const updatePreview = () => {
        if (previewName && nameInput) {
            previewName.textContent = nameInput.value.trim() || 'Nuevo campeon';
        }

        if (previewImage && previewImg && imageInput) {
            const imageUrl = selectedCardImage();
            if (imageUrl) {
                previewImg.src = imageUrl;
            } else {
                previewImg.removeAttribute('src');
            }
            previewImage.classList.toggle('has-image', !!imageUrl);
        }

        const fallbackImage = selectedCardImage();
        const deriveSplashImage = imageUrl => {
            try {
                const parsedUrl = new URL(imageUrl);
                const match = parsedUrl.pathname.match(/\/img\/champion\/([^/]+)\.(?:png|jpg|jpeg|webp)$/i);
                if (parsedUrl.hostname === 'ddragon.leagueoflegends.com' && match) {
                    return `${parsedUrl.origin}/cdn/img/champion/splash/${match[1]}_0.jpg`;
                }
            } catch (error) {
                return imageUrl;
            }
            return imageUrl;
        };
        const updateExtraPreview = (preview, input, fallback) => {
            if (!preview) return;
            const imageUrl = input && input.value.trim() ? input.value.trim() : fallback;
            const container = preview.parentElement;

            if (imageUrl) {
                preview.src = imageUrl;
            } else {
                preview.removeAttribute('src');
            }
            if (container) container.classList.toggle('has-image', !!imageUrl);
        };

        updateExtraPreview(iconPreview, iconImageInput, fallbackImage);
        updateExtraPreview(backgroundPreview, backgroundImageInput, deriveSplashImage(fallbackImage));
    };

    const clamp = (value, min, max) => Math.max(min, Math.min(max, value));

    const updateImageFrame = () => {
        if (!previewImg || !positionXInput || !positionYInput || !zoomInput) return;

        const positionX = clamp(Number(positionXInput.value) || 50, 0, 100);
        const positionY = clamp(Number(positionYInput.value) || 50, 0, 100);
        const zoom = clamp(Number(zoomInput.value) || 1, 1, 2);

        previewImg.style.objectPosition = `${positionX}% ${positionY}%`;
        previewImg.style.transformOrigin = `${positionX}% ${positionY}%`;
        previewImg.style.transform = `scale(${zoom})`;

        if (positionXValue) positionXValue.textContent = `${Math.round(positionX)}%`;
        if (positionYValue) positionYValue.textContent = `${Math.round(positionY)}%`;
        if (zoomValue) zoomValue.textContent = `${zoom.toFixed(2)}x`;
    };

    const updateRoles = () => {
        const selected = Array.from(roleInputs)
            .filter(input => input.checked)
            .map(input => input.value);
        const labels = selected.map(value => roleLabels[value] || value);

        if (roleHiddenInput) {
            roleHiddenInput.value = selected.join(',');
        }
        if (previewRoles) {
            previewRoles.textContent = labels.length ? labels.join(', ') : 'Sin roles asignados';
        }
    };

    const updateSelectionCounts = () => {
        document.querySelectorAll('[data-selection-count]').forEach(counter => {
            const group = counter.getAttribute('data-selection-count');
            const checked = document.querySelectorAll(`.checkbox-label[data-group="${group}"] input[type="checkbox"]:checked`).length;
            counter.textContent = checked + (checked === 1 ? ' seleccionado' : ' seleccionados');
        });

        document.querySelectorAll('[data-selected-champions]').forEach(container => {
            const group = container.dataset.selectedChampions;
            const picker = container.closest('[data-picker-group]');
            if (!picker) return;

            const selected = Array.from(picker.querySelectorAll('.checkbox-label input[type="checkbox"]:checked'));
            container.replaceChildren();
            if (!selected.length) {
                const placeholder = document.createElement('span');
                placeholder.className = 'selected-placeholder';
                placeholder.textContent = 'Ningun campeon seleccionado';
                container.appendChild(placeholder);
                return;
            }

            selected.forEach(input => {
                const name = input.closest('.checkbox-label').textContent.trim();
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'selected-champion-tag';
                button.textContent = name;
                button.setAttribute('aria-label', `Quitar ${name} de ${group === 'debil' ? 'Debil contra' : 'Fuerte contra'}`);
                button.addEventListener('click', () => {
                    input.checked = false;
                    input.dispatchEvent(new Event('change', {bubbles: true}));
                    const search = picker.querySelector('.matchup-search');
                    if (search) search.focus({preventScroll: true});
                });
                container.appendChild(button);
            });
        });
    };

    const serializeFormState = () => {
        if (!editorForm) return '';
        const data = new FormData(editorForm);
        return Array.from(data.entries())
            .filter(([, value]) => !(value instanceof File) || value.name)
            .map(([key, value]) => `${key}=${value instanceof File ? `${value.name}:${value.size}` : value}`)
            .sort()
            .join('&');
    };

    const updateSaveState = () => {
        if (!editorForm) return;
        const state = document.querySelector('[data-save-state]');
        const isEdit = editorForm.dataset.editorMode === 'edit';
        const dirty = serializeFormState() !== initialFormState;
        editorForm.classList.toggle('has-unsaved-changes', dirty);
        if (!state) return;

        state.classList.toggle('is-dirty', dirty);
        state.textContent = dirty
            ? 'Cambios sin guardar'
            : (isEdit ? 'Sin cambios pendientes' : 'Completa los datos principales');
    };

    const focusInvalidSection = element => {
        const section = element && element.closest('[data-editor-section]');
        if (section) section.scrollIntoView({behavior: 'smooth', block: 'start'});
    };

    const bindSectionNavigation = () => {
        const sections = Array.from(document.querySelectorAll('[data-editor-section]'));
        const links = Array.from(document.querySelectorAll('[data-editor-nav]'));
        if (!sections.length || !links.length) return;

        links.forEach(link => {
            link.addEventListener('click', event => {
                const section = document.getElementById(link.dataset.editorNav);
                if (!section) return;
                event.preventDefault();
                section.scrollIntoView({behavior: 'smooth', block: 'start'});
            });
        });

        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(entries => {
                const visible = entries
                    .filter(entry => entry.isIntersecting)
                    .sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
                if (!visible) return;
                links.forEach(link => link.classList.toggle('is-active', link.dataset.editorNav === visible.target.id));
            }, {rootMargin: '-22% 0px -62% 0px', threshold: [0, 0.1, 0.4]});
            sections.forEach(section => observer.observe(section));
        }
        links[0].classList.add('is-active');
    };

    const clearSearchForGroup = group => {
        const searchByGroup = {
            counters: 'buscarCounters',
            fuertes: 'buscarFuertes',
            debil: 'buscarDebilesEditar',
            fuerte: 'buscarFuertesEditar',
            items: document.getElementById('buscarItemsEditar') ? 'buscarItemsEditar' : 'buscarItems'
        };
        const searchInput = document.getElementById(searchByGroup[group]);
        if (!searchInput || !searchInput.value.trim()) return;

        searchInput.value = '';
        if (typeof window.filtrarLista === 'function') {
            window.filtrarLista(group);
        }
        if (typeof window.filtrarListaEditar === 'function') {
            window.filtrarListaEditar(group);
        }
    };

    if (nameInput) {
        nameInput.addEventListener('input', updatePreview);
    }
    if (imageInput) {
        imageInput.addEventListener('input', updatePreview);
    }
    if (imageSource) {
        const updateImageSource = () => {
            updatePreview();
        };
        imageSource.addEventListener('change', updateImageSource);
        if (typeof riftcodexCardImageSource === 'function') riftcodexCardImageSource(imageSource);
        updateImageSource();
    }
    if (imageLibrary) imageLibrary.addEventListener('change', updatePreview);
    if (imageFile) {
        imageFile.addEventListener('change', () => {
            if (uploadedImagePreview) URL.revokeObjectURL(uploadedImagePreview);
            uploadedImagePreview = '';
            const file = imageFile.files[0];
            imageFile.setCustomValidity(file && file.size > 10 * 1024 * 1024 ? 'La imagen debe pesar como maximo 10 MB.' : '');
            if (file && file.size <= 10 * 1024 * 1024) uploadedImagePreview = URL.createObjectURL(file);
            updatePreview();
        });
        window.addEventListener('pagehide', () => {
            if (uploadedImagePreview) URL.revokeObjectURL(uploadedImagePreview);
        });
    }
    if (iconImageInput) {
        iconImageInput.addEventListener('input', updatePreview);
    }
    if (backgroundImageInput) {
        backgroundImageInput.addEventListener('input', updatePreview);
    }

    [positionXInput, positionYInput, zoomInput].forEach(input => {
        if (input) input.addEventListener('input', updateImageFrame);
    });

    if (resetImagePosition) {
        resetImagePosition.addEventListener('click', () => {
            if (positionXInput) positionXInput.value = '50';
            if (positionYInput) positionYInput.value = '50';
            if (zoomInput) zoomInput.value = '1';
            updateImageFrame();
        });
    }

    if (previewImage && previewImg) {
        previewImage.addEventListener('pointerdown', event => {
            if (!previewImage.classList.contains('has-image')) return;

            dragState = {
                pointerId: event.pointerId,
                startX: event.clientX,
                startY: event.clientY,
                positionX: Number(positionXInput ? positionXInput.value : 50),
                positionY: Number(positionYInput ? positionYInput.value : 50)
            };
            previewImage.setPointerCapture(event.pointerId);
            previewImage.classList.add('is-dragging');
        });

        previewImage.addEventListener('pointermove', event => {
            if (!dragState || dragState.pointerId !== event.pointerId) return;

            const bounds = previewImage.getBoundingClientRect();
            const nextX = clamp(dragState.positionX - ((event.clientX - dragState.startX) / bounds.width) * 100, 0, 100);
            const nextY = clamp(dragState.positionY - ((event.clientY - dragState.startY) / bounds.height) * 100, 0, 100);

            if (positionXInput) positionXInput.value = String(Math.round(nextX));
            if (positionYInput) positionYInput.value = String(Math.round(nextY));
            updateImageFrame();
        });

        const finishDragging = event => {
            if (!dragState || dragState.pointerId !== event.pointerId) return;
            dragState = null;
            previewImage.classList.remove('is-dragging');
        };

        previewImage.addEventListener('pointerup', finishDragging);
        previewImage.addEventListener('pointercancel', finishDragging);
    }

    roleInputs.forEach(input => {
        input.addEventListener('change', () => {
            updateRoles();
            updateSaveState();
        });
    });

    traitInputs.forEach(input => {
        const updateTraitValue = () => {
            const key = input.getAttribute('data-trait-input');
            const output = document.querySelector(`[data-trait-output="${key}"]`);
            if (output) output.textContent = input.value;
        };
        input.addEventListener('input', updateTraitValue);
        updateTraitValue();
    });

    const syncEffectListEmptyState = list => {
        if (!list) return;
        const emptyState = list.querySelector('.analysis-effect-empty');
        if (emptyState) emptyState.hidden = !!list.querySelector('[data-effect-row]');
    };

    const bindEffectRow = row => {
        if (!row) return;
        const conditionToggle = row.querySelector('[data-condition-toggle]');
        const conditionFields = row.querySelector('[data-condition-fields]');
        const removeButton = row.querySelector('[data-remove-effect]');

        const updateConditionFields = () => {
            const visible = !!conditionToggle && conditionToggle.checked;
            if (conditionFields) {
                conditionFields.classList.toggle('is-visible', visible);
                conditionFields.querySelectorAll('input, select').forEach(field => {
                    field.disabled = !visible;
                });
            }
        };

        if (conditionToggle) conditionToggle.addEventListener('change', updateConditionFields);
        if (removeButton) {
            removeButton.addEventListener('click', () => {
                const list = row.closest('[data-effect-list]');
                row.remove();
                syncEffectListEmptyState(list);
            });
        }
        updateConditionFields();
    };

    document.querySelectorAll('[data-effect-row]').forEach(bindEffectRow);
    document.querySelectorAll('[data-add-effect]').forEach(button => {
        button.addEventListener('click', () => {
            if (!abilityEffectTemplate) return;
            const slot = button.getAttribute('data-add-effect');
            const list = document.querySelector(`[data-effect-list="${slot}"]`);
            if (!list) return;

            const index = Number(button.getAttribute('data-next-index')) || 0;
            button.setAttribute('data-next-index', String(index + 1));
            const markup = abilityEffectTemplate.innerHTML
                .replace(/__SLOT__/g, slot)
                .replace(/__INDEX__/g, String(index));
            const container = document.createElement('div');
            container.innerHTML = markup.trim();
            const row = container.firstElementChild;
            if (!row) return;

            list.appendChild(row);
            bindEffectRow(row);
            syncEffectListEmptyState(list);
        });
    });

    document.querySelectorAll('.checkbox-label input[type="checkbox"]').forEach(input => {
        input.addEventListener('change', () => {
            const label = input.closest('.checkbox-label');
            if (label && input.checked) {
                clearSearchForGroup(label.dataset.group);
            }
            updateSelectionCounts();
            updateSaveState();
        });
    });

    if (editorForm) {
        initialFormState = serializeFormState();
        editorForm.addEventListener('input', updateSaveState);
        editorForm.addEventListener('change', updateSaveState);
        editorForm.addEventListener('submit', event => {
            const selectedRoles = Array.from(roleInputs).some(input => input.checked);
            if (!selectedRoles) {
                event.preventDefault();
                const rolesGrid = document.querySelector('.role-chip-grid');
                if (rolesGrid) {
                    rolesGrid.classList.add('has-error');
                    rolesGrid.setAttribute('aria-invalid', 'true');
                    focusInvalidSection(rolesGrid);
                }
                if (previewRoles) previewRoles.textContent = 'Selecciona al menos un rol';
                return;
            }

            isSubmitting = true;
            editorForm.classList.add('is-submitting');
            editorForm.querySelectorAll('button[type="submit"]').forEach(button => {
                button.disabled = true;
                button.textContent = editorForm.dataset.editorMode === 'edit' ? 'Guardando...' : 'Creando...';
            });
        });

        window.addEventListener('beforeunload', event => {
            if (!isSubmitting && serializeFormState() !== initialFormState) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    }

    roleInputs.forEach(input => input.addEventListener('change', () => {
        const rolesGrid = document.querySelector('.role-chip-grid');
        if (rolesGrid && Array.from(roleInputs).some(role => role.checked)) {
            rolesGrid.classList.remove('has-error');
            rolesGrid.removeAttribute('aria-invalid');
        }
    }));

    updatePreview();
    updateImageFrame();
    updateRoles();
    updateSelectionCounts();
    bindSectionNavigation();
    initialFormState = serializeFormState();
    updateSaveState();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeChampionEditor, {once: true});
} else {
    initializeChampionEditor();
}
