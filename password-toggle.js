document.addEventListener('DOMContentLoaded', function () {
    var fields = document.querySelectorAll('.password-field');
    var eyeIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="2"/></svg>';
    var eyeOffIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M10.6 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-3.1 4.1M6.1 6.8C3.5 8.6 2 12 2 12s3.5 7 10 7c1.7 0 3.2-.4 4.5-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M9.9 9.9A3 3 0 0 0 14.1 14.1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';

    fields.forEach(function (field) {
        var input = field.querySelector('input');
        var button = field.querySelector('.password-toggle');

        if (!input || !button) {
            return;
        }

        button.innerHTML = eyeIcon;
        button.setAttribute('aria-label', 'Mostrar contrasena');

        button.addEventListener('click', function () {
            var mostrar = input.type === 'password';
            input.type = mostrar ? 'text' : 'password';
            button.innerHTML = mostrar ? eyeOffIcon : eyeIcon;
            button.setAttribute('aria-label', mostrar ? 'Ocultar contrasena' : 'Mostrar contrasena');
            input.focus();
        });
    });
});
