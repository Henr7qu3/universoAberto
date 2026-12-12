<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/postagens.php';
require 'includes/pesquisa.php';
require 'includes/administracao.php';

// RF18: o administrador remove um comentário de qualquer autor, com confirmação e motivo.
$usuarioAtual = exigirAdministrador($pdo);
$enviando = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = idPositivo($enviando ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null));
$comentario = $id === null ? null : consultarComentarioParaModeracao($pdo, $id);
if (!$comentario) {
    paginaErro(404, 'Comentário não encontrado', 'Ele não está disponível ou já foi removido.');
}

$erro = null;
$motivo = '';
if ($enviando) {
    exigirCsrf();
    $motivo = trim(str_replace(["\r\n", "\r"], "\n", texto($_POST['motivo'] ?? '')));
    $erro = moderarConteudo($pdo, $usuarioAtual['id'], 'comentario', $id, $motivo);
    if ($erro === null) {
        redirecionar('post.php?id=' . (int) $comentario['postagem_id'] . '&comentario=removido#comentarios');
    }
    http_response_code(422);
}

$voltar = 'post.php?id=' . (int) $comentario['postagem_id'] . '#comentario-' . (int) $id;
$titulo = 'Remover comentário';
require 'includes/header.php';
?>

<section class="linha painel confirmacao" aria-labelledby="titulo-confirmacao">
    <h1 id="titulo-confirmacao">Remover comentário?</h1>
    <p>
        O comentário de <strong><?= escapar($comentario['autor']) ?></strong> em
        <strong><?= escapar($comentario['postagem']) ?></strong> deixará de aparecer.
        A ação fica registrada com o seu nome e o motivo.
    </p>
    <blockquote class="comentario-citado"><?= escapar(resumoPostagem($comentario['conteudo'], 280)) ?></blockquote>

    <form method="post" class="formulario">
        <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <?php if ($erro): ?>
            <p class="erro" role="alert"><?= escapar($erro) ?></p>
        <?php endif; ?>
        <label for="motivo">Motivo <span>(fica registrado)</span></label>
        <textarea id="motivo" name="motivo" rows="3" maxlength="<?= LIMITE_MOTIVO ?>" required><?= escapar($motivo) ?></textarea>
        <div class="form-acoes">
            <button class="btn btn-perigo" type="submit">Remover comentário</button>
            <a class="btn btn-secundario" href="<?= escapar($voltar) ?>">Cancelar</a>
        </div>
    </form>
</section>

<?php require 'includes/footer.php'; ?>
