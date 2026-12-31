<?php
require_once __DIR__ . '/config/conexao.php';

$pagina        = 'corpos';
$titulo        = 'Corpos';
$subtituloTopo = '0 registos no total';

$perfilAtual = strtolower((string) ($_SESSION['utilizador']['perfil'] ?? $_SESSION['perfil'] ?? 'chefe'));
$podeGerirAvancado = in_array($perfilAtual, ['chefe', 'admin', 'administrador'], true);

$filtro = $_GET['estado'] ?? 'todos';
$filtrosValidos = ['todos', 'em_conservacao', 'especiais', 'entregue'];
if (!in_array($filtro, $filtrosValidos, true)) {
    $filtro = 'todos';
}

$pesquisa    = trim((string) ($_GET['q'] ?? ''));
$ordem       = ($_GET['ordem'] ?? 'rec') === 'ant' ? 'ant' : 'rec';
$paginaAtual = max(1, (int) ($_GET['p'] ?? 1));
$porPagina   = 8;

$contadores = [
    'todos'          => 0,
    'em_conservacao' => 0,
    'especiais'      => 0,
    'entregue'       => 0,
];

$registos      = [];
$totalFiltrado = 0;
$erroBanco     = false;

if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $rowCounts = $pdo->query("
            SELECT
                COUNT(*) AS total_todos,
                SUM(CASE WHEN estado = 'em_conservacao' THEN 1 ELSE 0 END) AS total_conservacao,
                SUM(CASE WHEN nao_identificado = 1 OR medico_legal = 1 THEN 1 ELSE 0 END) AS total_especiais,
                SUM(CASE WHEN estado = 'entregue' THEN 1 ELSE 0 END) AS total_entregue
            FROM corpos
        ")->fetch();

        if ($rowCounts) {
            $contadores['todos']          = (int) ($rowCounts['total_todos'] ?? 0);
            $contadores['em_conservacao'] = (int) ($rowCounts['total_conservacao'] ?? 0);
            $contadores['especiais']      = (int) ($rowCounts['total_especiais'] ?? 0);
            $contadores['entregue']       = (int) ($rowCounts['total_entregue'] ?? 0);
        }

        $subtituloTopo = $contadores['todos'] . ' registos no total';

        $where  = [];
        $params = [];

        if ($filtro === 'em_conservacao') {
            $where[] = "c.estado = 'em_conservacao'";
        } elseif ($filtro === 'especiais') {
            $where[] = "(c.nao_identificado = 1 OR c.medico_legal = 1)";
        } elseif ($filtro === 'entregue') {
            $where[] = "c.estado = 'entregue'";
        }

        if ($pesquisa !== '') {
            $where[] = "(c.codigo LIKE :q OR c.nome LIKE :q2 OR c.servico_origem LIKE :q3)";
            $termoLike     = '%' . $pesquisa . '%';
            $params[':q']  = $termoLike;
            $params[':q2'] = $termoLike;
            $params[':q3'] = $termoLike;
        }

        $sqlWhere = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM corpos c {$sqlWhere}");
        $stmtTotal->execute($params);
        $totalFiltrado = (int) $stmtTotal->fetchColumn();

        $totalPaginas = max(1, (int) ceil($totalFiltrado / $porPagina));
        if ($paginaAtual > $totalPaginas) {
            $paginaAtual = $totalPaginas;
        }
        $offset = ($paginaAtual - 1) * $porPagina;

        $orderBy = $ordem === 'ant' ? 'c.id ASC' : 'c.id DESC';

        $sqlLista = "
            SELECT
                c.id,
                c.codigo,
                c.nome,
                c.idade,
                c.sexo,
                c.data_hora_entrada,
                c.servico_origem,
                c.estado,
                c.nao_identificado,
                c.medico_legal,
                g.numero AS gaveta_numero
            FROM corpos c
            LEFT JOIN gavetas g ON g.id = c.gaveta_id
            {$sqlWhere}
            ORDER BY {$orderBy}
            LIMIT :limit OFFSET :offset
        ";

        $stmtLista = $pdo->prepare($sqlLista);
        foreach ($params as $chave => $valor) {
            $stmtLista->bindValue($chave, $valor, PDO::PARAM_STR);
        }
        $stmtLista->bindValue(':limit', $porPagina, PDO::PARAM_INT);
        $stmtLista->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmtLista->execute();
        $registos = $stmtLista->fetchAll();
    } catch (Throwable $erro) {
        $erroBanco = true;
    }
} else {
    $erroBanco = true;
}

$totalPaginas = max(1, (int) ceil($totalFiltrado / $porPagina));

