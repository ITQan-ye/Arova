/**
 * AROVA — Data Display View Switcher (Table View & Card View)
 * Independent, accessible view state manager with localStorage persistence.
 */

(function () {
    'use strict';

    function initViewSwitchers() {
        const switchers = document.querySelectorAll('[data-view-switcher]');

        switchers.forEach(switcher => {
            const viewKey = switcher.getAttribute('data-view-key') || 'default_view';
            const tableTargetId = switcher.getAttribute('data-target-table');
            const cardTargetId = switcher.getAttribute('data-target-card');

            const tableEl = document.getElementById(tableTargetId);
            const cardEl = document.getElementById(cardTargetId);

            if (!tableEl || !cardEl) {
                return;
            }

            const tableBtn = switcher.querySelector('[data-view="table"]');
            const cardBtn = switcher.querySelector('[data-view="card"]');

            const storageKey = 'AROVA_view_preference_' + viewKey;
            const savedView = localStorage.getItem(storageKey) || switcher.getAttribute('data-default-view') || 'table';

            function applyView(mode) {
                if (mode === 'card') {
                    tableEl.style.display = 'none';
                    cardEl.style.display = 'grid';
                    if (cardBtn) cardBtn.classList.add('active');
                    if (tableBtn) tableBtn.classList.remove('active');
                } else {
                    cardEl.style.display = 'none';
                    tableEl.style.display = 'block';
                    if (tableBtn) tableBtn.classList.add('active');
                    if (cardBtn) cardBtn.classList.remove('active');
                }

                try {
                    localStorage.setItem(storageKey, mode);
                } catch (e) {
                    // Fallback if cookies/localStorage blocked
                }

                document.dispatchEvent(new CustomEvent('AROVA:viewChanged', {
                    detail: { viewKey, mode }
                }));
            }

            if (tableBtn) {
                tableBtn.addEventListener('click', () => applyView('table'));
            }

            if (cardBtn) {
                cardBtn.addEventListener('click', () => applyView('card'));
            }

            // Apply saved or default state on load
            applyView(savedView);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initViewSwitchers);
    } else {
        initViewSwitchers();
    }
})();

