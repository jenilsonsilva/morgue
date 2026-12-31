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
<html lang="pt" data-tema="claro">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($tituloPagina) ?> - <?= e(NOME_SISTEMA) ?></title>
    <script src="<?= BASE_URL ?>/assets/js/tema.js"></script>
    <link href="<?= BASE_URL ?>/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/vendor/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/estilo.css" rel="stylesheet">
</head>

<body>
    <div class="app" id="app">

        <aside class="barra-lateral" id="barraLateral">
            <div class="marca">
                <button type="button" class="btn-menu-topo" id="btnMenuLateral" aria-label="Abrir ou fechar o menu">
                    <i class="bi bi-list"></i>
                </button>
                <div class="marca-texto">
                    <?= e(NOME_SISTEMA) ?>
                    <small><?= e(SUBTITULO_SISTEMA) ?></small>
                </div>
            </div>
            <nav>
                <?php foreach ($menu as $item): ?>
                    <?php if (in_array($utilizador['perfil'], $item['perfis'], true)): ?>
                        <a href="<?= BASE_URL ?>/<?= e($item['ficheiro']) ?>"
                            class="<?= $paginaAtual === $item['chave'] ? 'ativo' : '' ?>">
                            <i class="bi <?= e($item['icone']) ?>"></i>
                            <span><?= e($item['texto']) ?></span>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
            <div class="barra-rodape">
                <a href="<?= BASE_URL ?>/logout.php">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Sair</span>
                </a>
            </div>
        </aside>

        <div class="area-principal">
            <header class="topo">
                <div class="topo-saudacao">
                    <h1 class="titulo-pagina"><?= e($tituloPagina) ?></h1>
                    <?php if (!empty($subtituloTopo)): ?>
                        <small class="subtitulo-topo"><?= e($subtituloTopo) ?></small>
                    <?php endif; ?>
                </div>

                <?php if (!empty($mostrarPesquisaPainel)): ?>
                    <div class="pesquisa-painel">
                        <i class="bi bi-search"></i>
                        <input type="search" id="pesquisaPainel" placeholder="Pesquisar nome ou código" autocomplete="off">
                    </div>
                <?php endif; ?>

                <div class="topo-acoes">
                    <div class="seletor-tema" role="group" aria-label="Tema">
                        <button type="button" data-tema-set="claro" title="Tema claro"><i class="bi bi-sun"></i></button>
                        <button type="button" data-tema-set="escuro" title="Tema escuro"><i class="bi bi-moon"></i></button>
                    </div>

                    <a href="<?= BASE_URL ?>/ocorrencias.php?estado=aberta" class="icone-alerta" title="Alertas">
                        <i class="bi bi-bell"></i>
                        <span class="ponto-alerta"></span>
                    </a>

                    <div class="utilizador">
                        <i class="bi bi-person-circle"></i>
                        <div>
                            <strong><?= e($utilizador['nome']) ?></strong>
                            <small><?= e($nomesPerfis[$utilizador['perfil']] ?? '') ?></small>
                        </div>
                    </div>
                </div>
            </header>

            <main class="conteudo">
                <?php if ($aviso): ?>
                    <div class="alert alert-warning py-2"><?= e($aviso) ?></div>
                <?php endif; ?>