function urlCorpos(array $overrides = []): string
{
    global $filtro, $pesquisa, $ordem, $paginaAtual;
    $query = array_merge([
        'estado' => $filtro,
        'q'      => $pesquisa,
        'ordem'  => $ordem,
        'p'      => $paginaAtual,
    ], $overrides);

    if (($query['estado'] ?? 'todos') === 'todos') {
        unset($query['estado']);
    }
    if (($query['q'] ?? '') === '') {
        unset($query['q']);
    }
    if (($query['ordem'] ?? 'rec') === 'rec') {
        unset($query['ordem']);
    }
    if ((int) ($query['p'] ?? 1) <= 1) {
        unset($query['p']);
    }

    $qs = http_build_query($query);
    return BASE_URL . '/corpos.php' . ($qs !== '' ? '?' . $qs : '');
}

require __DIR__ . '/includes/cabecalho.php';
?>

<?php if ($erroBanco): ?>
    <div class="alert alert-warning py-2">
        Não foi possível carregar os registos da tabela <code>corpos</code>.
    </div>
<?php endif; ?>

<section class="corpos-kpis">
    <a href="<?= htmlspecialchars(urlCorpos(['estado' => 'todos', 'p' => 1])) ?>"
        class="corpos-kpi <?= $filtro === 'todos' ? 'ativo' : '' ?>">
        <span class="rotulo">Todos os corpos</span>
        <strong class="numero"><?= (int) $contadores['todos'] ?></strong>
        <small class="legenda">registados no sistema</small>
    </a>

    <a href="<?= htmlspecialchars(urlCorpos(['estado' => 'em_conservacao', 'p' => 1])) ?>"
        class="corpos-kpi <?= $filtro === 'em_conservacao' ? 'ativo' : '' ?>">
        <span class="rotulo">Em conservação</span>
        <strong class="numero"><?= (int) $contadores['em_conservacao'] ?></strong>
        <small class="legenda">na câmara agora</small>
    </a>

    <a href="<?= htmlspecialchars(urlCorpos(['estado' => 'especiais', 'p' => 1])) ?>"
        class="corpos-kpi <?= $filtro === 'especiais' ? 'ativo' : '' ?>">
        <span class="rotulo">Casos especiais</span>
        <strong class="numero"><?= (int) $contadores['especiais'] ?></strong>
        <small class="legenda">não identificados ou médico-legais</small>
    </a>

    <a href="<?= htmlspecialchars(urlCorpos(['estado' => 'entregue', 'p' => 1])) ?>"
        class="corpos-kpi <?= $filtro === 'entregue' ? 'ativo' : '' ?>">
        <span class="rotulo">Entregues</span>
        <strong class="numero"><?= (int) $contadores['entregue'] ?></strong>
        <small class="legenda">já levantados</small>
    </a>
</section>

