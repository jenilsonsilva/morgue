<?php
require_once __DIR__ . '/includes/auth.php';

header('Location: ' . BASE_URL . (esta_logado() ? '/painel.php' : '/login.php'));
exit;
