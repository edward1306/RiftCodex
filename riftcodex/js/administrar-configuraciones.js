(function () {
    'use strict';

    var pickers = Array.prototype.slice.call(document.querySelectorAll('[data-build-item-picker]'));

    function normalizeText(value) {
        var text = String(value || '').toLowerCase();
        return typeof text.normalize === 'function'
            ? text.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            : text;
    }

    pickers.forEach(function (picker) {
        var searchInput = picker.querySelector('[data-build-item-option-search]');
        var selects = Array.prototype.slice.call(picker.querySelectorAll('[data-build-item-select]'));
        var result = picker.querySelector('[data-build-item-result]');

        if (!searchInput || selects.length === 0) {
            return;
        }

        var itemCatalog = Array.prototype.slice.call(selects[0].options, 1).map(function (option) {
            return {
                value: option.value,
                label: option.textContent,
                searchLabel: normalizeText(option.textContent)
            };
        });

        function createOption(item) {
            var option = document.createElement('option');
            option.value = item.value;
            option.textContent = item.label;
            return option;
        }

        function filterSelect() {
            var query = normalizeText(searchInput.value.trim());
            var matches = query === ''
                ? itemCatalog
                : itemCatalog.filter(function (item) {
                    return item.searchLabel.indexOf(query) !== -1;
                });
            selects.forEach(function (select, selectIndex) {
                var selectedValue = select.value;
                var fragment = document.createDocumentFragment();
                var emptyOption = document.createElement('option');
                emptyOption.value = '';
                emptyOption.textContent = matches.length === 0 && query !== ''
                    ? 'No hay coincidencias'
                    : (selectIndex === 0 ? 'Sin item' : 'Sin alternativa');
                fragment.appendChild(emptyOption);

                itemCatalog.forEach(function (item) {
                    if (query === '' || item.searchLabel.indexOf(query) !== -1 || item.value === selectedValue) {
                        fragment.appendChild(createOption(item));
                    }
                });

                select.replaceChildren(fragment);
                select.value = selectedValue;
            });

            if (result) {
                result.textContent = query === ''
                    ? itemCatalog.length + ' disponibles'
                    : matches.length + (matches.length === 1 ? ' coincidencia' : ' coincidencias');
            }
        }

        searchInput.addEventListener('input', filterSelect);
        searchInput.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && searchInput.value !== '') {
                searchInput.value = '';
                filterSelect();
            }
        });
    });
}());
