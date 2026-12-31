<?php
require_once __DIR__ . '/config/conexao.php';

$pagina                = 'painel';
$titulo                = 'Olá, Ana!';
$subtituloTopo         = date('d/m/Y');
$mostrarPesquisaPainel = true;

$dadosPainel = [
    'em_conservacao'         => 14,
    'pendentes_levantamento' => 11,
    'gavetas_livres'         => 10,
    'gavetas_total'          => 24,
    'gavetas_ocupadas'       => 11,
    'gavetas_pendentes'      => 3,
    'ocorrencias_abertas'    => 2,
    'ocorrencias_energia'    => 1,
    'entradas_7d'            => [4, 6, 3, 5, 7, 4, 3],
    'saidas_7d'              => [3, 4, 4, 2, 5, 6, 2],
    'ultimos_corpos'         => [
        ['codigo' => 'COR-2026-0016', 'nome' => 'Teresa Demo',      'gaveta' => '8',  'estado' => 'Em conservação'],
        ['codigo' => 'COR-2026-0013', 'nome' => 'Não identificado', 'gaveta' => '11', 'estado' => 'Pendente identificação'],
        ['codigo' => 'COR-2026-0011', 'nome' => 'João Demo',        'gaveta' => '-',  'estado' => 'Entregue'],
    ],
];

if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $gavetas = $pdo->query("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN estado = 'ocupada' THEN 1 ELSE 0 END) AS ocupadas,
                SUM(CASE WHEN estado = 'pendente' THEN 1 ELSE 0 END) AS pendentes,
                SUM(CASE WHEN estado = 'livre' THEN 1 ELSE 0 END) AS livres
            FROM gavetas
        ")->fetch();

        if ($gavetas && (int) $gavetas['total'] > 0) {
            $dadosPainel['gavetas_total']     = (int) $gavetas['total'];
            $dadosPainel['gavetas_ocupadas']  = (int) ($gavetas['ocupadas'] ?? 0);
            $dadosPainel['gavetas_pendentes'] = (int) ($gavetas['pendentes'] ?? 0);
            $dadosPainel['gavetas_livres']    = (int) ($gavetas['livres'] ?? 0);
        }
    } catch (Throwable $erro) {
        // Mantém fallback quando a tabela ainda não tem os estados esperados
    }
}

require __DIR__ . '/includes/cabecalho.php';
?>

<section class="kpis-grid">
    <a href="<?= BASE_URL ?>/corpos.php?estado=em_conservacao" class="kpi-card destaque">
        <span class="titulo">Em conservação</span>
        <span class="seta"><i class="bi bi-arrow-up-right"></i></span>
        <strong class="valor" id="kpiConservacao">14</strong>
        <small class="sub">corpos na câmara</small>
    </a>

    <a href="<?= BASE_URL ?>/levantamentos.php" class="kpi-card">
        <span class="titulo">Pendentes de levantamento</span>
        <span class="seta"><i class="bi bi-arrow-up-right"></i></span>
        <strong class="valor" id="kpiPendentes">11</strong>
        <small class="sub">identificados, à espera da família</small>
    </a>

    <a href="<?= BASE_URL ?>/mapa.php?ver=livres" class="kpi-card">
        <span class="titulo">Gavetas livres</span>
        <span class="seta"><i class="bi bi-arrow-up-right"></i></span>
        <strong class="valor" id="kpiGavetas">10 <span>/ 24</span></strong>
        <small class="sub" id="kpiCapacidade">58% da capacidade usada</small>
    </a>

    <a href="<?= BASE_URL ?>/ocorrencias.php?estado=aberta" class="kpi-card">
        <span class="titulo">Ocorrências abertas</span>
        <span class="seta"><i class="bi bi-arrow-up-right"></i></span>
        <strong class="valor" id="kpiOcorrencias">2</strong>
        <small class="sub" id="kpiOcorrenciasSub">1 de falha de energia</small>
    </a>
</section>

<section class="graficos-grid">
    <article class="painel-card">
        <div class="painel-card-topo">
            <h2 class="h6 m-0">Entradas e saídas</h2>
            <small class="texto-secundario">últimos 7 dias</small>
        </div>
        <div class="barras-7d" id="barrasPainel"></div>
        <div class="barra-legenda">
            <span><i style="background: var(--laranja);"></i>Entradas</span>
            <span><i style="background: var(--barra-saida);"></i>Saídas</span>
        </div>
    </article>

    <article class="painel-card">
        <div class="painel-card-topo">
            <h2 class="h6 m-0">Ocupação das gavetas</h2>
            <a href="<?= BASE_URL ?>/mapa.php" class="text-reset"><i class="bi bi-arrow-up-right"></i></a>
        </div>
        <div class="rosca-caixa">
            <div class="anel-gavetas" id="anelGavetas">
                <div class="anel-centro">
                    <strong id="anelPct">58%</strong>
                    <small>ocupadas</small>
                </div>
            </div>
            <div class="rosca-legenda">
                <div id="legOcupadas"><i style="background:#E5484D;"></i>Ocupadas 11</div>
                <div id="legPendentes"><i style="background:#E8A317;"></i>Pendentes 3</div>
                <div id="legLivres"><i style="background:#2DB36F;"></i>Livres 10</div>
            </div>
        </div>
    </article>
