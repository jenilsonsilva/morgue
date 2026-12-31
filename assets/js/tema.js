(function () {
    var tema = 'claro';
    try {
        if (localStorage.getItem('tema') === 'escuro') {
            tema = 'escuro';
        }
    } catch (erro) {}

    document.documentElement.setAttribute('data-tema', tema);

    function marcarBotoes() {
        document.querySelectorAll('[data-tema-set]').forEach(function (botao) {
            botao.classList.toggle('ativo', botao.getAttribute('data-tema-set') === tema);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        marcarBotoes();
        document.querySelectorAll('[data-tema-set]').forEach(function (botao) {
            botao.addEventListener('click', function () {
                tema = botao.getAttribute('data-tema-set');
                document.documentElement.setAttribute('data-tema', tema);
                try { localStorage.setItem('tema', tema); } catch (erro) {}
                marcarBotoes();
            });
        });
    });
})();