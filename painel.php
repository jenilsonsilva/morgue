<?php
require_once __DIR__ . '/config/conexao.php';

$pagina = 'painel';
$titulo = 'Painel';

require __DIR__ . '/includes/cabecalho.php';
?>

<div class="card">
    <div class="card-body">
        <h2 class="h5">Bem-vindo, <?= e($utilizador['nome']) ?></h2>
        <p class="mb-0 text-muted">O painel com os números chega na próxima etapa.</p>
    </div>
</div>

<?php require __DIR__ . '/includes/rodape.php'; ?>