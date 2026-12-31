<?php
require_once __DIR__ . '/config/conexao.php';
require_once __DIR__ . '/includes/auth.php';

if (esta_logado()) {
    header('Location: ' . BASE_URL . '/painel.php');
    exit;
}

$erro  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    $sql = 'SELECT u.id, u.nome, u.senha_hash, u.activo, p.nome AS perfil
            FROM utilizadores u
            JOIN perfis p ON p.id = u.perfil_id
            WHERE u.email = :email';
    $consulta = $pdo->prepare($sql);
    $consulta->execute([':email' => $email]);
    $u = $consulta->fetch();

    if ($u && (int) $u['activo'] === 1 && password_verify($senha, $u['senha_hash'])) {
        session_regenerate_id(true);
        $_SESSION['utilizador'] = [
            'id'     => (int) $u['id'],
            'nome'   => $u['nome'],
            'perfil' => $u['perfil'],
        ];
        header('Location: ' . BASE_URL . '/painel.php');
        exit;
    }

    $erro = 'Email ou palavra-passe incorrectos.';
}

// Só para a decoração do painel preto
$gavetasOcupadas  = [0, 2, 3, 6, 8, 11, 13, 14, 17, 19, 22];
$gavetasPendentes = [5, 10, 20];
?>
<!DOCTYPE html>
<html lang="pt" data-tema="claro">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar - <?= e(NOME_SISTEMA) ?></title>
    <script src="<?= BASE_URL ?>/assets/js/tema.js"></script>
    <link href="<?= BASE_URL ?>/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/vendor/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/estilo.css" rel="stylesheet">
</head>

<body>
    <div class="login-pagina">

        <div class="login-lado">
            <div>
                <div class="marca-icone"><i class="bi bi-grid"></i></div>
                <h1><?= e(NOME_SISTEMA) ?></h1>
                <p>Registo, identificação e entrega de corpos, com rastreabilidade total.</p>

                <div class="gavetas-arte" aria-hidden="true">
                    <?php for ($i = 0; $i < 24; $i++): ?>
                        <?php
                        $classe = '';
                        if (in_array($i, $gavetasOcupadas)) {
                            $classe = 'ocupada';
                        } elseif (in_array($i, $gavetasPendentes)) {
                            $classe = 'pendente';
                        }
                        if ($i === 14) {
                            $classe .= ' pisca';
                        }
                        ?>
                        <i class="<?= $classe ?>"></i>
                    <?php endfor; ?>
                </div>
            </div>
            <p>Acesso restrito ao pessoal autorizado.</p>
        </div>

        <div class="login-direita">
            <div class="seletor-tema">
                <button type="button" data-tema-set="claro" title="Tema claro"><i class="bi bi-sun"></i></button>
                <button type="button" data-tema-set="escuro" title="Tema escuro"><i class="bi bi-moon"></i></button>
            </div>

            <form class="login-form" method="post" action="login.php" autocomplete="off">
                <h2>Bem-vindo</h2>
                <div class="sub">Entre com a sua conta para continuar.</div>

                <?php if ($erro !== ''): ?>
                    <div class="alerta-erro"><i class="bi bi-exclamation-circle"></i> <?= e($erro) ?></div>
                <?php endif; ?>

                <div class="campo">
                    <label for="email">Email</label>
                    <div class="campo-caixa">
                        <i class="bi bi-envelope icone"></i>
                        <input type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus>
                    </div>
                </div>

                <div class="campo">
                    <label for="senha">Palavra-passe</label>
                    <div class="campo-caixa">
                        <i class="bi bi-lock icone"></i>
                        <input type="password" id="senha" name="senha" placeholder="A sua palavra-passe" required>
                        <button type="button" class="olho" id="olho" aria-label="Mostrar ou esconder a palavra-passe">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-laranja">Entrar</button>
                <p class="login-nota">Esqueceu a palavra-passe? Fale com o chefe da Casa Mortuária.</p>
            </form>
        </div>

    </div>
    <script src="<?= BASE_URL ?>/assets/js/login.js"></script>
</body>

</html>