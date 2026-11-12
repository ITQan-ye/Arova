/**
 * AROVA — Master Centered Modal Dialogs System (Vanilla JS)
 * Handles: Discard Changes, Confirmations, Logout, Delete, and General Actions
 * Seamlessly replaces native browser confirm() dialogs with professional centered popups.
 */

(function () {
    'use strict';

    let currentConfirmCallback = null;
    let currentCancelCallback = null;
    let modalEl = null;

    // 1. Build and Inject Singleton Modal into DOM
    function ensureModalDOMElements() {
        if (document.getElementById('AROVAModalBackdrop')) {
            modalEl = document.getElementById('AROVAModalBackdrop');
            return;
        }

        const backdrop = document.createElement('div');
        backdrop.id = 'AROVAModalBackdrop';
        backdrop.className = 'AROVA-modal-backdrop';
        backdrop.setAttribute('role', 'dialog');
        backdrop.setAttribute('aria-modal', 'true');

        backdrop.innerHTML = `
            <div class="AROVA-modal-card" id="AROVAModalCard">
                <button type="button" class="AROVA-modal-close-btn" id="AROVAModalCloseBtn" aria-label="إغلاق">
                    <i class="fas fa-xmark"></i>
                </button>
                <div class="AROVA-modal-icon-wrap" id="AROVAModalIconWrap">
                    <i id="AROVAModalIcon" class="fas fa-circle-question"></i>
                </div>
                <h3 class="AROVA-modal-title" id="AROVAModalTitle">تأكيد الإجراء</h3>
                <p class="AROVA-modal-message" id="AROVAModalMessage">هل أنت متأكد من تنفيذ هذا الإجراء؟</p>
                <div class="AROVA-modal-actions" id="AROVAModalActions">
                    <button type="button" class="AROVA-modal-btn AROVA-modal-btn-cancel" id="AROVAModalCancelBtn">إلغاء</button>
                    <button type="button" class="AROVA-modal-btn AROVA-modal-btn-confirm" id="AROVAModalConfirmBtn">تأكيد</button>
                </div>
            </div>
        `;

        document.body.appendChild(backdrop);
        modalEl = backdrop;

        // Event Listeners for Closing & Actions
        const closeBtn = document.getElementById('AROVAModalCloseBtn');
        const cancelBtn = document.getElementById('AROVAModalCancelBtn');
        const confirmBtn = document.getElementById('AROVAModalConfirmBtn');

        function handleCancel() {
            if (typeof currentCancelCallback === 'function') {
                try { currentCancelCallback(); } catch (err) { console.error(err); }
            }
            AROVAModal.close();
        }

        function handleConfirm() {
            const cb = currentConfirmCallback;
            AROVAModal.close();
            if (typeof cb === 'function') {
                try { cb(); } catch (err) { console.error(err); }
            }
        }

        closeBtn.addEventListener('click', handleCancel);
        cancelBtn.addEventListener('click', handleCancel);
        confirmBtn.addEventListener('click', handleConfirm);

        // Click outside (backdrop click) to dismiss
        backdrop.addEventListener('click', function (e) {
            if (e.target === backdrop) {
                handleCancel();
            }
        });

        // ESC key to dismiss
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && backdrop.classList.contains('is-visible')) {
                handleCancel();
            }
        });
    }

    // 2. Global Modal Controller
    window.AROVAModal = {
        /**
         * Open a customized centered modal
         */
        show: function (options) {
            ensureModalDOMElements();
            if (!modalEl) return;

            const opts = Object.assign({
                title: 'تأكيد الإجراء',
                message: 'هل أنت متأكد من الاستمرار؟',
                type: 'info', // 'danger', 'warning', 'logout', 'info'
                icon: 'fas fa-circle-question',
                confirmText: 'تأكيد',
                cancelText: 'إلغاء',
                onConfirm: null,
                onCancel: null
            }, options);

            currentConfirmCallback = opts.onConfirm;
            currentCancelCallback = opts.onCancel;

            const card = document.getElementById('AROVAModalCard');
            const iconEl = document.getElementById('AROVAModalIcon');
            const titleEl = document.getElementById('AROVAModalTitle');
            const msgEl = document.getElementById('AROVAModalMessage');
            const confirmBtn = document.getElementById('AROVAModalConfirmBtn');
            const cancelBtn = document.getElementById('AROVAModalCancelBtn');

            // Apply card styling by type
            card.className = 'AROVA-modal-card type-' + opts.type;

            // Set content
            iconEl.className = opts.icon;
            titleEl.textContent = opts.title;
            msgEl.textContent = opts.message;
            confirmBtn.textContent = opts.confirmText;
            cancelBtn.textContent = opts.cancelText;

            // Display centered modal
            modalEl.classList.add('is-visible');
            confirmBtn.focus();
        },

        /**
         * Close the modal
         */
        close: function () {
            if (modalEl) {
                modalEl.classList.remove('is-visible');
            }
            currentConfirmCallback = null;
            currentCancelCallback = null;
        },

        /**
         * Discard changes modal (تأكيد التراجع عن التعديل)
         */
        discard: function (options) {
            const opts = options || {};
            this.show({
                title: opts.title || 'تأكيد التراجع عن التعديل',
                message: opts.message || 'هل أنت متأكد من رغبتك في التراجع؟ سيتم إلغاء كافة التعديلات والتغييرات التي قمت بها والعودة دون حفظ.',
                type: 'warning',
                icon: 'fas fa-arrow-rotate-left',
                confirmText: opts.confirmText || 'تأكيد التراجع',
                cancelText: opts.cancelText || 'متابعة التعديل',
                onConfirm: opts.onConfirm,
                onCancel: opts.onCancel
            });
        },

        /**
         * Logout confirmation modal (تأكيد تسجيل الخروج)
         */
        logout: function (logoutUrl) {
            const targetUrl = logoutUrl || '/Arova/auth/logout.php';
            this.show({
                title: 'تأكيد تسجيل الخروج',
                message: 'هل أنت متأكد من رغبتك في تسجيل الخروج من منصة AROVA؟ ستحتاج إلى إدخال بيانات حسابك مجدداً للوصول إلى لوحة التحكم.',
                type: 'logout',
                icon: 'fas fa-right-from-bracket',
                confirmText: 'تسجيل الخروج',
                cancelText: 'البقاء في النظام',
                onConfirm: function () {
                    window.location.href = targetUrl;
                }
            });
        },

        /**
         * Delete confirmation modal (تأكيد الحذف النهائي)
         */
        delete: function (options) {
            const opts = options || {};
            this.show({
                title: opts.title || 'تأكيد الحذف النهائي',
                message: opts.message || 'هل أنت متأكد تماماً من حذف هذا السجل نهائياً؟ هذا الإجراء قطعي ولا يمكن التراجع عنه.',
                type: 'danger',
                icon: 'fas fa-trash-can',
                confirmText: opts.confirmText || 'نعم، حذف نهائي',
                cancelText: opts.cancelText || 'إلغاء',
                onConfirm: opts.onConfirm,
                onCancel: opts.onCancel
            });
        },

        /**
         * General confirmation shortcut
         */
        confirm: function (options) {
            this.show(options);
        }
    };

    // 3. Automated DOM Interceptors for Existing Forms and Actions
    document.addEventListener('DOMContentLoaded', function () {
        ensureModalDOMElements();

        // A. Intercept All Logout Links Across System
        document.querySelectorAll('a[href*="logout"], [data-logout="true"]').forEach(function (link) {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                const targetUrl = this.getAttribute('href');
                AROVAModal.logout(targetUrl);
            });
        });

        // B. Intercept Discard / Cancel Edit Buttons and Links
        document.querySelectorAll('[data-discard="true"], .btn-discard, .btn-cancel').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                const targetUrl = this.getAttribute('href');
                const customMsg = this.getAttribute('data-message');
                const formToReset = this.closest('form');

                AROVAModal.discard({
                    message: customMsg,
                    onConfirm: function () {
                        if (targetUrl && targetUrl !== '#' && !targetUrl.startsWith('javascript:')) {
                            window.location.href = targetUrl;
                        } else if (formToReset) {
                            formToReset.reset();
                        } else {
                            window.location.reload();
                        }
                    }
                });
            });
        });

        // C. Intercept Legacy onsubmit="return confirm('...')" on Forms
        document.querySelectorAll('form').forEach(function (form) {
            const onsubmitAttr = form.getAttribute('onsubmit');
            if (onsubmitAttr && onsubmitAttr.includes('confirm(')) {
                // Extract message inside confirm('...')
                const match = onsubmitAttr.match(/confirm\(\s*['"](.*?)['"]\s*\)/);
                const rawMsg = match ? match[1] : 'هل أنت متأكد من تنفيذ هذا الإجراء؟';

                // Determine context from message or form action
                const isDelete = rawMsg.includes('حذف') || form.innerHTML.includes('delete') || form.innerHTML.includes('fa-trash');
                const isResetPass = rawMsg.includes('كلمة المرور') || rawMsg.includes('تعيين');
                const isStatusChange = rawMsg.includes('حالة') || rawMsg.includes('إيقاف') || rawMsg.includes('تنشيط');
                const isCancelAppoint = rawMsg.includes('إلغاء') && rawMsg.includes('موعد');
                const isApprove = rawMsg.includes('اعتماد');

                let title = 'تأكيد الإجراء';
                let type = 'info';
                let icon = 'fas fa-circle-question';
                let confirmText = 'تأكيد';

                if (isDelete) {
                    title = 'تأكيد الحذف النهائي';
                    type = 'danger';
                    icon = 'fas fa-trash-can';
                    confirmText = 'نعم، حذف نهائي';
                } else if (isResetPass) {
                    title = 'تأكيد استعادة كلمة المرور';
                    type = 'warning';
                    icon = 'fas fa-key';
                    confirmText = 'تأكيد الاستعادة';
                } else if (isStatusChange) {
                    title = 'تأكيد تغيير حالة الحساب';
                    type = 'warning';
                    icon = 'fas fa-user-gear';
                    confirmText = 'تأكيد التغيير';
                } else if (isCancelAppoint) {
                    title = 'تأكيد إلغاء الموعد';
                    type = 'warning';
                    icon = 'fas fa-calendar-xmark';
                    confirmText = 'تأكيد الإلغاء';
                } else if (isApprove) {
                    title = 'تأكيد الاعتماد والبدء';
                    type = 'info';
                    icon = 'fas fa-circle-check';
                    confirmText = 'تأكيد الاعتماد';
                }

                // Remove native handler
                form.removeAttribute('onsubmit');
                form.onsubmit = null;

                form.addEventListener('submit', function (e) {
                    if (form.dataset.AROVAConfirmed === 'true') {
                        form.dataset.AROVAConfirmed = 'false';
                        return true;
                    }

                    e.preventDefault();
                    AROVAModal.show({
                        title: title,
                        message: rawMsg,
                        type: type,
                        icon: icon,
                        confirmText: confirmText,
                        cancelText: 'إلغاء',
                        onConfirm: function () {
                            form.dataset.AROVAConfirmed = 'true';
                            form.submit();
                        }
                    });
                });
            }
        });

        // D. Intercept Legacy onclick="return confirm('...')" on Buttons or Links
        document.querySelectorAll('button[onclick*="confirm("], a[onclick*="confirm("]').forEach(function (el) {
            const onclickAttr = el.getAttribute('onclick');
            if (onclickAttr && onclickAttr.includes('confirm(')) {
                const match = onclickAttr.match(/confirm\(\s*['"](.*?)['"]\s*\)/);
                const rawMsg = match ? match[1] : 'هل أنت متأكد من المتابعة؟';

                const isDelete = rawMsg.includes('حذف');
                const isApprove = rawMsg.includes('اعتماد');

                el.removeAttribute('onclick');
                el.onclick = null;

                el.addEventListener('click', function (e) {
                    e.preventDefault();
                    AROVAModal.show({
                        title: isDelete ? 'تأكيد الحذف' : (isApprove ? 'تأكيد الاعتماد' : 'تأكيد الإجراء'),
                        message: rawMsg,
                        type: isDelete ? 'danger' : 'info',
                        icon: isDelete ? 'fas fa-trash-can' : (isApprove ? 'fas fa-circle-check' : 'fas fa-circle-question'),
                        confirmText: isDelete ? 'نعم، حذف' : (isApprove ? 'اعتماد وبدء' : 'تأكيد'),
                        cancelText: 'إلغاء',
                        onConfirm: function () {
                            if (el.tagName.toLowerCase() === 'a' && el.href) {
                                window.location.href = el.href;
                            } else if (el.type === 'submit') {
                                const parentForm = el.closest('form');
                                if (parentForm) {
                                    // Inject button name/value if present
                                    if (el.name) {
                                        const hidden = document.createElement('input');
                                        hidden.type = 'hidden';
                                        hidden.name = el.name;
                                        hidden.value = el.value || '1';
                                        parentForm.appendChild(hidden);
                                    }
                                    parentForm.dataset.AROVAConfirmed = 'true';
                                    parentForm.submit();
                                }
                            }
                        }
                    });
                });
            }
        });

    });

})();

