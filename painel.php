<?php
require_once __DIR__ . '/config/conexao.php';

$pagina                = 'painel';
$subtituloTopo         = date('d/m/Y');
$mostrarPesquisaPainel = true;

$nomeSessao = trim((string) ($_SESSION['utilizador']['nome'] ?? ''));
$primeiroNome = $nomeSessao !== '' ? explode(' ', $nomeSessao)[0] : 'Utilizador';
$titulo = 'Olá, ' . $primeiroNome . '!';

$dadosPainel = [
    'em_conservacao'         => 0,
    'pendentes_levantamento' => 0,
    'gavetas_total'          => 0,
    'gavetas_ocupadas'       => 0,
    'gavetas_pendentes'      => 0,
    'gavetas_livres'         => 0,
    'ocorrencias_abertas'    => 0,
    'ocorrencias_energia'    => 0,
    'datas_7d'               => [],
    'rotulos_7d'             => [],
    'entradas_7d'            => [0, 0, 0, 0, 0, 0, 0],
    'saidas_7d'              => [0, 0, 0, 0, 0, 0, 0],
    'ultimos_corpos'         => [],
];

$diasSemanaPt = [
    1 => 'Seg',
    2 => 'Ter',
    3 => 'Qua',
    4 => 'Qui',
    5 => 'Sex',
    6 => 'Sáb',
    7 => 'Dom',
];

for ($i = 6; $i >= 0; $i--) {
    $ts = strtotime("-{$i} days");
    $dadosPainel['datas_7d'][]   = date('Y-m-d', $ts);
    $dadosPainel['rotulos_7d'][] = $i === 0 ? 'Hoje' : ($diasSemanaPt[(int) date('N', $ts)] ?? date('d/m', $ts));
}

$erroBanco = false;

