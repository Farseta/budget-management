/* 
========================================================================
   BOOTSTRAP 5 ADMIN TEMPLATE - SPARK ADMIN
   AUTHENTICATION MODULE JAVASCRIPT
   Developed with premium UI/UX standards

   Template Name: Spark Admin
   Version: 1.0 
   Author: Spark Admin Team 
   Email: hello.sparkadmin@gmail.com
   URL: https://sparkadmin.web.id
========================================================================
*/

document.addEventListener('DOMContentLoaded', function () {
    // Mengaktifkan tombol show/hide untuk semua kolom password (Password & Confirm Password)
    const toggleButtons = document.querySelectorAll('.password-toggle-btn');

    toggleButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            const inputGroup = this.closest('.login-input-group');
            const passwordInput = inputGroup ? inputGroup.querySelector('input') : null;

            if (passwordInput) {
                const isPassword = passwordInput.getAttribute('type') === 'password';
                passwordInput.setAttribute('type', isPassword ? 'text' : 'password');

                const icon = this.querySelector('i');
                if (icon) {
                    icon.classList.toggle('bi-eye', !isPassword);
                    icon.classList.toggle('bi-eye-slash', isPassword);
                }

                this.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
            }
        });
    });
});
