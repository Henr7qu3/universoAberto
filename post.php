<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/postagens.php';

$usuarioAtual = usuarioAtual($pdo);
$id = idPositivo($_GET['id'] ?? null);
$postagem = $id === null ? [] : consultarPublicacoes($pdo, $id);
if (!$postagem) {
    paginaErro(404, 'Postagem não encontrada', 'Esta postagem não está disponível para leitura.');
}

$ehAutor = $usuarioAtual && (int) $usuarioAtual['id'] === (int) $postagem['autor_id'];
$titulo = $postagem['titulo'];
$paragrafos = preg_split('/\R\h*\R(?:\h*\R)*/u', trim($postagem['conteudo']));
require 'includes/header.php';
?>

<article class="linha artigo">
    <a class="link-voltar" href="index.php">Voltar às publicações</a>
    <?php if ($ehAutor && isset($_GET['editada'])): ?>
        <p class="sucesso" role="status">Alterações publicadas.</p>
    <?php endif; ?>
    <header class="artigo-cabecalho">
        <p><span class="tema"><?= escapar($postagem['tema']) ?></span></p>
        <h1><?= escapar($postagem['titulo']) ?></h1>
        <p class="metadados">
            <span>Por <?= escapar($postagem['autor']) ?></span>
            <span aria-hidden="true">·</span>
            <time datetime="<?= dataPublicacao($postagem['publicada_em'], 'Y-m-d') ?>"><?= dataPublicacao($postagem['publicada_em']) ?></time>
        </p>
        <?php if ($ehAutor): ?>
            <div class="acoes-autor">
                <a class="btn btn-secundario" href="editar.php?id=<?= (int) $postagem['id'] ?>">Editar</a>
                <a class="btn btn-secundario btn-perigo-contorno" href="excluir.php?id=<?= (int) $postagem['id'] ?>">Excluir</a>
            </div>
        <?php endif; ?>
    </header>
    <div class="artigo-texto">
        <?php foreach ($paragrafos as $paragrafo): ?>
            <p><?= nl2br(escapar($paragrafo)) ?></p>
        <?php endforeach; ?>
    </div>
</article>

<?php require 'includes/footer.php'; ?>

