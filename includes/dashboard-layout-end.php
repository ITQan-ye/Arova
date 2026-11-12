<?php
/**
 * AROVA — Master Dashboard Layout Footer & Scripts
 */
defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
?>
        </div> <!-- End.body-container -->
    </main> <!-- End.main-content -->
</div> <!-- End.dashboard-shell -->

<!-- Confirmation Dialog Modal (Reusable across all admin actions) -->
<div class="modal-backdrop" id="aqConfirmModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title" id="aqModalTitle">تأكيد الإجراء</h3>
            <button type="button" class="sidebar-toggle-btn" onclick="closeAqModal()" aria-label="إغلاق">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="modal-body" id="aqModalBody">
            هل أنتِ متأكدة من رغبتكِ في تنفيذ هذا الإجراء؟ لا يمكن التراجع بعد التأكيد.
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeAqModal()">إلغاء</button>
            <button type="button" class="btn btn-danger" id="aqModalConfirmBtn">تأكيد المتابعة</button>
        </div>
    </div>
</div>

<!-- Essential JS for View Switching & Responsive Nav -->
<script src="<?= asset('js/base/view-switcher.js') ?>"></script>
<script src="<?= asset('js/base/modal-dialogs.js') ?>"></script>
<script>
// Sidebar Toggle for Mobile & Compact Screens
document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('aqSidebarToggle');
    const sidebar = document.getElementById('aqSidebar');
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function () {
            sidebar.classList.toggle('mobile-open');
        });
    }
});

function openAqConfirmModal(title, message, onConfirm) {
    const modal = document.getElementById('aqConfirmModal');
    const titleEl = document.getElementById('aqModalTitle');
    const bodyEl = document.getElementById('aqModalBody');
    const confirmBtn = document.getElementById('aqModalConfirmBtn');

    if (titleEl) titleEl.textContent = title;
    if (bodyEl) bodyEl.textContent = message;

    confirmBtn.onclick = function () {
        if (typeof onConfirm === 'function') onConfirm();
        closeAqModal();
    };

    if (modal) modal.classList.add('active');
}

function closeAqModal() {
    const modal = document.getElementById('aqConfirmModal');
    if (modal) modal.classList.remove('active');
}
</script>
<?php if (!empty($extraJs)): ?>
    <?php foreach ($extraJs as $js): ?>
        <script src="<?= $js ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
