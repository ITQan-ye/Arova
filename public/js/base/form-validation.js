/**
 * AROVA — Global Inline Form Validation & Field Error Highlighter
 * Ensures errors highlight the exact broken field, scroll into view,
 * and show a clear contextual message right beneath the input.
 */
(function () {
    function findWrapperContainer(el) {
        const selectWrap = el.closest('.searchable-select-wrapper');
        if (selectWrap) return selectWrap.parentElement || selectWrap;
        return el.closest('.form-group') || el.parentElement;
    }

    function clearFieldError(el) {
        el.classList.remove('is-invalid');
        const selectWrap = el.closest('.searchable-select-wrapper');
        if (selectWrap) selectWrap.classList.remove('has-error');

        const container = findWrapperContainer(el);
        if (container) {
            container.querySelectorAll('.field-error-text[data-client-err="1"]').forEach(n => n.remove());
        }
    }

    function showFieldError(el, message) {
        clearFieldError(el);
        el.classList.add('is-invalid');

        const selectWrap = el.closest('.searchable-select-wrapper');
        if (selectWrap) selectWrap.classList.add('has-error');

        const container = findWrapperContainer(el);
        if (container) {
            const errDiv = document.createElement('div');
            errDiv.className = 'field-error-text';
            errDiv.setAttribute('data-client-err', '1');
            errDiv.innerHTML = '<i class="fas fa-circle-exclamation"></i> <span></span>';
            errDiv.querySelector('span').textContent = message;
            container.appendChild(errDiv);
        }
    }

    function resolveArabicValidationMessage(el) {
        const v = el.validity;
        const labelEl = findWrapperContainer(el)?.querySelector('label');
        const labelText = labelEl ? labelEl.textContent.replace('*', '').trim() : 'هذا الحقل';

        if (v.valueMissing) {
            return `حقل «${labelText}» مطلوب، يرجى تعبئته أو الاختيار منه.`;
        }
        if (v.rangeUnderflow) {
            return `القيمة في «${labelText}» أقل من الحد الأدنى المسموح (${el.min}).`;
        }
        if (v.rangeOverflow) {
            return `القيمة في «${labelText}» تتجاوز الحد الأقصى المسموح (${el.max}).`;
        }
        if (v.typeMismatch) {
            return `صيغة البيانات المدخلة في «${labelText}» غير صحيحة.`;
        }
        if (v.tooShort) {
            return `النص في «${labelText}» أقصر من الحد المطلوب (${el.minLength} أحرف).`;
        }
        return el.validationMessage || `يرجى التحقق من صحة البيانات في «${labelText}».`;
    }

    document.addEventListener('DOMContentLoaded', function () {
        // 1. Scroll smoothly to first server-side validation error if present
        const firstServerError = document.querySelector('.is-invalid, .field-error-text');
        if (firstServerError) {
            const target = firstServerError.closest('.detail-panel, .form-group') || firstServerError;
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (typeof firstServerError.focus === 'function' && !firstServerError.classList.contains('field-error-text')) {
                setTimeout(() => firstServerError.focus({ preventScroll: true }), 250);
            }
        }

        // 2. Attach live clearing & inline HTML5 validation error rendering to POST forms
        document.querySelectorAll('form').forEach(function (form) {
            const method = (form.getAttribute('method') || '').toLowerCase();
            if (method !== 'post') return;

            form.addEventListener('input', function (e) {
                if (e.target && e.target.classList) clearFieldError(e.target);
            });
            form.addEventListener('change', function (e) {
                if (e.target && e.target.classList) clearFieldError(e.target);
            });

            // Intercept invalid events so hidden/enhanced selects & visible inputs always show clear inline error
            form.addEventListener('invalid', function (e) {
                e.preventDefault();
                const el = e.target;
                if (!el) return;

                showFieldError(el, resolveArabicValidationMessage(el));

                // Scroll to the first invalid field in this submission
                const firstInvalid = form.querySelector('.is-invalid');
                if (firstInvalid === el) {
                    const scrollTarget = el.closest('.searchable-select-wrapper') || el;
                    scrollTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (el.offsetParent !== null && typeof el.focus === 'function') {
                        el.focus({ preventScroll: true });
                    }
                }
            }, true);
        });
    });
})();
