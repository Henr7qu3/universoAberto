<?php
/*
 * RN08: o papel de administrador é dado fora do cadastro público, por este comando no terminal.
 * Uso: php ferramentas/promover-admin.php email@exemplo.com
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$email = strtolower(trim($argv[1] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Uso: php ferramentas/promover-admin.php email@exemplo.com\n");
    exit(1);
}

try {
    $senha = getenv('PGPASSWORD');
    $pdo = new PDO(
        sprintf('pgsql:host=%s;port=%s;dbname=%s',
            getenv('PGHOST') ?: 'localhost', getenv('PGPORT') ?: '5432', getenv('PGDATABASE') ?: 'universo_aberto'),
        getenv('PGUSER') ?: 'postgres',
        $senha === false ? null : $senha,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
} catch (PDOException $e) {
    fwrite(STDERR, "Não foi possível conectar ao banco: {$e->getMessage()}\n");
    exit(1);
}

$stmt = $pdo->prepare("UPDATE usuarios SET papel = 'admin'
                       WHERE lower(email) = ? AND situacao = 'ativa'
                       RETURNING apelido");
$stmt->execute([$email]);
$apelido = $stmt->fetchColumn();
if ($apelido === false) {
    fwrite(STDERR, "Nenhuma conta ativa com o e-mail $email.\n");
    exit(1);
}

echo "A conta de $apelido agora é administradora. Saia e entre de novo, ou recarregue a página, para ver o menu Administração.\n";
