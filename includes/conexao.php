<?php
require_once __DIR__ . '/funcoes.php';

$host = getenv('PGHOST') ?: 'localhost';
$porta = getenv('PGPORT') ?: '5432';
$banco = getenv('PGDATABASE') ?: 'universo_aberto';
$usuario = getenv('PGUSER') ?: 'postgres';
$senha = getenv('PGPASSWORD');

try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$porta;dbname=$banco",
        $usuario,
        $senha === false ? null : $senha,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log('Universo Aberto: falha de conexão (' . $e->getCode() . ').');
    paginaErro(503, 'Serviço temporariamente indisponível', 'Tente novamente em alguns instantes.');
}

