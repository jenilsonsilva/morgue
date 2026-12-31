</main>
</div>
</div>
<script src="<?= BASE_URL ?>/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script>
  (function() {
    const app = document.getElementById('app');
    const botao = document.getElementById('btnMenuLateral');
    if (!app || !botao) return;

    const chave = 'morgue_menu_recolhido';
    if (localStorage.getItem(chave) === '1' && window.innerWidth > 900) {
      app.classList.add('menu-recolhido');
    }

    botao.addEventListener('click', function() {
      if (window.innerWidth <= 900) {
        app.classList.toggle('menu-aberto-mobile');
        return;
      }
      const recolhido = app.classList.toggle('menu-recolhido');
      localStorage.setItem(chave, recolhido ? '1' : '0');
    });
  })();
</script>
</body>

</html>