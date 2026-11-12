        </div><!-- /.body-container -->
    </div><!-- /.main-content -->
</div><!-- /.dashboard-shell -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Sidebar Collapsible Accordion Groups
    document.querySelectorAll('.nav-group-header').forEach(function(header) {
        header.addEventListener('click', function(e) {
            e.preventDefault();
            const group = this.closest('.nav-group');
            if (group) {
                group.classList.toggle('open');
            }
        });
    });

    // 2. Mobile Sidebar Toggle & Backdrop
    const sidebar = document.getElementById('shopSidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    const closeBtn = document.getElementById('sidebarCloseBtn');
    const backdrop = document.getElementById('sidebarBackdrop');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('show');
        if (backdrop) backdrop.classList.add('show');
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('show');
        if (backdrop) backdrop.classList.remove('show');
    }

    if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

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
});
</script>

<!-- AROVA Floating Searchable Select System -->
<script src="<?= htmlspecialchars(getBaseUrl('public/js/base/searchable-select.js')) ?>"></script>

<!-- AROVA Centered Modal Dialogs System -->
<script src="<?= htmlspecialchars(getBaseUrl('public/js/base/modal-dialogs.js')) ?>"></script>

<!-- AROVA Smart AI Assistant Widget -->
<?php require_once ROOT_PATH . '/includes/ai-assistant-widget.php'; ?>

</body>
</html>

