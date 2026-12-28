<?php
require_once __DIR__ . '/config/conexao.php';

$pagina = 'painel';
$titulo = 'Teste da instalação';

$totalPerfis  = $pdo->query('SELECT COUNT(*) FROM perfis')->fetchColumn();
$totalGavetas = $pdo->query('SELECT COUNT(*) FROM gavetas')->fetchColumn();
$tabelas      = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

require __DIR__ . '/includes/cabecalho.php';
?>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card card-kpi">
            <div class="card-body">
                <small>Ligação à base de dados</small>
                <span class="badge badge-livre">Ligação OK</span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-kpi">
            <div class="card-body">
                <small>Perfis na tabela perfis</small>
                <div class="valor"><?= e($totalPerfis) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-kpi">
            <div class="card-body">
                <small>Gavetas na tabela gavetas</small>
                <div class="valor"><?= e($totalGavetas) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2 class="h6 mb-2">Tabelas encontradas (<?= count($tabelas) ?>)</h2>
        <?php foreach ($tabelas as $tabela): ?>
            <span class="badge badge-entregue me-1"><?= e($tabela) ?></span>
        <?php endforeach; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/rodape.php'; ?>