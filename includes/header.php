<?php
require_once __DIR__ . '/funcoes.php';

$paginaAtual = basename($_SERVER['SCRIPT_NAME'] ?? '');
$logado = isset($usuarioAtual);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($titulo) ? escapar($titulo) . ' | ' : '' ?>Universo Aberto</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Lora:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <a class="pular-conteudo" href="#conteudo">Pular para o conteúdo</a>
    <header class="cabecalho">
        <nav class="navbar" aria-label="Navegação principal">
            <a class="logo" href="index.php">
                <span class="logo-marca" aria-hidden="true">U</span>
                <span>Universo Aberto</span>
            </a>
            <?php if ($paginaAtual !== 'buscar.php'): ?>
                <form class="busca-topo" method="get" action="buscar.php" role="search">
                    <label class="visualmente-oculto" for="busca-topo">Pesquisar publicações</label>
                    <input id="busca-topo" name="q" type="search" maxlength="100" placeholder="Pesquisar publicações">
                    <button class="btn btn-secundario" type="submit">Buscar</button>
                </form>
            <?php endif; ?>
            <div class="menu">
                <a href="index.php" <?= $paginaAtual === 'index.php' ? 'aria-current="page"' : '' ?>>Início</a>
                <?php if ($logado): ?>
                    <?php if (($usuarioAtual['papel'] ?? '') === 'admin'): ?>
                        <a href="admin.php" <?= str_starts_with($paginaAtual, 'admin') ? 'aria-current="page"' : '' ?>>Administração</a>
                    <?php endif; ?>
                    <a href="perfil.php" <?= $paginaAtual === 'perfil.php' ? 'aria-current="page"' : '' ?>>Meu perfil</a>
                    <a class="btn" href="editor.php">Escrever</a>
                <?php else: ?>
                    <a href="login.php" <?= $paginaAtual === 'login.php' ? 'aria-current="page"' : '' ?>>Entrar</a>
                    <a class="btn" href="registro.php<?= !empty($irAoEditor) ? '?escrever=1' : '' ?>">Criar conta</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>
    <main class="container" id="conteudo">

