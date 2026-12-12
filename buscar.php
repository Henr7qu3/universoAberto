<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/postagens.php';
require 'includes/card-post.php';
require 'includes/pesquisa.php';

// RF10 e RF11: pesquisa pública por palavra-chave, combinável com um tema.
$usuarioAtual = usuarioAtual($pdo);
$busca = mb_substr(trim(texto($_GET['q'] ?? '')), 0, LIMITE_BUSCA);
$termos = termosDaBusca($busca);

$temas = consultarTemas($pdo);
$slugTema = texto($_GET['tema'] ?? '');
$temaEscolhido = null;
foreach ($temas as $tema) {
    if ($tema['slug'] === $slugTema) {
        $temaEscolhido = $tema;
    }
}

$pesquisou = $termos || $temaEscolhido;
$resultados = $pesquisou ? pesquisarPublicacoes($pdo, $termos, $temaEscolhido ? (int) $temaEscolhido['id'] : null) : [];

$descricao = [];
if ($termos) {
    $descricao[] = 'para “' . $busca . '”';
}
if ($temaEscolhido) {
    $descricao[] = 'em ' . $temaEscolhido['nome'];
}
$descricao = implode(' ', $descricao);

$titulo = $pesquisou ? 'Pesquisa ' . $descricao : 'Pesquisar';
require 'includes/header.php';
?>

<section class="linha pesquisa" aria-labelledby="titulo-pesquisa">
    <h1 id="titulo-pesquisa">Pesquisar publicações</h1>

    <form class="form-pesquisa" method="get" action="buscar.php" role="search">
        <div class="campo-pesquisa">
            <label for="q">Palavras-chave</label>
            <input id="q" name="q" type="search" maxlength="<?= LIMITE_BUSCA ?>" value="<?= escapar($busca) ?>"
                   placeholder="Ex.: caderno, cidade, atenção">
        </div>
        <div class="campo-tema">
            <label for="tema">Tema</label>
            <select id="tema" name="tema">
                <option value="">Todos os temas</option>
                <?php foreach ($temas as $tema): ?>
                    <option value="<?= escapar($tema['slug']) ?>" <?= $temaEscolhido && $tema['slug'] === $temaEscolhido['slug'] ? 'selected' : '' ?>>
                        <?= escapar($tema['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn" type="submit">Pesquisar</button>
    </form>

    <nav class="temas-rapidos" aria-label="Temas">
        <?php foreach ($temas as $tema): ?>
            <?php $ativo = $temaEscolhido && $tema['slug'] === $temaEscolhido['slug']; ?>
            <a class="tema" href="buscar.php?<?= escapar(http_build_query(array_filter(['q' => $busca, 'tema' => $tema['slug']]))) ?>"
               <?= $ativo ? 'aria-current="true"' : '' ?>><?= escapar($tema['nome']) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$pesquisou): ?>
        <p class="muted resultado-resumo">Digite uma ou mais palavras, escolha um tema ou combine os dois.</p>
    <?php elseif (!$resultados): ?>
        <div class="estado-vazio resultado-resumo" role="status">
            <h2>Nenhuma postagem encontrada</h2>
            <p class="muted">Não há publicações <?= escapar($descricao) ?>. Tente outras palavras ou outro tema.</p>
        </div>
    <?php else: ?>
        <p class="resultado-resumo" role="status">
            <?= count($resultados) === 1 ? '1 publicação encontrada' : count($resultados) . ' publicações encontradas' ?>
            <?= escapar($descricao) ?>.
            <?php if (count($resultados) === MAXIMO_RESULTADOS): ?>
                Mostrando as <?= MAXIMO_RESULTADOS ?> mais recentes.
            <?php endif; ?>
        </p>
        <div class="lista-cards">
            <?php foreach ($resultados as $postagem): ?>
                <?php exibirCardPost($postagem); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
