<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/postagens.php';
require 'includes/pesquisa.php';
require 'includes/administracao.php';

// RF17 e RF20: bloquear ou desbloquear uma conta exige papel de administrador e motivo.
$usuarioAtual = exigirAdministrador($pdo);
$enviando = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = idPositivo($enviando ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null));
$conta = $id === null ? null : consultarConta($pdo, $id);
if (!$conta) {
    paginaErro(404, 'Conta não encontrada', 'Volte ao painel e escolha outra conta.');
}

$erro = null;
$motivo = '';
if ($enviando) {
    exigirCsrf();
    $acao = texto($_POST['acao'] ?? '');
    $motivo = trim(str_replace(["\r\n", "\r"], "\n", texto($_POST['motivo'] ?? '')));
    if (!in_array($acao, ['bloquear', 'desbloquear'], true)) {
        paginaErro(400, 'Envio inválido', 'Reabra a página e tente novamente.');
    }

    $erro = alterarSituacaoConta($pdo, $usuarioAtual['id'], $id, $acao === 'bloquear', $motivo);
    if ($erro === null) {
        redirecionar('admin-conta.php?id=' . $id . '&feito=' . $acao);
    }
    http_response_code(422);
}

$avisos = ['bloquear' => 'Conta bloqueada.', 'desbloquear' => 'Conta desbloqueada.'];
$aviso = $avisos[texto($_GET['feito'] ?? '')] ?? null;
$propria = (int) $conta['id'] === (int) $usuarioAtual['id'];
$eventos = listarEventos($pdo, 'usuario', $id);

$titulo = 'Conta de ' . $conta['apelido'];
require 'includes/header.php';
?>

<section class="linha admin" aria-labelledby="titulo-conta">
    <a class="link-voltar" href="admin.php">Voltar à administração</a>
    <h1 id="titulo-conta"><?= escapar($conta['apelido']) ?></h1>
    <p class="muted"><?= escapar($conta['nome']) ?> · <?= escapar($conta['email']) ?></p>

    <?php if ($aviso): ?>
        <p class="sucesso" role="status"><?= escapar($aviso) ?></p>
    <?php endif; ?>
    <?php if ($erro): ?>
        <p class="erro" role="alert"><?= escapar($erro) ?></p>
    <?php endif; ?>

    <section class="lista-perfil" aria-labelledby="titulo-dados">
        <h2 id="titulo-dados">Dados da conta</h2>
        <dl class="dados-conta">
            <div><dt>Papel</dt><dd><?= $conta['papel'] === 'admin' ? 'Administrador' : 'Usuário' ?></dd></div>
            <div><dt>Situação</dt><dd><span class="etiqueta etiqueta-<?= escapar($conta['situacao']) ?>"><?= escapar(rotuloSituacao($conta['situacao'])) ?></span></dd></div>
            <div><dt>Cadastro</dt><dd><?= dataPublicacao($conta['criado_em']) ?></dd></div>
            <div><dt>Publicações</dt><dd><?= (int) $conta['publicacoes'] ?></dd></div>
            <div><dt>Comentários</dt><dd><?= (int) $conta['comentarios'] ?></dd></div>
        </dl>
    </section>

    <section class="lista-perfil" aria-labelledby="titulo-acao">
        <?php if ($conta['situacao'] === 'excluida'): ?>
            <h2 id="titulo-acao">Situação</h2>
            <p class="muted">Esta conta foi excluída e não pode ser bloqueada nem desbloqueada.</p>
        <?php elseif ($propria): ?>
            <h2 id="titulo-acao">Situação</h2>
            <p class="muted">Esta é a sua conta. Você não pode bloqueá-la.</p>
        <?php else: ?>
            <?php $bloquear = $conta['situacao'] === 'ativa'; ?>
            <h2 id="titulo-acao"><?= $bloquear ? 'Bloquear conta' : 'Desbloquear conta' ?></h2>
            <p class="muted">
                <?= $bloquear
                    ? 'A conta perde o acesso às funções autenticadas na hora, inclusive em sessões já abertas. As publicações continuam no blog.'
                    : 'A conta volta a poder entrar e usar as funções autenticadas.' ?>
            </p>
            <form method="post" class="formulario">
                <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
                <input type="hidden" name="id" value="<?= (int) $id ?>">
                <input type="hidden" name="acao" value="<?= $bloquear ? 'bloquear' : 'desbloquear' ?>">
                <label for="motivo">Motivo <span>(fica registrado)</span></label>
                <textarea id="motivo" name="motivo" rows="3" maxlength="<?= LIMITE_MOTIVO ?>" required><?= escapar($motivo) ?></textarea>
                <div class="form-acoes">
                    <button class="btn <?= $bloquear ? 'btn-perigo' : '' ?>" type="submit"><?= $bloquear ? 'Bloquear conta' : 'Desbloquear conta' ?></button>
                    <a class="btn btn-secundario" href="admin.php">Cancelar</a>
                </div>
            </form>
        <?php endif; ?>
    </section>

    <section class="lista-perfil" aria-labelledby="titulo-historico">
        <h2 id="titulo-historico">Histórico administrativo</h2>
        <?php require 'includes/lista-eventos.php'; ?>
    </section>
</section>

<?php require 'includes/footer.php'; ?>
