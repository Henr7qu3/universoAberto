<?php
require 'includes/conexao.php';
require 'includes/auth.php';

$irAoEditor = ($_GET['escrever'] ?? '') === '1';
if (usuarioAtual($pdo)) {
    redirecionar($irAoEditor ? 'editor.php' : 'perfil.php');
}

$nome = $apelido = $email = '';
$erros = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $nome = trim(texto($_POST['nome'] ?? ''));
    $apelido = trim(texto($_POST['apelido'] ?? ''));
    $email = strtolower(trim(texto($_POST['email'] ?? '')));
    $senha = isset($_POST['senha']) && is_string($_POST['senha']) ? $_POST['senha'] : '';

    if ($nome === '' || mb_strlen($nome) > 100) {
        $erros[] = 'Informe um nome de até 100 caracteres.';
    }
    if ($apelido === '' || mb_strlen($apelido) > 30) {
        $erros[] = 'Informe um apelido de até 30 caracteres.';
    }
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido.';
    }
    if (!mb_check_encoding($senha, 'UTF-8') || str_contains($senha, "\0")
        || mb_strlen($senha) < 8 || strlen($senha) > 72) {
        $erros[] = 'Use uma senha com pelo menos 8 caracteres e no máximo 72 bytes.';
    }

    if (!$erros) {
        $stmt = $pdo->prepare("INSERT INTO usuarios (nome, apelido, email, senha_hash, papel)
                               VALUES (?, ?, ?, ?, 'usuario') ON CONFLICT DO NOTHING RETURNING id");
        $stmt->execute([$nome, $apelido, $email, password_hash($senha, PASSWORD_DEFAULT)]);
        if ($stmt->fetchColumn()) {
            redirecionar('login.php?cadastro=1' . ($irAoEditor ? '&escrever=1' : ''));
        }

        $stmt = $pdo->prepare('SELECT 1 FROM usuarios WHERE lower(email) = ?');
        $stmt->execute([$email]);
        $erros[] = $stmt->fetchColumn() ? 'Esse e-mail já está cadastrado.' : 'Esse apelido já está em uso.';
    }
}

$titulo = 'Criar conta';
require 'includes/header.php';
?>

<section class="linha painel painel-conta">
    <h1>Criar conta</h1>
    <?php if ($erros): ?>
        <ul class="erro" role="alert">
            <?php foreach ($erros as $erro): ?>
                <li><?= escapar($erro) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" class="formulario">
        <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
        <label for="nome">Nome</label>
        <input id="nome" name="nome" autocomplete="name" maxlength="100" required value="<?= escapar($nome) ?>">
        <label for="apelido">Apelido <span>Nome exibido nas publicações</span></label>
        <input id="apelido" name="apelido" autocomplete="nickname" maxlength="30" required value="<?= escapar($apelido) ?>">
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required value="<?= escapar($email) ?>">
        <label for="senha">Senha <span>Pelo menos 8 caracteres</span></label>
        <input id="senha" name="senha" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
        <button type="submit" class="btn">Criar conta</button>
    </form>

    <p class="painel-link">Já tem conta? <a href="login.php<?= $irAoEditor ? '?escrever=1' : '' ?>">Entre</a>.</p>
</section>

<?php require 'includes/footer.php'; ?>

