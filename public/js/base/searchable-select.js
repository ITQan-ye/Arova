/**
 * AROVA — Universal Floating Searchable Select System
 * Framework-agnostic, pure Vanilla JS
 * Floating fixed-position dropdown to prevent any clipping from overflow containers
 */

(function () {
    'use strict';

    let activeDropdown = null;
    let activeTrigger = null;
    let repositionTimer = null;

    function closeAllSearchableSelects() {
        if (activeDropdown) {
            activeDropdown.classList.remove('is-open');
            activeDropdown.style.display = 'none';
            if (activeDropdown.parentNode === document.body) {
                // Keep it in body or hide
            }
            activeDropdown = null;
        }
        if (activeTrigger) {
            activeTrigger.classList.remove('is-active');
            activeTrigger = null;
        }
    }

    function positionFloatingDropdown(trigger, dropdown) {
        const rect = trigger.getBoundingClientRect();
        const dropWidth = Math.max(rect.width, 210);
        const dropHeight = Math.min(dropdown.scrollHeight || 260, 260);
        const spaceBelow = window.innerHeight - rect.bottom;
        const spaceAbove = rect.top;

        dropdown.style.position = 'fixed';
        dropdown.style.width = dropWidth + 'px';
        dropdown.style.zIndex = '999999';

        // Check if RTL positioning
        dropdown.style.left = rect.left + 'px';
        dropdown.style.right = 'auto';

        // Flip up if not enough space below and more space above
        if (spaceBelow < dropHeight && spaceAbove > spaceBelow) {
            dropdown.style.top = Math.max(10, rect.top - dropHeight - 4) + 'px';
            dropdown.classList.add('opens-above');
        } else {
            dropdown.style.top = (rect.bottom + 4) + 'px';
            dropdown.classList.remove('opens-above');
        }
    }

    function initSearchableSelect(select) {
        if (select.dataset.searchableInit === 'true') return;
        select.dataset.searchableInit = 'true';

        // 1. Hide native select with !important class
        select.classList.add('searchable-hidden-native');
        select.style.setProperty('display', 'none', 'important');
        select.setAttribute('tabindex', '-1');
        select.setAttribute('aria-hidden', 'true');

        // 2. Create the Trigger component
        const wrapper = document.createElement('div');
        wrapper.className = 'searchable-select-wrapper';
        if (select.style.width) {
            wrapper.style.width = select.style.width;
        }
        if (select.style.minWidth) {
            wrapper.style.minWidth = select.style.minWidth;
        }

        const trigger = document.createElement('div');
        trigger.className = 'searchable-select-trigger';
        trigger.setAttribute('tabindex', '0');
        trigger.setAttribute('role', 'combobox');
        trigger.setAttribute('aria-expanded', 'false');

        const triggerText = document.createElement('span');
        triggerText.className = 'searchable-trigger-text';

        function updateTriggerText() {
            const opt = select.options[select.selectedIndex];
            triggerText.textContent = opt ? opt.textContent.trim() : 'اختيار...';
        }
        updateTriggerText();

        const triggerIcon = document.createElement('i');
        triggerIcon.className = 'fas fa-chevron-down searchable-trigger-icon';

        trigger.appendChild(triggerText);
        trigger.appendChild(triggerIcon);
        wrapper.appendChild(trigger);

        // Insert wrapper right before select
        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);

        // 3. Create the Floating Dropdown component (Appended to body)
        const dropdown = document.createElement('div');
        dropdown.className = 'searchable-floating-dropdown';
        dropdown.style.display = 'none';

        const searchBox = document.createElement('div');
        searchBox.className = 'searchable-dropdown-search';

        const searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.className = 'searchable-dropdown-input';
        searchInput.placeholder = 'بحث سريع...';
        searchInput.autocomplete = 'off';

        const searchIcon = document.createElement('i');
        searchIcon.className = 'fas fa-search searchable-search-icon';

        searchBox.appendChild(searchIcon);
        searchBox.appendChild(searchInput);
        dropdown.appendChild(searchBox);

        const optionsList = document.createElement('ul');
        optionsList.className = 'searchable-dropdown-options';
        dropdown.appendChild(optionsList);

        const emptyMsg = document.createElement('div');
        emptyMsg.className = 'searchable-dropdown-empty';
        emptyMsg.textContent = 'لا توجد نتائج مطابقة';
        emptyMsg.style.display = 'none';
        dropdown.appendChild(emptyMsg);

        document.body.appendChild(dropdown);

        function populateOptions(filterQuery = '') {
            optionsList.innerHTML = '';
            const query = filterQuery.trim().toLowerCase();
            let visibleCount = 0;

            Array.from(select.options).forEach((opt, idx) => {
                const text = opt.textContent.trim();
                if (query === '' || text.toLowerCase().includes(query)) {
                    visibleCount++;
                    const li = document.createElement('li');
                    li.className = 'searchable-dropdown-option' + (opt.selected ? ' is-selected' : '');
                    li.textContent = text;
                    li.dataset.value = opt.value;
                    li.dataset.index = idx;

                    li.addEventListener('click', function (e) {
                        e.stopPropagation();
                        select.selectedIndex = idx;
                        select.value = opt.value;
                        updateTriggerText();
                        closeAllSearchableSelects();

                        // Fire native change event and onchange handler
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                        if (typeof select.onchange === 'function') {
                            select.onchange();
                        }
                    });

                    optionsList.appendChild(li);
                }
            });

            emptyMsg.style.display = (visibleCount === 0) ? 'block' : 'none';
        }

        function openDropdown() {
            if (select.disabled) return;
            if (activeDropdown === dropdown) {
                closeAllSearchableSelects();
                return;
            }
            closeAllSearchableSelects();

            dropdown.style.display = 'flex';
            dropdown.classList.add('is-open');
            trigger.classList.add('is-active');
            trigger.setAttribute('aria-expanded', 'true');

            activeDropdown = dropdown;
            activeTrigger = trigger;

            positionFloatingDropdown(trigger, dropdown);
            searchInput.value = '';
            populateOptions('');

            setTimeout(() => {
                searchInput.focus();
            }, 30);
        }

        // Trigger Click
        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            openDropdown();
        });

        // Keyboard navigation on trigger
        trigger.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ' || e.key === 'ArrowDown') {
                e.preventDefault();
                openDropdown();
            }
        });

        // Search Input
        searchInput.addEventListener('input', function () {
            populateOptions(this.value);
            positionFloatingDropdown(trigger, dropdown);
        });

        searchInput.addEventListener('click', function (e) {
            e.stopPropagation();
        });

        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeAllSearchableSelects();
                trigger.focus();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                const firstOpt = optionsList.querySelector('.searchable-dropdown-option');
                if (firstOpt) {
                    firstOpt.click();
                }
            }
        });

        // Keep trigger text in sync if select value changed programmatically
        select.addEventListener('change', function () {
            updateTriggerText();
        });
    }

    // Auto-initialize on DOM ready and dynamic elements
    function initAll() {
        document.querySelectorAll('select:not([data-no-search]):not(.no-search)').forEach(initSearchableSelect);
    }

    document.addEventListener('DOMContentLoaded', initAll);

    // Global listener to close dropdown when clicking outside
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.searchable-floating-dropdown') && !e.target.closest('.searchable-select-trigger')) {
            closeAllSearchableSelects();
        }
    });

    // Reposition floating dropdown on window scroll/resize
    window.addEventListener('scroll', function () {
        if (activeDropdown && activeTrigger) {
            positionFloatingDropdown(activeTrigger, activeDropdown);
        }
    }, true);

    window.addEventListener('resize', function () {
        if (activeDropdown && activeTrigger) {
            positionFloatingDropdown(activeTrigger, activeDropdown);
        }
    });

    // Expose API for dynamic AJAX re-inits
    window.initSearchableSelects = initAll;
    window.initSearchableSelect = initSearchableSelect;
})();

