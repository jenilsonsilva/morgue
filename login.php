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
?>
<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar - <?= e(NOME_SISTEMA) ?></title>
    <link href="<?= BASE_URL ?>/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/vendor/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/estilo.css" rel="stylesheet">
</head>

<body>
    <div class="login-pagina">

        <div class="login-lado">
            <h1><?= e(NOME_SISTEMA) ?></h1>
            <p>Sistema de gestão de morgue. Acesso restrito ao pessoal autorizado.</p>
        </div>

        <div class="login-form">
            <form method="post" action="login.php" autocomplete="off">
                <h2 class="h5 mb-3">Entrar</h2>

                <?php if ($erro !== ''): ?>
                    <div class="alert alert-danger py-2"><?= e($erro) ?></div>
                <?php endif; ?>

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email"
                        value="<?= e($email) ?>" required autofocus>
                </div>

                <div class="mb-3">
                    <label for="senha" class="form-label">Palavra-passe</label>
                    <input type="password" class="form-control" id="senha" name="senha" required>
                </div>

                <button type="submit" class="btn btn-primary w-100">Entrar</button>
                <p class="small text-muted mt-3 mb-0">
                    Esqueceu a palavra-passe? Fale com o chefe da Casa Mortuária.
                </p>
            </form>
        </div>

    </div>
</body>

</html>