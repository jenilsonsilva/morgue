<?php
require_once __DIR__ . '/../config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function esta_logado(): bool
{
    return isset($_SESSION['utilizador']);
}

function exigir_login(): void
{
    if (!esta_logado()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function exigir_perfil(array $perfisPermitidos): void
{
    exigir_login();
    if (!in_array($_SESSION['utilizador']['perfil'], $perfisPermitidos, true)) {
        $_SESSION['aviso'] = 'Não tem permissão para aceder a essa página.';
        header('Location: ' . BASE_URL . '/painel.php');
        exit;
    }
}
