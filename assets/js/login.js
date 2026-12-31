document.addEventListener('DOMContentLoaded', function () {
    var campo = document.getElementById('senha');
    var botao = document.getElementById('olho');
    if (!campo || !botao) return;

    botao.addEventListener('click', function () {
        var visivel = campo.type === 'text';
        campo.type = visivel ? 'password' : 'text';
        botao.innerHTML = visivel
            ? '<i class="bi bi-eye"></i>'
            : '<i class="bi bi-eye-slash"></i>';
    });
});