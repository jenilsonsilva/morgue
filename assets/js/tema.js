(function () {
    const chave = 'morgue_tema';
    const root = document.documentElement;

    function aplicarTema(tema) {
        const valido = tema === 'escuro' ? 'escuro' : 'claro';
        root.setAttribute('data-tema', valido);
        try {
            localStorage.setItem(chave, valido);
        } catch (e) {}

        document.querySelectorAll('[data-tema-set]').forEach(function (btn) {
            btn.classList.toggle('ativo', btn.getAttribute('data-tema-set') === valido);
        });
    }

    let inicial = 'claro';
    try {
        inicial = localStorage.getItem(chave) || 'claro';
    } catch (e) {}
    aplicarTema(inicial);

    document.addEventListener('click', function (evento) {
        const btn = evento.target.closest('[data-tema-set]');
        if (!btn) return;
        aplicarTema(btn.getAttribute('data-tema-set'));
    });

    document.addEventListener('DOMContentLoaded', function () {
        const atual = root.getAttribute('data-tema') || 'claro';
        document.querySelectorAll('[data-tema-set]').forEach(function (btn) {
            btn.classList.toggle('ativo', btn.getAttribute('data-tema-set') === atual);
        });
    });
})();