        </div><!-- /.body-container -->
    </div><!-- /.main-content -->
</div><!-- /.dashboard-shell -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Sidebar Collapsible Accordion Groups (matches Tailor/Customer collapsed class)
    document.querySelectorAll('.nav-group-header').forEach(function(header) {
        header.addEventListener('click', function(e) {
            e.preventDefault();
            const group = this.closest('.nav-group');
            if (group) {
                group.classList.toggle('collapsed');
            }
        });
    });

    // 2. Mobile Sidebar Toggle & Backdrop
    const sidebar = document.getElementById('shopSidebar') || document.querySelector('.sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');

    if (toggleBtn && sidebar && backdrop) {
        toggleBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('show');
            backdrop.classList.toggle('show');
        });

        backdrop.addEventListener('click', function() {
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
        });
    }

    // 3. User Profile Dropdown Toggle
    document.querySelectorAll('.user-dropdown-toggle').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const parent = this.closest('.user-dropdown');
            const isOpen = parent.classList.contains('is-open');
            document.querySelectorAll('.user-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
            if (!isOpen) {
                parent.classList.add('is-open');
            }
        });
    });

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.user-dropdown')) {
            document.querySelectorAll('.user-dropdown.is-open').forEach(el => el.classList.remove('is-open'));
        }
    });

    // 4. Clickable Table Rows with data-href
    document.querySelectorAll('.table-excel tr[data-href], .row-clickable[data-href]').forEach(function(row) {
        row.addEventListener('click', function(e) {
            if (e.target.closest('a, button, input, select, textarea, label')) {
                return;
            }
            const href = this.getAttribute('data-href');
            if (href) {
                window.location.href = href;
            }
        });
    });

    // 5. Unified View Switcher Logic (Excel Table vs Responsive Cards)
    const btnTable = document.getElementById('btnViewTable');
    const btnCards = document.getElementById('btnViewCards');
    const viewTable = document.getElementById('viewTableContainer');
    const viewCards = document.getElementById('viewCardsContainer');

    if (btnTable && btnCards && viewTable && viewCards) {
        function setShopView(mode) {
            if (mode === 'cards') {
                viewTable.style.display = 'none';
                viewCards.style.display = 'grid';
                btnCards.classList.add('active');
                btnTable.classList.remove('active');
                localStorage.setItem('AROVA_shop_view_pref', 'cards');
            } else {
                viewTable.style.display = 'block';
                viewCards.style.display = 'none';
                btnTable.classList.add('active');
                btnCards.classList.remove('active');
                localStorage.setItem('AROVA_shop_view_pref', 'table');
            }
        }

        btnTable.addEventListener('click', function() { setShopView('table'); });
        btnCards.addEventListener('click', function() { setShopView('cards'); });

        const savedView = localStorage.getItem('AROVA_shop_view_pref');
        if (savedView === 'cards' || (window.innerWidth < 768 && !savedView)) {
            setShopView('cards');
        } else {
            setShopView('table');
        }
    }

    // 6. Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        document.querySelectorAll('.alert').forEach(function(el) {
            el.style.transition = 'opacity 0.4s ease';
            el.style.opacity = '0';
            setTimeout(function() { el.remove(); }, 400);
        });
    }, 5000);
});
</script>

<!-- AROVA Floating Searchable Select System -->
<script src="<?= htmlspecialchars(getBaseUrl('public/js/base/searchable-select.js')) ?>"></script>

<!-- AROVA Centered Modal Dialogs System -->
<script src="<?= htmlspecialchars(getBaseUrl('public/js/base/modal-dialogs.js')) ?>"></script>

<!-- AROVA Inline Form Validation & Field Highlighting -->
<script src="<?= htmlspecialchars(getBaseUrl('public/js/base/form-validation.js')) ?>"></script>

<!-- AROVA Smart AI Assistant Widget -->
<?php require_once ROOT_PATH . '/includes/ai-assistant-widget.php'; ?>

</body>
</html>

