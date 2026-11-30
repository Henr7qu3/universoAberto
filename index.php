<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/postagens.php';
require 'includes/card-post.php';

$usuarioAtual = usuarioAtual($pdo);
$postagens = consultarPublicacoes($pdo);
$destaque = array_shift($postagens);
$destinoEscrita = $usuarioAtual ? 'editor.php' : 'login.php?escrever=1';

require 'includes/header.php';
?>

<section class="linha linha-destaque" aria-labelledby="titulo-inicio">
    <div class="destaque">
        <div class="destaque-texto">
            <?php if ($destaque): ?>
                <p class="rotulo">Em destaque</p>
                <h1 id="titulo-inicio"><a href="post.php?id=<?= (int) $destaque['id'] ?>"><?= escapar($destaque['titulo']) ?></a></h1>
                <p class="resumo"><?= escapar(resumoPostagem($destaque['conteudo'], 185)) ?></p>
                <p class="metadados">
                    <span><?= escapar($destaque['autor']) ?></span>
                    <span aria-hidden="true">·</span>
                    <time datetime="<?= dataPublicacao($destaque['publicada_em'], 'Y-m-d') ?>"><?= dataPublicacao($destaque['publicada_em']) ?></time>
                    <span aria-hidden="true">·</span>
                    <span><?= escapar($destaque['tema']) ?></span>
                </p>
                <a class="btn" href="post.php?id=<?= (int) $destaque['id'] ?>">Ler postagem</a>
            <?php else: ?>
                <p class="rotulo">Blog colaborativo</p>
                <h1 id="titulo-inicio">Universo Aberto</h1>
                <p class="resumo">Ainda não há publicações. Compartilhe uma ideia, uma história ou algo que você aprendeu.</p>
                <a class="btn" href="<?= $destinoEscrita ?>">Escrever a primeira postagem</a>
            <?php endif; ?>
        </div>
        <img class="destaque-imagem" src="img/sala-de-leitura.webp" alt="" width="1200" height="800">
    </div>
</section>

<?php if ($postagens): ?>
    <section class="linha ultimas" aria-labelledby="titulo-postagens">
        <h2 id="titulo-postagens">Mais publicações</h2>
        <div class="lista-cards">
            <?php foreach ($postagens as $postagem): ?>
                <?php exibirCardPost($postagem); ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>

