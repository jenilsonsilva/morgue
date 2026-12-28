<?php
require_once __DIR__ . '/config.php';

$servidor = 'localhost';
$base     = 'morgue_db';
$usuario  = 'root';
$senha    = '';

try {
    $pdo = new PDO(
        "mysql:host=$servidor;dbname=$base;charset=utf8mb4",
        $usuario,
        $senha,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $erro) {
    die('Não foi possível ligar à base de dados. Verifique se o MySQL está ligado no XAMPP.');
}