<section class="painel-card painel-corpos">
    <form method="get" action="<?= BASE_URL ?>/corpos.php" class="corpos-toolbar">
        <?php if ($filtro !== 'todos'): ?>
            <input type="hidden" name="estado" value="<?= htmlspecialchars($filtro) ?>">
        <?php endif; ?>
        <input type="hidden" name="ordem" value="<?= htmlspecialchars($ordem) ?>">

        <div class="campo-busca">
            <i class="bi bi-search"></i>
            <input type="search"
                name="q"
                class="form-control"
                placeholder="Nome, código ou origem"
                value="<?= htmlspecialchars($pesquisa) ?>">
        </div>

        <?php if ($filtro !== 'todos'): ?>
            <a href="<?= htmlspecialchars(urlCorpos(['estado' => 'todos', 'p' => 1])) ?>" class="chip-filtro">
                Estado: <?= htmlspecialchars(str_replace('_', ' ', $filtro)) ?> <i class="bi bi-x"></i>
            </a>
        <?php endif; ?>

        <?php if ($pesquisa !== ''): ?>
            <a href="<?= htmlspecialchars(urlCorpos(['q' => '', 'p' => 1])) ?>" class="chip-filtro">
                Pesquisa: <?= htmlspecialchars($pesquisa) ?> <i class="bi bi-x"></i>
            </a>
        <?php endif; ?>

        <div class="ms-auto d-flex align-items-center gap-2 flex-wrap">
            <a href="<?= htmlspecialchars(urlCorpos(['ordem' => $ordem === 'rec' ? 'ant' : 'rec', 'p' => 1])) ?>"
                class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="bi bi-arrow-down-up"></i>
                <?= $ordem === 'rec' ? 'Mais recentes' : 'Mais antigos' ?>
            </a>

            <button type="button"
                onclick="window.print()"
                class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="bi bi-printer"></i> Imprimir
            </button>

            <?php if ($podeGerirAvancado): ?>
                <a href="<?= BASE_URL ?>/recepcao.php" class="btn-laranja">
                    <i class="bi bi-plus-lg"></i> Registar corpo
                </a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table tabela-painel align-middle mb-0">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Nome</th>
                    <th>Entrada</th>
                    <th>Origem</th>
                    <th>Gaveta</th>
                    <th>Estado</th>
                    <th class="text-end">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$registos): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 texto-secundario">
                            <?= ($filtro !== 'todos' || $pesquisa !== '')
                                ? 'Nenhum corpo encontrado com estes filtros.'
                                : 'Nenhum corpo registado na base de dados.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($registos as $c): ?>
                        <?php
                        $naoId      = (int) ($c['nao_identificado'] ?? 0) === 1;
                        $medLegal   = (int) ($c['medico_legal'] ?? 0) === 1;
                        $estadoRaw  = (string) ($c['estado'] ?? '');

                        if ($estadoRaw === 'entregue') {
                            $estadoLabel  = 'Entregue';
                            $estadoClasse = 'ent';
                        } elseif ($naoId) {
                            $estadoLabel  = 'Pendente identificação';
                            $estadoClasse = 'pend';
                        } elseif ($medLegal) {
                            $estadoLabel  = 'Médico-legal';
                            $estadoClasse = 'pend';
                        } else {
                            $estadoLabel  = 'Em conservação';
                            $estadoClasse = 'ok';
                        }

                        $nomeExibido = trim((string) ($c['nome'] ?? ''));
                        if ($nomeExibido === '' || $naoId) {
                            $nomeExibido = 'Não identificado';
                        }

                        $sexo     = (string) ($c['sexo'] ?? 'I');
                        $idade    = $c['idade'] !== null ? ((int) $c['idade'] . ' anos') : 'idade n/d';
                        $subLinha = $sexo . ' · ' . $idade . ($naoId ? ' (est.)' : '');

                        $dataEntrada = !empty($c['data_hora_entrada'])
                            ? date('d/m H:i', strtotime((string) $c['data_hora_entrada']))
                            : '-';

                        $gavetaExibida = ($estadoRaw !== 'entregue' && $c['gaveta_numero'] !== null)
                            ? (string) $c['gaveta_numero']
                            : '-';

                        $idCorpo = (int) $c['id'];
                        ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $c['codigo']) ?></td>
                            <td>
                                <?= htmlspecialchars($nomeExibido) ?>
                                <small class="d-block texto-secundario"><?= htmlspecialchars($subLinha) ?></small>
                            </td>
                            <td><?= htmlspecialchars($dataEntrada) ?></td>
                            <td><?= htmlspecialchars((string) $c['servico_origem']) ?></td>
                            <td><?= htmlspecialchars($gavetaExibida) ?></td>
                            <td>
                                <span class="badge-estado <?= $estadoClasse ?>">
                                    <?= htmlspecialchars($estadoLabel) ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?= BASE_URL ?>/corpo.php?id=<?= $idCorpo ?>"
                                    class="acao-icone"
                                    title="Ver ficha">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="<?= BASE_URL ?>/etiqueta.php?id=<?= $idCorpo ?>"
                                    class="acao-icone"
                                    title="Imprimir etiqueta">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 paginacao-corpos">
        <small class="texto-secundario">
            <?php if ($totalFiltrado > 0): ?>
                <?php $inicio = (($paginaAtual - 1) * $porPagina) + 1; ?>
                <?php $fim = min($paginaAtual * $porPagina, $totalFiltrado); ?>
                Mostrando <?= $inicio ?> a <?= $fim ?> de <?= $totalFiltrado ?>
            <?php else: ?>
                Sem resultados
            <?php endif; ?>
        </small>

        <?php if ($totalPaginas > 1): ?>
            <div class="d-flex gap-1">
                <a href="<?= htmlspecialchars(urlCorpos(['p' => max(1, $paginaAtual - 1)])) ?>"
                    class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-chevron-left"></i>
                </a>
                <?php for ($p = 1; $p <= $totalPaginas; $p++): ?>
                    <a href="<?= htmlspecialchars(urlCorpos(['p' => $p])) ?>"
                        class="btn btn-sm <?= $p === $paginaAtual ? 'btn-warning text-white' : 'btn-outline-secondary' ?>">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
                <a href="<?= htmlspecialchars(urlCorpos(['p' => min($totalPaginas, $paginaAtual + 1)])) ?>"
                    class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-chevron-right"></i>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/rodape.php'; ?>