document.querySelectorAll('[data-password-toggle]').forEach(button => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        if (!input) return;

        const showPassword = input.type === 'password';
        input.type = showPassword ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(showPassword));
        button.setAttribute('aria-label', showPassword ? 'Sembunyikan password' : 'Tampilkan password');
        button.title = showPassword ? 'Sembunyikan password' : 'Tampilkan password';

        const slash = button.querySelector('[data-eye-slash]');
        if (slash) slash.hidden = !showPassword;
    });
});
