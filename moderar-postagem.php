<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/postagens.php';
require 'includes/pesquisa.php';
require 'includes/administracao.php';

// RF18: o administrador remove uma postagem de qualquer autor, com confirmação e motivo.
// Ele não edita o texto de terceiros (RN07): só pode tirá-lo do ar.
$usuarioAtual = exigirAdministrador($pdo);
$enviando = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = idPositivo($enviando ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null));
$postagem = $id === null ? [] : consultarPublicacoes($pdo, $id);
if (!$postagem) {
    paginaErro(404, 'Postagem não encontrada', 'Ela não está publicada ou já foi removida.');
}

$erro = null;
$motivo = '';
if ($enviando) {
    exigirCsrf();
    $motivo = trim(str_replace(["\r\n", "\r"], "\n", texto($_POST['motivo'] ?? '')));
    $erro = moderarConteudo($pdo, $usuarioAtual['id'], 'postagem', $id, $motivo);
    if ($erro === null) {
        redirecionar('admin.php?removida=postagem');
    }
    http_response_code(422);
}

$titulo = 'Remover postagem';
require 'includes/header.php';
?>

<section class="linha painel confirmacao" aria-labelledby="titulo-confirmacao">
    <h1 id="titulo-confirmacao">Remover postagem?</h1>
    <p>
        A postagem <strong><?= escapar($postagem['titulo']) ?></strong>, de <?= escapar($postagem['autor']) ?>,
        sairá do blog junto com os comentários. A ação fica registrada com o seu nome e o motivo.
    </p>
    <blockquote class="comentario-citado"><?= escapar(resumoPostagem($postagem['conteudo'], 220)) ?></blockquote>

    <form method="post" class="formulario">
        <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <?php if ($erro): ?>
            <p class="erro" role="alert"><?= escapar($erro) ?></p>
        <?php endif; ?>
        <label for="motivo">Motivo <span>(fica registrado)</span></label>
        <textarea id="motivo" name="motivo" rows="3" maxlength="<?= LIMITE_MOTIVO ?>" required><?= escapar($motivo) ?></textarea>
        <div class="form-acoes">
            <button class="btn btn-perigo" type="submit">Remover postagem</button>
            <a class="btn btn-secundario" href="post.php?id=<?= (int) $id ?>">Cancelar</a>
        </div>
    </form>
</section>

<?php require 'includes/footer.php'; ?>
