/**
 * AROVA — Authentication Scripts (Vanilla JS)
 */

document.addEventListener('DOMContentLoaded', function () {
    // Password Visibility Toggles
    const toggleButtons = document.querySelectorAll('.password-toggle-btn');
    toggleButtons.forEach(button => {
        button.addEventListener('click', function () {
            const targetId = this.getAttribute('data-target');
            const targetInput = document.getElementById(targetId);
            if (!targetInput) return;

            const isPassword = targetInput.getAttribute('type') === 'password';
            targetInput.setAttribute('type', isPassword ? 'text' : 'password');

            // Toggle Icon Appearance
            this.innerHTML = isPassword ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>';
        });
    });

    // Real-time password confirmation check on registration
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        const pass = document.getElementById('password');
        const passConfirm = document.getElementById('password_confirm');
        const matchError = document.getElementById('passwordMatchError');

        function checkMatch() {
            if (passConfirm.value && pass.value !== passConfirm.value) {
                if (matchError) matchError.style.display = 'block';
            } else {
                if (matchError) matchError.style.display = 'none';
            }
        }

        if (pass && passConfirm) {
            pass.addEventListener('input', checkMatch);
            passConfirm.addEventListener('input', checkMatch);
        }
    }
});

