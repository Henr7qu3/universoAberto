<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/postagens.php';

// RF06: o autor confirma a exclusão em uma página própria; cancelar não altera nada.
$usuarioAtual = exigirUsuario($pdo);
$enviando = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = idPositivo($enviando ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null));

if ($enviando) {
    exigirCsrf();
    if ($id !== null && excluirPublicacao($pdo, $usuarioAtual['id'], $id)) {
        redirecionar('perfil.php?excluida=1');
    }
}

$postagem = $id === null ? null : consultarPublicacaoDoAutor($pdo, $usuarioAtual['id'], $id);
if (!$postagem) {
    paginaErro(404, 'Postagem não encontrada', 'Você só pode excluir suas próprias publicações.');
}

$titulo = 'Excluir postagem';
require 'includes/header.php';
?>

<section class="linha painel confirmacao" aria-labelledby="titulo-confirmacao">
    <h1 id="titulo-confirmacao">Excluir postagem?</h1>
    <p>A postagem <strong><?= escapar($postagem['titulo']) ?></strong> deixará de aparecer no blog, junto com os comentários. Você não poderá recuperá-la pelo site.</p>

    <form method="post" class="form-acoes">
        <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <button class="btn btn-perigo" type="submit">Excluir postagem</button>
        <a class="btn btn-secundario" href="post.php?id=<?= (int) $id ?>">Cancelar</a>
    </form>
</section>

<?php require 'includes/footer.php'; ?>
