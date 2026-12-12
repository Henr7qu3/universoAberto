<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/pesquisa.php';
require 'includes/administracao.php';

// RF17 e RF20: só administradores consultam as contas e o registro de ações.
$usuarioAtual = exigirAdministrador($pdo);

$busca = mb_substr(trim(texto($_GET['q'] ?? '')), 0, 100);
$situacao = texto($_GET['situacao'] ?? '');
$contas = listarContas($pdo, $busca, $situacao);
$eventos = listarEventos($pdo, limite: 15);
$situacoes = ['' => 'Todas', 'ativa' => 'Ativas', 'bloqueada' => 'Bloqueadas', 'excluida' => 'Excluídas'];

$titulo = 'Administração';
require 'includes/header.php';
?>

<section class="linha admin" aria-labelledby="titulo-admin">
    <h1 id="titulo-admin">Administração</h1>
    <p class="muted">Consulte as contas do blog e acompanhe as ações administrativas.</p>
    <?php if (isset($_GET['removida'])): ?>
        <p class="sucesso" role="status">Postagem removida. A ação aparece em Ações recentes.</p>
    <?php endif; ?>

    <section class="lista-perfil" aria-labelledby="titulo-contas">
        <h2 id="titulo-contas">Contas</h2>
        <form class="form-pesquisa" method="get" action="admin.php">
            <div>
                <label for="q">Nome, apelido ou e-mail</label>
                <input id="q" name="q" type="search" maxlength="100" value="<?= escapar($busca) ?>">
            </div>
            <div>
                <label for="situacao">Situação</label>
                <select id="situacao" name="situacao">
                    <?php foreach ($situacoes as $valor => $rotulo): ?>
                        <option value="<?= $valor ?>" <?= $valor === $situacao ? 'selected' : '' ?>><?= $rotulo ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn" type="submit">Filtrar</button>
        </form>

        <?php if (!$contas): ?>
            <p class="muted">Nenhuma conta encontrada com esses filtros.</p>
        <?php else: ?>
            <ul class="lista-contas">
                <?php foreach ($contas as $conta): ?>
                    <li>
                        <div>
                            <a href="admin-conta.php?id=<?= (int) $conta['id'] ?>"><strong><?= escapar($conta['apelido']) ?></strong></a>
                            <span class="muted"><?= escapar($conta['nome']) ?> · <?= escapar($conta['email']) ?></span>
                        </div>
                        <div class="etiquetas">
                            <?php if ($conta['papel'] === 'admin'): ?>
                                <span class="etiqueta">Administrador</span>
                            <?php endif; ?>
                            <span class="etiqueta etiqueta-<?= escapar($conta['situacao']) ?>"><?= escapar(rotuloSituacao($conta['situacao'])) ?></span>
                            <span class="metadados"><?= (int) $conta['publicacoes'] === 1 ? '1 publicação' : (int) $conta['publicacoes'] . ' publicações' ?> · desde <?= dataPublicacao($conta['criado_em']) ?></span>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if (count($contas) === MAXIMO_CONTAS): ?>
                <p class="muted">Mostrando as <?= MAXIMO_CONTAS ?> contas mais recentes. Use a busca para encontrar outras.</p>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <section class="lista-perfil" aria-labelledby="titulo-eventos">
        <h2 id="titulo-eventos">Ações recentes</h2>
        <?php require 'includes/lista-eventos.php'; ?>
    </section>
</section>

<?php require 'includes/footer.php'; ?>
