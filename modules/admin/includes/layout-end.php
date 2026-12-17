<?php
/**
 * AROVA — Master Admin Unified Layout End
 * Scripts for collapsible groups, searchable selects, and responsive sidebar
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
?>
        </div><!-- /.body-container -->
    </main><!-- /.main-content -->
</div><!-- /.dashboard-shell -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // 1. Sidebar Accordion Groups (with localStorage persistence)
    const navGroups = document.querySelectorAll('.sidebar-nav-group');
    navGroups.forEach(group => {
        const header = group.querySelector('.nav-group-header');
        const groupId = group.getAttribute('data-group');
        
        // Restore state if saved
        if (groupId) {
            const isCollapsed = localStorage.getItem('admin_nav_collapsed_' + groupId);
            if (isCollapsed === 'true' && !group.querySelector('.nav-item.active')) {
                group.classList.add('collapsed');
            }
        }

        if (header) {
            header.addEventListener('click', function() {
                group.classList.toggle('collapsed');
                if (groupId) {
                    localStorage.setItem('admin_nav_collapsed_' + groupId, group.classList.contains('collapsed'));
                }
            });
        }
    });

    // 2. Mobile Sidebar Toggle
    const toggleBtn = document.getElementById('adminSidebarToggle');
    const sidebar = document.getElementById('adminSidebar');
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('open');
        });

        document.addEventListener('click', function(e) {
            if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && e.target !== toggleBtn) {
                sidebar.classList.remove('open');
            }
        });
    }

    // User Profile Dropdown Toggle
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

    // 3. Clickable Rows in Tables
    const clickableRows = document.querySelectorAll('tr[data-href]');
    clickableRows.forEach(row => {
        row.style.cursor = 'pointer';
        row.addEventListener('click', function(e) {
            if (e.target.closest('a') || e.target.closest('button') || e.target.closest('input') || e.target.closest('form')) {
                return;
            }
            window.location.href = this.getAttribute('data-href');
        });
    });

    // 4. Copy Credential Button Handler
    const copyBtns = document.querySelectorAll('.btn-copy-cred');
    copyBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const targetText = this.getAttribute('data-copy');
            if (navigator.clipboard) {
                navigator.clipboard.writeText(targetText).then(() => {
                    const originalHtml = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-check" style="color:#059669;"></i> تم النسخ!';
                    setTimeout(() => {
                        this.innerHTML = originalHtml;
                    }, 2000);
                });
            }
        });
    });

    // 5. Dismiss alerts after 5 seconds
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

</body>
</html>

