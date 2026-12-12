<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/postagens.php';

// RF05: editar exige conta ativa e sessão. A troca de telefone não retira essa permissão.
$usuarioAtual = exigirUsuario($pdo);
$enviando = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = idPositivo($enviando ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null));
$postagem = $id === null ? null : consultarPublicacaoDoAutor($pdo, $usuarioAtual['id'], $id);
if (!$postagem) {
    paginaErro(404, 'Postagem não encontrada', 'Você só pode editar suas próprias publicações.');
}

$temas = $pdo->query('SELECT id, nome FROM temas ORDER BY nome')->fetchAll(PDO::FETCH_KEY_PAIR);
$erros = [];
$dados = $postagem;

if ($enviando) {
    exigirCsrf();
    $dados = [
        'id' => $id,
        'versao' => idPositivo($_POST['versao'] ?? null),
        'titulo' => trim(texto($_POST['titulo'] ?? '')),
        'tema_id' => texto($_POST['tema_id'] ?? ''),
        'conteudo' => str_replace(["\r\n", "\r"], "\n", texto($_POST['conteudo'] ?? '')),
    ];
    if ($dados['versao'] === null) {
        paginaErro(400, 'Envio inválido', 'Reabra a edição e tente novamente.');
    }

    // A versão pública só é substituída depois de validar todos os campos.
    $erros = validarPostagem($dados, $temas, true);
    if (!$erros) {
        if (editarPublicacao($pdo, $usuarioAtual['id'], $dados)) {
            redirecionar('post.php?id=' . $id . '&editada=1');
        }
        $erros[] = 'A postagem foi alterada em outra janela. Reabra a edição para ver a versão atual.';
        http_response_code(409);
    } else {
        http_response_code(422);
    }
}

$titulo = 'Editar postagem';
require 'includes/header.php';
?>

<section class="linha editor" aria-labelledby="titulo-editor">
    <a class="link-voltar" href="post.php?id=<?= (int) $id ?>">Voltar à postagem</a>
    <h1 id="titulo-editor">Editar postagem</h1>
    <p class="muted">A versão publicada continua no ar até você salvar as alterações.</p>

    <form method="post" class="formulario">
        <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <input type="hidden" name="versao" value="<?= escapar($dados['versao']) ?>">

        <?php if ($erros): ?>
            <ul class="erro" role="alert">
                <?php foreach ($erros as $erro): ?>
                    <li><?= escapar($erro) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <label for="titulo">Título</label>
        <input id="titulo" name="titulo" maxlength="<?= LIMITE_TITULO ?>" required value="<?= escapar($dados['titulo']) ?>">
        <label for="tema_id">Tema</label>
        <select id="tema_id" name="tema_id" required>
            <option value="">Selecione um tema</option>
            <?php foreach ($temas as $temaId => $nome): ?>
                <option value="<?= (int) $temaId ?>" <?= (string) $temaId === (string) $dados['tema_id'] ? 'selected' : '' ?>>
                    <?= escapar($nome) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label for="conteudo-post">Conteúdo</label>
        <textarea id="conteudo-post" name="conteudo" rows="11" maxlength="<?= LIMITE_CONTEUDO ?>" required><?= escapar($dados['conteudo']) ?></textarea>

        <div class="form-acoes">
            <button class="btn" type="submit">Salvar alterações</button>
            <a class="btn btn-secundario" href="post.php?id=<?= (int) $id ?>">Cancelar</a>
        </div>
    </form>
</section>

<?php require 'includes/footer.php'; ?>