</section>

<section class="painel-card">
    <div class="painel-card-topo">
        <h2 class="h6 m-0">Últimos corpos recebidos</h2>
        <a href="<?= BASE_URL ?>/recepcao.php" class="btn-laranja">+ Registar corpo</a>
    </div>
    <div class="table-responsive">
        <table class="table tabela-painel align-middle mb-0">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Nome</th>
                    <th>Gaveta</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody id="tabelaCorposPainel"></tbody>
        </table>
    </div>
</section>

<script>
    (function() {
        const estado = <?= json_encode($dadosPainel, JSON_UNESCAPED_UNICODE) ?>;
        const dias = ['Qui', 'Sex', 'Sáb', 'Dom', 'Seg', 'Ter', 'Hoje'];

        document.getElementById('btnMenuLateral')?.addEventListener('click', function() {
            document.getElementById('app')?.classList.toggle('recolhido');
        });

        function classeChip(texto) {
            if (texto === 'Em conservação') return 'estado-ok';
            if (texto === 'Entregue') return 'estado-ent';
            return 'estado-pend';
        }

        function desenhar() {
            const total = Math.max(1, estado.gavetas_total);
            const oc = Math.max(0, estado.gavetas_ocupadas);
            const pe = Math.max(0, estado.gavetas_pendentes);
            const li = Math.max(0, total - oc - pe);
            const pct = Math.round(((oc + pe) / total) * 100);
            const escuro = document.documentElement.getAttribute('data-tema') === 'escuro';

            document.getElementById('kpiConservacao').textContent = estado.em_conservacao;
            document.getElementById('kpiPendentes').textContent = estado.pendentes_levantamento;
            document.getElementById('kpiGavetas').innerHTML = li + ' <span>/ ' + total + '</span>';
            document.getElementById('kpiCapacidade').textContent = pct + '% da capacidade usada';
            document.getElementById('kpiOcorrencias').textContent = estado.ocorrencias_abertas;
            document.getElementById('kpiOcorrenciasSub').textContent = estado.ocorrencias_energia + ' de falha de energia';

            const corVermelho = '#E5484D';
            const corAmarelo = escuro ? '#F5B83D' : '#E8A317';
            const corVerde = escuro ? '#3DD68C' : '#2DB36F';
            const fimOc = (oc / total) * 100;
            const fimPe = ((oc + pe) / total) * 100;

            const anel = document.getElementById('anelGavetas');
            anel.style.background = 'conic-gradient(' +
                corVermelho + ' 0 ' + fimOc + '%,' +
                corAmarelo + ' ' + fimOc + '% ' + fimPe + '%,' +
                corVerde + ' ' + fimPe + '% 100%)';

            document.getElementById('anelPct').textContent = pct + '%';
            document.getElementById('legOcupadas').innerHTML = '<i style="background:' + corVermelho + ';"></i>Ocupadas ' + oc;
            document.getElementById('legPendentes').innerHTML = '<i style="background:' + corAmarelo + ';"></i>Pendentes ' + pe;
            document.getElementById('legLivres').innerHTML = '<i style="background:' + corVerde + ';"></i>Livres ' + li;

            const maxBarra = Math.max(4, ...estado.entradas_7d, ...estado.saidas_7d);
            document.getElementById('barrasPainel').innerHTML = dias.map(function(dia, i) {
                const hE = Math.max(10, Math.round((estado.entradas_7d[i] / maxBarra) * 94));
                const hS = Math.max(10, Math.round((estado.saidas_7d[i] / maxBarra) * 94));
                return '<div class="barra-coluna">' +
                    '<div class="barra-pares">' +
                    '<div class="entrada" style="height:' + hE + 'px"></div>' +
                    '<div class="saida" style="height:' + hS + 'px"></div>' +
                    '</div>' +
                    '<small>' + dia + '</small>' +
                    '</div>';
            }).join('');

            const termo = (document.getElementById('pesquisaPainel')?.value || '').trim().toLowerCase();
            const linhas = estado.ultimos_corpos.filter(function(c) {
                return !termo ||
                    c.codigo.toLowerCase().includes(termo) ||
                    c.nome.toLowerCase().includes(termo) ||
                    c.estado.toLowerCase().includes(termo);
            });

            document.getElementById('tabelaCorposPainel').innerHTML = linhas.map(function(c) {
                return '<tr>' +
                    '<td>' + c.codigo + '</td>' +
                    '<td>' + c.nome + '</td>' +
                    '<td>' + c.gaveta + '</td>' +
                    '<td><span class="estado-chip ' + classeChip(c.estado) + '">' + c.estado + '</span></td>' +
                    '</tr>';
            }).join('');
        }

        document.getElementById('pesquisaPainel')?.addEventListener('input', desenhar);

        const obs = new MutationObserver(desenhar);
        obs.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['data-tema']
        });

        desenhar();
    })();
</script>

<?php require __DIR__ . '/includes/rodape.php'; ?>