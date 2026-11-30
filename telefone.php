<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/postagens.php';

$usuarioAtual = exigirUsuario($pdo, true);
$id = idPositivo($_GET['id'] ?? null);
$destino = $id === null ? 'editor.php' : 'editor.php?id=' . $id;
if (temTelefone($usuarioAtual)) {
    redirecionar($destino);
}

$telefone = '';
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $telefone = trim(texto($_POST['telefone'] ?? ''));
    $digitos = preg_replace('/\D/', '', $telefone);
    if (!preg_match('/^\+?[0-9(). -]+$/D', $telefone) || strlen($digitos) < 7 || strlen($digitos) > 15) {
        $erro = 'Informe um telefone com 7 a 15 dígitos.';
    } else {
        $numero = str_starts_with($telefone, '+') ? '+' . $digitos : $digitos;
        $stmt = $pdo->prepare("UPDATE usuarios SET telefone = ?
            WHERE id = ? AND situacao = 'ativa' AND nullif(btrim(telefone), '') IS NULL");
        $stmt->execute([$numero, $usuarioAtual['id']]);
        redirecionar($destino);
    }
}

$titulo = 'Informar telefone';
require 'includes/header.php';
?>

<section class="linha painel painel-conta">
    <h1>Informe seu telefone</h1>
    <p class="muted">Você pode começar a escrever assim que salvar o número. Seu telefone fica privado.</p>
    <?php if ($erro): ?>
        <p class="erro" role="alert"><?= escapar($erro) ?></p>
    <?php endif; ?>

    <form method="post" class="formulario">
        <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
        <label for="telefone">Telefone</label>
        <input id="telefone" name="telefone" type="tel" autocomplete="tel" maxlength="35"
               placeholder="(00) 00000-0000" required value="<?= escapar($telefone) ?>">
        <button type="submit" class="btn">Salvar e continuar</button>
    </form>
</section>

<?php require 'includes/footer.php'; ?>

