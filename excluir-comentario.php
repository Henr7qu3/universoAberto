<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/postagens.php';
require 'includes/comentarios.php';

// RF21: a exclusão do próprio comentário exige confirmação; cancelar não altera nada.
$usuarioAtual = exigirUsuario($pdo);
$enviando = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = idPositivo($enviando ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null));
$comentario = $id === null ? null : consultarComentarioDoAutor($pdo, $usuarioAtual['id'], $id);
if (!$comentario) {
    paginaErro(404, 'Comentário não encontrado', 'Você só pode excluir seus próprios comentários.');
}

if ($enviando) {
    exigirCsrf();
    if (excluirComentario($pdo, $usuarioAtual['id'], $id)) {
        redirecionar('post.php?id=' . (int) $comentario['postagem_id'] . '&comentario=excluido#comentarios');
    }
}

$titulo = 'Excluir comentário';
require 'includes/header.php';
?>

<section class="linha painel confirmacao" aria-labelledby="titulo-confirmacao">
    <h1 id="titulo-confirmacao">Excluir comentário?</h1>
    <p>Seu comentário em <strong><?= escapar($comentario['postagem']) ?></strong> deixará de aparecer na postagem.</p>
    <blockquote class="comentario-citado"><?= nl2br(escapar(resumoPostagem($comentario['conteudo'], 280))) ?></blockquote>

    <form method="post" class="form-acoes">
        <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <button class="btn btn-perigo" type="submit">Excluir comentário</button>
        <a class="btn btn-secundario" href="post.php?id=<?= (int) $comentario['postagem_id'] ?>#comentario-<?= (int) $id ?>">Cancelar</a>
    </form>
</section>

<?php require 'includes/footer.php'; ?>
