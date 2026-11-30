<?php
require 'includes/conexao.php';
require 'includes/auth.php';

$irAoEditor = ($_GET['escrever'] ?? '') === '1';
$destino = $irAoEditor ? 'editor.php' : 'index.php';
if (usuarioAtual($pdo)) {
    redirecionar($irAoEditor ? 'editor.php' : 'perfil.php');
}

$erro = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $email = strtolower(trim(texto($_POST['email'] ?? '')));
    $senha = isset($_POST['senha']) && is_string($_POST['senha']) ? $_POST['senha'] : '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $senha === '') {
        $erro = 'Informe seu e-mail e sua senha.';
    } else {
        $id = autenticar($pdo, $email, $senha);
        if ($id !== null) {
            session_regenerate_id(true);
            $_SESSION = ['usuario_id' => $id];
            redirecionar($destino);
        }
        $erro = 'Não foi possível entrar. Confira suas credenciais. Após cinco tentativas incorretas, aguarde 10 minutos.';
    }
}

$titulo = 'Entrar';
require 'includes/header.php';
?>

<section class="linha painel painel-conta">
    <h1>Entrar</h1>
    <?php if (isset($_GET['cadastro'])): ?>
        <p class="sucesso" role="status">Conta criada. Entre para continuar.</p>
    <?php endif; ?>
    <?php if ($erro): ?>
        <p class="erro" role="alert"><?= escapar($erro) ?></p>
    <?php endif; ?>

    <form method="post" class="formulario">
        <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required value="<?= escapar($email) ?>">
        <label for="senha">Senha</label>
        <input id="senha" name="senha" type="password" autocomplete="current-password" required>
        <button type="submit" class="btn">Entrar</button>
    </form>

    <p class="painel-link">Ainda não tem conta? <a href="registro.php<?= $irAoEditor ? '?escrever=1' : '' ?>">Cadastre-se</a>.</p>
</section>

<?php require 'includes/footer.php'; ?>

