<?php
require_once __DIR__ . '/auth.php';
exigir_login();

$utilizador = $_SESSION['utilizador'];

$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);

$nomesPerfis = [
    'chefe'          => 'Chefe',
    'tecnico_reg'    => 'Técnico de registo',
    'tecnico'        => 'Técnico',
    'administrativo' => 'Administrativo',
    'maqueiro'       => 'Maqueiro',
    'direccao'       => 'Direcção',
];

$todos = ['chefe', 'tecnico_reg', 'tecnico', 'administrativo', 'maqueiro', 'direccao'];

$menu = [
    ['chave' => 'painel',        'texto' => 'Painel',          'icone' => 'bi-speedometer2',          'ficheiro' => 'painel.php',        'perfis' => $todos],
    ['chave' => 'corpos',        'texto' => 'Corpos',          'icone' => 'bi-list-ul',               'ficheiro' => 'corpos.php',        'perfis' => $todos],
    ['chave' => 'recepcao',      'texto' => 'Recepção',        'icone' => 'bi-file-earmark-plus',     'ficheiro' => 'recepcao.php',      'perfis' => ['chefe', 'tecnico_reg', 'tecnico']],
    ['chave' => 'mapa',          'texto' => 'Mapa de gavetas', 'icone' => 'bi-grid-3x3-gap',          'ficheiro' => 'mapa.php',          'perfis' => ['chefe', 'tecnico_reg', 'tecnico', 'maqueiro']],
    ['chave' => 'levantamentos', 'texto' => 'Levantamentos',   'icone' => 'bi-box-arrow-right',       'ficheiro' => 'levantamentos.php', 'perfis' => ['chefe', 'tecnico_reg']],
    ['chave' => 'ocorrencias',   'texto' => 'Ocorrências',     'icone' => 'bi-exclamation-triangle',  'ficheiro' => 'ocorrencias.php',   'perfis' => ['chefe', 'tecnico_reg', 'tecnico']],
    ['chave' => 'relatorios',    'texto' => 'Relatórios',      'icone' => 'bi-file-earmark-bar-graph', 'ficheiro' => 'relatorios.php',    'perfis' => ['chefe', 'administrativo', 'direccao']],
    ['chave' => 'utilizadores',  'texto' => 'Utilizadores',    'icone' => 'bi-people',                'ficheiro' => 'utilizadores.php',  'perfis' => ['chefe']],
];

$paginaAtual  = $pagina ?? '';
$tituloPagina = $titulo ?? NOME_SISTEMA;
?>
<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($tituloPagina) ?> - <?= e(NOME_SISTEMA) ?></title>
    <link href="<?= BASE_URL ?>/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/vendor/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/estilo.css" rel="stylesheet">
</head>

<body>
    <div class="app">

        <aside class="barra-lateral">
            <div class="marca">
                <?= e(NOME_SISTEMA) ?>
                <small><?= e(SUBTITULO_SISTEMA) ?></small>
            </div>
            <nav>
                <?php foreach ($menu as $item): ?>
                    <?php if (in_array($utilizador['perfil'], $item['perfis'])): ?>
                        <a href="<?= BASE_URL ?>/<?= e($item['ficheiro']) ?>"
                            class="<?= $paginaAtual === $item['chave'] ? 'ativo' : '' ?>">
                            <i class="bi <?= e($item['icone']) ?>"></i>
                            <?= e($item['texto']) ?>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        </aside>

        <div class="area-principal">
            <header class="topo">
                <h1 class="titulo-pagina"><?= e($tituloPagina) ?></h1>
                <div class="utilizador">
                    <i class="bi bi-person-circle"></i>
                    <?= e($utilizador['nome']) ?> · <?= e($nomesPerfis[$utilizador['perfil']] ?? '') ?>
                    &nbsp;|&nbsp;
                    <a href="<?= BASE_URL ?>/logout.php">Sair</a>
                </div>
            </header>

            <main class="conteudo">
                
                <?php if ($aviso): ?>
                    <div class="alert alert-warning py-2"><?= e($aviso) ?></div>
                <?php endif; ?>