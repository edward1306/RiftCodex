(function () {
    'use strict';

    var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-ability-kit-target]'));
    var panels = Array.prototype.slice.call(document.querySelectorAll('[data-ability-kit-panel]'));
    var count = document.querySelector('[data-ability-kit-count]');

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            var target = tab.getAttribute('data-ability-kit-target');
            tabs.forEach(function (candidate) {
                var active = candidate === tab;
                candidate.classList.toggle('is-active', active);
                candidate.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            panels.forEach(function (panel) {
                var active = panel.getAttribute('data-ability-kit-panel') === target;
                panel.hidden = !active;
                panel.classList.toggle('is-active', active);
            });
            if (count) {
                count.textContent = tab.getAttribute('data-ability-count') || '0';
            }
        });
    });
}());