if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $totalGavetas = (int) $pdo->query("
            SELECT COUNT(*) FROM gavetas WHERE activa = 1
        ")->fetchColumn();

        $ocupadasGavetas = (int) $pdo->query("
            SELECT COUNT(DISTINCT gaveta_id)
            FROM corpos
            WHERE estado = 'em_conservacao'
              AND gaveta_id IS NOT NULL
              AND nao_identificado = 0
        ")->fetchColumn();

        $pendentesGavetas = (int) $pdo->query("
            SELECT COUNT(DISTINCT gaveta_id)
            FROM corpos
            WHERE estado = 'em_conservacao'
              AND gaveta_id IS NOT NULL
              AND nao_identificado = 1
        ")->fetchColumn();

        $dadosPainel['gavetas_total']     = $totalGavetas;
        $dadosPainel['gavetas_ocupadas']  = $ocupadasGavetas;
        $dadosPainel['gavetas_pendentes'] = $pendentesGavetas;
        $dadosPainel['gavetas_livres']    = max(0, $totalGavetas - $ocupadasGavetas - $pendentesGavetas);

        $corposKpi = $pdo->query("
            SELECT
                SUM(CASE WHEN estado = 'em_conservacao' THEN 1 ELSE 0 END) AS conservacao,
                SUM(CASE WHEN estado = 'em_conservacao' AND nao_identificado = 0 THEN 1 ELSE 0 END) AS pendentes_lev
            FROM corpos
        ")->fetch();

        if ($corposKpi) {
            $dadosPainel['em_conservacao']         = (int) ($corposKpi['conservacao'] ?? 0);
            $dadosPainel['pendentes_levantamento'] = (int) ($corposKpi['pendentes_lev'] ?? 0);
        }

        $ocorrenciasKpi = $pdo->query("
            SELECT
                COUNT(*) AS abertas,
                SUM(CASE WHEN tipo = 'falha_energia' THEN 1 ELSE 0 END) AS energia
            FROM ocorrencias
            WHERE estado = 'aberta'
        ")->fetch();

        if ($ocorrenciasKpi) {
            $dadosPainel['ocorrencias_abertas'] = (int) ($ocorrenciasKpi['abertas'] ?? 0);
            $dadosPainel['ocorrencias_energia'] = (int) ($ocorrenciasKpi['energia'] ?? 0);
        }

        $stmtMov = $pdo->prepare("
            SELECT
                DATE(data_hora) AS dia,
                SUM(CASE WHEN tipo = 'entrada' THEN 1 ELSE 0 END) AS entradas,
                SUM(CASE WHEN tipo = 'saida' THEN 1 ELSE 0 END) AS saidas
            FROM movimentos_gaveta
            WHERE data_hora >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
            GROUP BY DATE(data_hora)
        ");
        $stmtMov->execute();
        $mapaMov = [];
        foreach ($stmtMov->fetchAll() as $row) {
            $mapaMov[$row['dia']] = [
                'entradas' => (int) ($row['entradas'] ?? 0),
                'saidas'   => (int) ($row['saidas'] ?? 0),
            ];
        }

        foreach ($dadosPainel['datas_7d'] as $idx => $diaIso) {
            $dadosPainel['entradas_7d'][$idx] = $mapaMov[$diaIso]['entradas'] ?? 0;
            $dadosPainel['saidas_7d'][$idx]   = $mapaMov[$diaIso]['saidas'] ?? 0;
        }

        $ultimos = $pdo->query("
            SELECT
                c.codigo,
                c.nome,
                c.estado,
                c.nao_identificado,
                g.numero AS gaveta_numero
            FROM corpos c
            LEFT JOIN gavetas g ON g.id = c.gaveta_id
            ORDER BY c.id DESC
            LIMIT 5
        ")->fetchAll();

        foreach ($ultimos as $linha) {
            $naoId = (int) ($linha['nao_identificado'] ?? 0) === 1;
            $estadoRaw = (string) ($linha['estado'] ?? '');

            if ($estadoRaw === 'entregue') {
                $estadoTexto = 'Entregue';
            } elseif ($naoId) {
                $estadoTexto = 'Pendente identificação';
            } else {
                $estadoTexto = 'Em conservação';
            }

            $nomeTexto = trim((string) ($linha['nome'] ?? ''));
            if ($nomeTexto === '' || $naoId) {
                $nomeTexto = 'Não identificado';
            }

            $gavetaTexto = $linha['gaveta_numero'] !== null && $estadoRaw !== 'entregue'
                ? (string) $linha['gaveta_numero']
                : '-';

            $dadosPainel['ultimos_corpos'][] = [
                'codigo' => (string) ($linha['codigo'] ?? ''),
                'nome'   => $nomeTexto,
                'gaveta' => $gavetaTexto,
                'estado' => $estadoTexto,
            ];
        }
    } catch (Throwable $erro) {
        $erroBanco = true;
    }
} else {
    $erroBanco = true;
}

require __DIR__ . '/includes/cabecalho.php';
?>

<?php if ($erroBanco): ?>
    <div class="alert alert-warning py-2">
        Não foi possível consultar todos os dados da base de dados. Os contadores mostram o estado disponível.
    </div>
<?php endif; ?>

<section class="kpis-grid">
    <a href="<?= BASE_URL ?>/corpos.php?estado=em_conservacao" class="kpi-card destaque">
        <span class="titulo">Em conservação</span>
        <span class="seta"><i class="bi bi-arrow-up-right"></i></span>
        <strong class="valor" id="kpiConservacao"><?= (int) $dadosPainel['em_conservacao'] ?></strong>
        <small class="sub">corpos na câmara</small>
    </a>

    <a href="<?= BASE_URL ?>/levantamentos.php" class="kpi-card">
        <span class="titulo">Pendentes de levantamento</span>
        <span class="seta"><i class="bi bi-arrow-up-right"></i></span>
        <strong class="valor" id="kpiPendentes"><?= (int) $dadosPainel['pendentes_levantamento'] ?></strong>
        <small class="sub">identificados, à espera da família</small>
    </a>

    <a href="<?= BASE_URL ?>/mapa.php?ver=livres" class="kpi-card">
        <span class="titulo">Gavetas livres</span>
        <span class="seta"><i class="bi bi-arrow-up-right"></i></span>
        <strong class="valor" id="kpiGavetas"><?= (int) $dadosPainel['gavetas_livres'] ?> <span>/ <?= (int) $dadosPainel['gavetas_total'] ?></span></strong>
        <small class="sub" id="kpiCapacidade">0% da capacidade usada</small>
    </a>

    <a href="<?= BASE_URL ?>/ocorrencias.php?estado=aberta" class="kpi-card">
        <span class="titulo">Ocorrências abertas</span>
        <span class="seta"><i class="bi bi-arrow-up-right"></i></span>
        <strong class="valor" id="kpiOcorrencias"><?= (int) $dadosPainel['ocorrencias_abertas'] ?></strong>
        <small class="sub" id="kpiOcorrenciasSub"><?= (int) $dadosPainel['ocorrencias_energia'] ?> de falha de energia</small>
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
                    <strong id="anelPct">0%</strong>
                    <small>ocupadas</small>
                </div>
            </div>
            <div class="rosca-legenda">
                <div id="legOcupadas"><i style="background:#E5484D;"></i>Ocupadas 0</div>
                <div id="legPendentes"><i style="background:#E8A317;"></i>Pendentes 0</div>
                <div id="legLivres"><i style="background:#2DB36F;"></i>Livres 0</div>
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
(function () {
    const estado = <?= json_encode($dadosPainel, JSON_UNESCAPED_UNICODE) ?>;
    const dias = estado.rotulos_7d || ['Qui', 'Sex', 'Sáb', 'Dom', 'Seg', 'Ter', 'Hoje'];

    document.getElementById('btnMenuLateral')?.addEventListener('click', function () {
        document.getElementById('app')?.classList.toggle('recolhido');
    });

    function escaparHtml(valor) {
        return String(valor ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function classeChip(texto) {
        if (texto === 'Em conservação') return 'estado-ok';
        if (texto === 'Entregue') return 'estado-ent';
        return 'estado-pend';
    }

    function desenhar() {
        const total = Math.max(0, Number(estado.gavetas_total) || 0);
        const oc = Math.max(0, Number(estado.gavetas_ocupadas) || 0);
        const pe = Math.max(0, Number(estado.gavetas_pendentes) || 0);
        const li = Math.max(0, total - oc - pe);
        const pct = total > 0 ? Math.round(((oc + pe) / total) * 100) : 0;
        const escuro = document.documentElement.getAttribute('data-tema') === 'escuro';

        document.getElementById('kpiConservacao').textContent = estado.em_conservacao;
        document.getElementById('kpiPendentes').textContent = estado.pendentes_levantamento;
        document.getElementById('kpiGavetas').innerHTML = li + ' <span>/ ' + total + '</span>';
        document.getElementById('kpiCapacidade').textContent = pct + '% da capacidade usada';
        document.getElementById('kpiOcorrencias').textContent = estado.ocorrencias_abertas;
        document.getElementById('kpiOcorrenciasSub').textContent = estado.ocorrencias_energia + ' de falha de energia';

        const corVermelho = '#E5484D';
        const corAmarelo  = escuro ? '#F5B83D' : '#E8A317';
        const corVerde    = escuro ? '#3DD68C' : '#2DB36F';
        const corVazio    = escuro ? '#2A2A30' : '#E4E1DC';

        const anel = document.getElementById('anelGavetas');
        if (total > 0 && (oc + pe + li) > 0) {
            const fimOc = (oc / total) * 100;
            const fimPe = ((oc + pe) / total) * 100;
            anel.style.background = 'conic-gradient(' +
                corVermelho + ' 0 ' + fimOc + '%,' +
                corAmarelo + ' ' + fimOc + '% ' + fimPe + '%,' +
                corVerde + ' ' + fimPe + '% 100%)';
        } else {
            anel.style.background = 'conic-gradient(' + corVazio + ' 0 100%)';
        }

        document.getElementById('anelPct').textContent = pct + '%';
        document.getElementById('legOcupadas').innerHTML = '<i style="background:' + corVermelho + ';"></i>Ocupadas ' + oc;
        document.getElementById('legPendentes').innerHTML = '<i style="background:' + corAmarelo + ';"></i>Pendentes ' + pe;
        document.getElementById('legLivres').innerHTML = '<i style="background:' + corVerde + ';"></i>Livres ' + li;

        const entradas = estado.entradas_7d || [0, 0, 0, 0, 0, 0, 0];
        const saidas = estado.saidas_7d || [0, 0, 0, 0, 0, 0, 0];
        const maxBarra = Math.max(1, ...entradas, ...saidas);

        document.getElementById('barrasPainel').innerHTML = dias.map(function (dia, i) {
            const valE = Number(entradas[i]) || 0;
            const valS = Number(saidas[i]) || 0;
            const hE = valE > 0 ? Math.max(8, Math.round((valE / maxBarra) * 94)) : 2;
            const hS = valS > 0 ? Math.max(8, Math.round((valS / maxBarra) * 94)) : 2;
            return '<div class="barra-coluna">' +
                '<div class="barra-pares">' +
                '<div class="entrada" style="height:' + hE + 'px" title="Entradas: ' + valE + '"></div>' +
                '<div class="saida" style="height:' + hS + 'px" title="Saídas: ' + valS + '"></div>' +
                '</div>' +
                '<small>' + escaparHtml(dia) + '</small>' +
                '</div>';
        }).join('');

        const termo = (document.getElementById('pesquisaPainel')?.value || '').trim().toLowerCase();
        const lista = Array.isArray(estado.ultimos_corpos) ? estado.ultimos_corpos : [];
        const linhas = lista.filter(function (c) {
            return !termo ||
                String(c.codigo || '').toLowerCase().includes(termo) ||
                String(c.nome || '').toLowerCase().includes(termo) ||
                String(c.estado || '').toLowerCase().includes(termo);
        });

        const tbody = document.getElementById('tabelaCorposPainel');
        if (linhas.length === 0) {
            const msg = termo
                ? 'Nenhum corpo corresponde à pesquisa.'
                : 'Nenhum corpo registado na base de dados.';
            tbody.innerHTML = '<tr><td colspan="4" class="text-center py-4 texto-secundario">' + msg + '</td></tr>';
            return;
        }

        tbody.innerHTML = linhas.map(function (c) {
            return '<tr>' +
                '<td>' + escaparHtml(c.codigo) + '</td>' +
                '<td>' + escaparHtml(c.nome) + '</td>' +
                '<td>' + escaparHtml(c.gaveta) + '</td>' +
                '<td><span class="estado-chip ' + classeChip(c.estado) + '">' + escaparHtml(c.estado) + '</span></td>' +
                '</tr>';
        }).join('');
    }

    document.getElementById('pesquisaPainel')?.addEventListener('input', desenhar);

    const obs = new MutationObserver(desenhar);
    obs.observe(document.documentElement, { attributes: true, attributeFilter: ['data-tema'] });

    desenhar();
})();
</script>

<?php require __DIR__ . '/includes/rodape.php'; ?>