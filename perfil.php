<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/telefone.php';

$usuarioAtual = exigirUsuario($pdo);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $cookie['path'],
        'domain' => $cookie['domain'],
        'secure' => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'],
    ]);
    session_destroy();
    redirecionar('index.php');
}

$stmt = $pdo->prepare("SELECT id, titulo, atualizada_em FROM postagens
    WHERE autor_id = ? AND status = 'rascunho' ORDER BY atualizada_em DESC, id DESC");
$stmt->execute([$usuarioAtual['id']]);
$rascunhos = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, titulo, publicada_em FROM postagens
    WHERE autor_id = ? AND status = 'publicada' ORDER BY publicada_em DESC, id DESC");
$stmt->execute([$usuarioAtual['id']]);
$publicacoes = $stmt->fetchAll();

$titulo = 'Meu perfil';
require 'includes/header.php';
?>

<section class="linha perfil" aria-labelledby="titulo-perfil">
    <header class="topo-pagina">
        <div>
            <h1 id="titulo-perfil">Meu perfil</h1>
            <p><?= escapar($usuarioAtual['nome']) ?> · <?= escapar($usuarioAtual['apelido']) ?></p>
        </div>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
            <button type="submit" class="btn btn-secundario">Sair</button>
        </form>
    </header>

    <?php if (isset($_GET['telefone'])): ?>
        <p class="sucesso" role="status">Telefone confirmado.</p>
    <?php endif; ?>
    <?php if (isset($_GET['excluida'])): ?>
        <p class="sucesso" role="status">Postagem excluída.</p>
    <?php endif; ?>

    <section class="lista-perfil" aria-labelledby="titulo-telefone">
        <div class="topo-pagina">
            <div>
                <h2 id="titulo-telefone">Telefone</h2>
                <?php if (telefoneVerificado($usuarioAtual)): ?>
                    <p class="muted">Confirmado: <?= escapar(mascararTelefone($usuarioAtual['telefone'])) ?></p>
                <?php elseif (trim($usuarioAtual['telefone'] ?? '') !== ''): ?>
                    <p class="muted">Aguardando confirmação: <?= escapar(mascararTelefone($usuarioAtual['telefone'])) ?></p>
                <?php else: ?>
                    <p class="muted">Nenhum telefone confirmado. Ele é necessário para escrever.</p>
                <?php endif; ?>
            </div>
            <?php if (telefoneVerificado($usuarioAtual)): ?>
                <a class="btn btn-secundario" href="telefone.php?origem=perfil&amp;trocar=1">Trocar telefone</a>
            <?php else: ?>
                <a class="btn btn-secundario" href="telefone.php?origem=perfil">Confirmar telefone</a>
            <?php endif; ?>
        </div>
    </section>

    <section class="lista-perfil" aria-labelledby="titulo-rascunhos">
        <div class="topo-pagina">
            <h2 id="titulo-rascunhos">Rascunhos</h2>
            <a class="btn" href="editor.php">Nova postagem</a>
        </div>
        <?php if (!$rascunhos): ?>
            <p class="muted">Você ainda não tem rascunhos.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($rascunhos as $rascunho): ?>
                    <?php $tituloRascunho = trim($rascunho['titulo'] ?? ''); ?>
                    <li>
                        <a href="editor.php?id=<?= (int) $rascunho['id'] ?>"><?= escapar($tituloRascunho !== '' ? $tituloRascunho : 'Rascunho sem título') ?></a>
                        <span class="metadados"><?= dataPublicacao($rascunho['atualizada_em']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="lista-perfil" aria-labelledby="titulo-minhas-publicacoes">
        <h2 id="titulo-minhas-publicacoes">Minhas publicações</h2>
        <?php if (!$publicacoes): ?>
            <p class="muted">Você ainda não publicou nenhuma postagem.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($publicacoes as $publicacao): ?>
                    <li>
                        <a href="post.php?id=<?= (int) $publicacao['id'] ?>"><?= escapar($publicacao['titulo']) ?></a>
                        <span class="acoes-lista">
                            <span class="metadados"><?= dataPublicacao($publicacao['publicada_em']) ?></span>
                            <a href="editar.php?id=<?= (int) $publicacao['id'] ?>" aria-label="Editar <?= escapar($publicacao['titulo']) ?>">Editar</a>
                            <a class="link-perigo" href="excluir.php?id=<?= (int) $publicacao['id'] ?>" aria-label="Excluir <?= escapar($publicacao['titulo']) ?>">Excluir</a>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</section>

<?php require 'includes/footer.php'; ?>

