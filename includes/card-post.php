<?php
require_once __DIR__ . '/funcoes.php';

function exibirCardPost(array $postagem): void
{
    ?>
    <article class="card-post">
        <span class="tema"><?= escapar($postagem['tema']) ?></span>
        <h3><a href="post.php?id=<?= (int) $postagem['id'] ?>"><?= escapar($postagem['titulo']) ?></a></h3>
        <p class="resumo"><?= escapar(resumoPostagem($postagem['conteudo'])) ?></p>
        <p class="metadados">
            <span><?= escapar($postagem['autor']) ?></span>
            <span aria-hidden="true">·</span>
            <time datetime="<?= dataPublicacao($postagem['publicada_em'], 'Y-m-d') ?>"><?= dataPublicacao($postagem['publicada_em']) ?></time>
        </p>
    </article>
    <?php
}

