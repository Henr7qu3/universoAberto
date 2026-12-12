<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/postagens.php';

$enviando = $_SERVER['REQUEST_METHOD'] === 'POST';
$ajax = $enviando && str_contains(texto($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
$id = idPositivo($enviando ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null));
$usuarioAtual = usuarioAtual($pdo);

function responderEditor(int $codigo, array $resposta): never
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($resposta, JSON_THROW_ON_ERROR);
    exit;
}

if (!$usuarioAtual) {
    if ($ajax) {
        responderEditor(401, ['erros' => ['Sua sessão expirou. Entre novamente para continuar.']]);
    }
    redirecionar('login.php?escrever=1');
}
if (!telefoneVerificado($usuarioAtual)) {
    if ($ajax) {
        responderEditor(403, ['erros' => ['Confirme seu telefone antes de salvar ou publicar.']]);
    }
    redirecionar('telefone.php' . ($id === null ? '' : '?id=' . $id));
}

$temas = $pdo->query('SELECT id, nome FROM temas ORDER BY nome')->fetchAll(PDO::FETCH_KEY_PAIR);
$erros = [];
$dados = [
    'id' => $id,
    'versao' => null,
    'chave_rascunho' => '',
    'titulo' => '',
    'tema_id' => '',
    'conteudo' => '',
];

if ($enviando) {
    if (!csrfValido()) {
        if ($ajax) {
            responderEditor(403, ['erros' => ['Envio expirado. Reabra o editor e tente novamente.']]);
        }
        exigirCsrf();
    }

    $acao = texto($_POST['acao'] ?? '');
    $dados['versao'] = idPositivo($_POST['versao'] ?? null);
    $dados['chave_rascunho'] = texto($_POST['chave_rascunho'] ?? '');
    $dados['titulo'] = trim(texto($_POST['titulo'] ?? ''));
    $dados['tema_id'] = texto($_POST['tema_id'] ?? '');
    $dados['conteudo'] = str_replace(["\r\n", "\r"], "\n", texto($_POST['conteudo'] ?? ''));

    if (!in_array($acao, ['salvar', 'publicar'], true)
        || ($id !== null && $dados['versao'] === null)
        || ($id === null && !preg_match('/^[a-f0-9]{32}$/D', $dados['chave_rascunho']))) {
        if ($ajax) {
            responderEditor(400, ['erros' => ['Reabra o editor e tente novamente.']]);
        }
        paginaErro(400, 'Envio inválido', 'Reabra o editor e tente novamente.');
    }

    $publicar = $acao === 'publicar';
    $erros = validarPostagem($dados, $temas, $publicar);
    $codigo = 422;
    if (!$erros) {
        $postagem = gravarPostagem($pdo, $usuarioAtual['id'], $dados, $publicar);
        if ($postagem) {
            $id = (int) $postagem['id'];
            $url = ($publicar ? 'post.php?id=' : 'editor.php?id=') . $id;
            if ($ajax) {
                responderEditor(200, ['id' => $id, 'versao' => (int) $postagem['versao'], 'url' => $url]);
            }
            redirecionar($url);
        }

        $codigo = 409;
        $erros[] = 'O rascunho mudou ou deixou de estar disponível. Abra a versão atual em Meu perfil.';
    }

    if ($ajax) {
        responderEditor($codigo, ['erros' => $erros]);
    }
    http_response_code($codigo);
} elseif (isset($_GET['id'])) {
    $rascunho = $id === null ? null : consultarRascunho($pdo, $usuarioAtual['id'], $id);
    if (!$rascunho) {
        paginaErro(404, 'Rascunho não encontrado', 'Você pode abrir seus rascunhos no perfil.');
    }

    $dados = $rascunho + $dados;
} else {
    $dados['chave_rascunho'] = bin2hex(random_bytes(16));
}

$titulo = $id === null ? 'Nova postagem' : 'Editar rascunho';
require 'includes/header.php';
?>

<section class="linha editor" aria-labelledby="titulo-editor">
    <a class="link-voltar" href="perfil.php">Voltar ao perfil</a>
    <h1 id="titulo-editor"><?= escapar($titulo) ?></h1>
    <p class="muted">O rascunho fica privado até você publicar.</p>

    <form id="form-editor" method="post" class="formulario"
          aria-describedby="estado-rascunho">
        <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
        <input type="hidden" name="id" value="<?= escapar($dados['id']) ?>">
        <input type="hidden" name="versao" value="<?= escapar($dados['versao']) ?>">
        <input type="hidden" name="chave_rascunho" value="<?= escapar($dados['chave_rascunho']) ?>">

        <ul id="erros-editor" class="erro" role="alert" <?= $erros ? '' : 'hidden' ?>>
            <?php foreach ($erros as $erro): ?>
                <li><?= escapar($erro) ?></li>
            <?php endforeach; ?>
        </ul>

        <label for="titulo">Título</label>
        <input id="titulo" name="titulo" maxlength="<?= LIMITE_TITULO ?>" value="<?= escapar($dados['titulo']) ?>">
        <label for="tema_id">Tema</label>
        <select id="tema_id" name="tema_id">
            <option value="">Selecione um tema</option>
            <?php foreach ($temas as $temaId => $nome): ?>
                <option value="<?= (int) $temaId ?>" <?= (string) $temaId === (string) $dados['tema_id'] ? 'selected' : '' ?>>
                    <?= escapar($nome) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label for="conteudo-post">Conteúdo</label>
        <textarea id="conteudo-post" name="conteudo" rows="11" maxlength="<?= LIMITE_CONTEUDO ?>"
                  placeholder="Escreva sua postagem aqui."><?= escapar($dados['conteudo']) ?></textarea>

        <div class="form-acoes">
            <button class="btn btn-secundario" type="submit" name="acao" value="salvar">Salvar rascunho</button>
            <button class="btn" type="submit" name="acao" value="publicar">Publicar</button>
        </div>
        <p id="estado-rascunho" class="metadados" role="status">
            <?php if ($erros): ?>
                Alterações pendentes.
            <?php else: ?>
                <?= $id !== null ? 'Rascunho salvo.' : 'Nenhum rascunho salvo ainda.' ?>
            <?php endif; ?>
        </p>
        <noscript><p class="muted">Use o botão Salvar rascunho para guardar suas alterações.</p></noscript>
    </form>
</section>
<script src="js/editor.js" defer></script>

<?php require 'includes/footer.php'; ?>

