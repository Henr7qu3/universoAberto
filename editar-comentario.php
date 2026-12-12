<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/postagens.php';
require 'includes/comentarios.php';

// RF21: o autor edita o próprio comentário; o texto continua obrigatório.
$usuarioAtual = exigirUsuario($pdo);
$enviando = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = idPositivo($enviando ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null));
$comentario = $id === null ? null : consultarComentarioDoAutor($pdo, $usuarioAtual['id'], $id);
if (!$comentario) {
    paginaErro(404, 'Comentário não encontrado', 'Você só pode editar seus próprios comentários.');
}

$erro = null;
$conteudo = $comentario['conteudo'];
if ($enviando) {
    exigirCsrf();
    $conteudo = normalizarComentario($_POST['conteudo'] ?? '');
    $erro = validarComentario($conteudo);
    if ($erro === null && editarComentario($pdo, $usuarioAtual['id'], $id, $conteudo)) {
        redirecionar('post.php?id=' . (int) $comentario['postagem_id'] . '&comentario=editado#comentario-' . $id);
    }
    $erro ??= 'O comentário deixou de estar disponível.';
    http_response_code(422);
}

$voltar = 'post.php?id=' . (int) $comentario['postagem_id'] . '#comentario-' . $id;
$titulo = 'Editar comentário';
require 'includes/header.php';
?>

<section class="linha editor" aria-labelledby="titulo-editor">
    <a class="link-voltar" href="<?= escapar($voltar) ?>">Voltar à postagem</a>
    <h1 id="titulo-editor">Editar comentário</h1>
    <p class="muted">Em <?= escapar($comentario['postagem']) ?></p>

    <form method="post" class="formulario">
        <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <?php if ($erro): ?>
            <p class="erro" role="alert"><?= escapar($erro) ?></p>
        <?php endif; ?>
        <label for="conteudo-comentario">Comentário</label>
        <textarea id="conteudo-comentario" name="conteudo" rows="5" maxlength="<?= LIMITE_COMENTARIO ?>" required><?= escapar($conteudo) ?></textarea>
        <div class="form-acoes">
            <button class="btn" type="submit">Salvar comentário</button>
            <a class="btn btn-secundario" href="<?= escapar($voltar) ?>">Cancelar</a>
        </div>
    </form>
</section>

<?php require 'includes/footer.php'; ?>
