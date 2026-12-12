<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/postagens.php';
require 'includes/comentarios.php';

$usuarioAtual = usuarioAtual($pdo);
$id = idPositivo($_GET['id'] ?? null);
$postagem = $id === null ? [] : consultarPublicacoes($pdo, $id);
if (!$postagem) {
    paginaErro(404, 'Postagem não encontrada', 'Esta postagem não está disponível para leitura.');
}

// RF07: comentar exige conta ativa e sessão (RN04), mas não telefone confirmado.
$erroComentario = null;
$textoComentario = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$usuarioAtual) {
        redirecionar('login.php');
    }
    exigirCsrf();
    $textoComentario = normalizarComentario($_POST['conteudo'] ?? '');
    $erroComentario = validarComentario($textoComentario);
    if ($erroComentario === null) {
        $comentarioId = criarComentario($pdo, $usuarioAtual['id'], $id, $textoComentario);
        if ($comentarioId === null) {
            paginaErro(404, 'Postagem não encontrada', 'Esta postagem não está mais disponível para comentários.');
        }
        redirecionar('post.php?id=' . $id . '&comentario=publicado#comentario-' . $comentarioId);
    }
    http_response_code(422);
}

$comentarios = consultarComentarios($pdo, $id);
$avisosComentario = [
    'publicado' => 'Comentário publicado.',
    'editado' => 'Comentário atualizado.',
    'excluido' => 'Comentário excluído.',
    'removido' => 'Comentário removido pela moderação.',
];
$avisoComentario = $avisosComentario[texto($_GET['comentario'] ?? '')] ?? null;
$ehAutor = $usuarioAtual && (int) $usuarioAtual['id'] === (int) $postagem['autor_id'];
$moderador = ehAdministrador($usuarioAtual);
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
        <p><a class="tema" href="buscar.php?tema=<?= escapar(urlencode($postagem['tema_slug'])) ?>"><?= escapar($postagem['tema']) ?></a></p>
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
        <?php elseif ($moderador): ?>
            <div class="acoes-autor">
                <a class="btn btn-secundario btn-perigo-contorno" href="moderar-postagem.php?id=<?= (int) $postagem['id'] ?>">Remover (moderação)</a>
            </div>
        <?php endif; ?>
    </header>
    <div class="artigo-texto">
        <?php foreach ($paragrafos as $paragrafo): ?>
            <p><?= nl2br(escapar($paragrafo)) ?></p>
        <?php endforeach; ?>
    </div>
</article>

<section class="linha comentarios" id="comentarios" aria-labelledby="titulo-comentarios">
    <h2 id="titulo-comentarios">Comentários (<?= count($comentarios) ?>)</h2>

    <?php if ($avisoComentario): ?>
        <p class="sucesso" role="status"><?= escapar($avisoComentario) ?></p>
    <?php endif; ?>

    <?php if (!$comentarios): ?>
        <p class="muted">Ainda não há comentários.</p>
    <?php else: ?>
        <ol class="lista-comentarios">
            <?php foreach ($comentarios as $comentario): ?>
                <li class="comentario" id="comentario-<?= (int) $comentario['id'] ?>">
                    <p class="metadados">
                        <strong><?= escapar($comentario['autor']) ?></strong>
                        <span aria-hidden="true">·</span>
                        <time datetime="<?= dataPublicacao($comentario['criado_em'], 'Y-m-d\TH:i') ?>"><?= dataPublicacao($comentario['criado_em'], 'd/m/Y, H:i') ?></time>
                        <?php if ($comentario['editado']): ?>
                            <span aria-hidden="true">·</span>
                            <span>editado</span>
                        <?php endif; ?>
                    </p>
                    <p class="comentario-texto"><?= nl2br(escapar($comentario['conteudo'])) ?></p>
                    <?php if ($usuarioAtual && (int) $usuarioAtual['id'] === (int) $comentario['autor_id']): ?>
                        <p class="acoes-lista">
                            <a href="editar-comentario.php?id=<?= (int) $comentario['id'] ?>">Editar<span class="visualmente-oculto"> comentário</span></a>
                            <a class="link-perigo" href="excluir-comentario.php?id=<?= (int) $comentario['id'] ?>">Excluir<span class="visualmente-oculto"> comentário</span></a>
                        </p>
                    <?php elseif ($moderador): ?>
                        <p class="acoes-lista">
                            <a class="link-perigo" href="moderar-comentario.php?id=<?= (int) $comentario['id'] ?>">Remover<span class="visualmente-oculto"> comentário de <?= escapar($comentario['autor']) ?></span> (moderação)</a>
                        </p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>

    <?php if ($usuarioAtual): ?>
        <form method="post" action="post.php?id=<?= (int) $id ?>#comentarios" class="formulario form-comentario">
            <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
            <?php if ($erroComentario): ?>
                <p class="erro" role="alert"><?= escapar($erroComentario) ?></p>
            <?php endif; ?>
            <label for="conteudo-comentario">Seu comentário</label>
            <textarea id="conteudo-comentario" name="conteudo" rows="4" maxlength="<?= LIMITE_COMENTARIO ?>" required><?= escapar($textoComentario) ?></textarea>
            <div class="form-acoes">
                <button class="btn" type="submit">Comentar</button>
            </div>
        </form>
    <?php else: ?>
        <p class="muted aviso-comentario"><a href="login.php">Entre na sua conta</a> para comentar.</p>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>

