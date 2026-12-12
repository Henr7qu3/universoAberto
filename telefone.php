<?php
require 'includes/conexao.php';
require 'includes/auth.php';
require 'includes/postagens.php';
require 'includes/telefone.php';
require 'includes/mensagens.php';

$usuarioAtual = exigirUsuario($pdo, true);
$id = idPositivo($_GET['id'] ?? null);
$doPerfil = ($_GET['origem'] ?? '') === 'perfil';
$trocar = ($_GET['trocar'] ?? '') === '1';

$parametros = array_filter(['id' => $id, 'origem' => $doPerfil ? 'perfil' : null]);
$estaPagina = 'telefone.php' . ($parametros ? '?' . http_build_query($parametros) : '');
$urlTroca = 'telefone.php?' . http_build_query($parametros + ['trocar' => 1]);
$destino = $doPerfil ? 'perfil.php' : ($id === null ? 'editor.php' : 'editor.php?id=' . $id);

if (telefoneVerificado($usuarioAtual) && !$trocar && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar($destino);
}

$telefone = '';
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $acao = texto($_POST['acao'] ?? '');

    if ($acao === 'enviar') {
        $telefone = trim(texto($_POST['telefone'] ?? ''));
        $numero = normalizarTelefone($telefone);
        if ($numero === null) {
            $erro = 'Informe um telefone com 7 a 15 dígitos.';
        } else {
            solicitarCodigoTelefone($pdo, (int) $usuarioAtual['id'], $numero, enviadorMensagens());
            redirecionar($estaPagina);
        }
    } elseif ($acao === 'reenviar' && trim($usuarioAtual['telefone'] ?? '') !== '') {
        solicitarCodigoTelefone($pdo, (int) $usuarioAtual['id'], $usuarioAtual['telefone'], enviadorMensagens());
        redirecionar($estaPagina . (str_contains($estaPagina, '?') ? '&' : '?') . 'reenviado=1');
    } elseif ($acao === 'confirmar') {
        $codigo = preg_replace('/\s/', '', texto($_POST['codigo'] ?? ''));
        $resultado = confirmarCodigoTelefone($pdo, (int) $usuarioAtual['id'], $codigo);
        if ($resultado === 'confirmado') {
            EnviadorSimulado::descartar();
            redirecionar($destino . ($doPerfil ? '?telefone=1' : ''));
        }
        $erro = match ($resultado) {
            'expirado' => 'Este código expirou. Solicite um novo.',
            'limite' => 'Você usou as ' . MAX_TENTATIVAS_CODIGO . ' tentativas deste código. Solicite um novo.',
            'inexistente' => 'Não há código pendente para este número. Solicite um novo.',
            default => 'Código incorreto.',
        };
    } else {
        paginaErro(400, 'Envio inválido', 'Reabra a página e tente novamente.');
    }
}

$pendente = codigoTelefonePendente($pdo, (int) $usuarioAtual['id']);
$etapaCodigo = !$trocar && $pendente !== null && $pendente['telefone'] === ($usuarioAtual['telefone'] ?? '')
    && !($erro !== '' && ($_POST['acao'] ?? '') === 'enviar');
$podeTentar = $etapaCodigo && !$pendente['expirado'] && $pendente['tentativas'] < MAX_TENTATIVAS_CODIGO;
$simulacao = EnviadorSimulado::ultimaMensagem();
if ($simulacao === null || !$etapaCodigo || $simulacao['telefone'] !== $pendente['telefone']) {
    $simulacao = null;
}

$titulo = $etapaCodigo ? 'Confirmar telefone' : 'Informar telefone';
require 'includes/header.php';
?>

<section class="linha painel painel-conta">
    <?php if ($etapaCodigo): ?>
        <h1>Confirme seu telefone</h1>
        <p class="muted">
            Enviamos um código de 6 dígitos para <?= escapar(mascararTelefone($pendente['telefone'])) ?>.
            Ele vale por <?= VALIDADE_CODIGO_MINUTOS ?> minutos, até
            <?= escapar(dataPublicacao($pendente['expira_em'], 'H:i')) ?>.
        </p>

        <?php if (isset($_GET['reenviado']) && !$erro): ?>
            <p class="sucesso" role="status">Enviamos um novo código. O anterior deixou de valer.</p>
        <?php endif; ?>
        <?php if ($erro): ?>
            <p class="erro" role="alert">
                <?= escapar($erro) ?>
                <?php if ($podeTentar): ?>
                    <?php $restantes = MAX_TENTATIVAS_CODIGO - (int) $pendente['tentativas']; ?>
                    <?= $restantes === 1 ? 'Resta 1 tentativa.' : 'Restam ' . $restantes . ' tentativas.' ?>
                <?php endif; ?>
            </p>
        <?php elseif (!$podeTentar): ?>
            <p class="erro" role="alert">
                <?= $pendente['expirado'] ? 'Este código expirou.' : 'Este código não aceita novas tentativas.' ?>
                Solicite um novo.
            </p>
        <?php endif; ?>

        <?php if ($simulacao && $podeTentar): ?>
            <div class="simulacao" role="note" aria-label="Mensagem simulada">
                <p class="simulacao-rotulo">Simulação de SMS</p>
                <p>Nenhuma mensagem foi enviada. Em produção, este código chegaria ao telefone informado.</p>
                <p class="simulacao-codigo"><?= escapar($simulacao['codigo']) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($podeTentar): ?>
            <form method="post" class="formulario">
                <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
                <input type="hidden" name="acao" value="confirmar">
                <label for="codigo">Código</label>
                <input id="codigo" name="codigo" inputmode="numeric" autocomplete="one-time-code"
                       pattern="[0-9]{6}" maxlength="6" required>
                <button type="submit" class="btn">Confirmar</button>
            </form>
        <?php endif; ?>

        <form method="post" class="formulario formulario-secundario">
            <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
            <input type="hidden" name="acao" value="reenviar">
            <button type="submit" class="btn <?= $podeTentar ? 'btn-secundario' : '' ?>">Reenviar código</button>
        </form>
        <p class="painel-link">Número errado? <a href="<?= escapar($urlTroca) ?>">Trocar telefone</a>.</p>
    <?php else: ?>
        <h1><?= $trocar && telefoneVerificado($usuarioAtual) ? 'Trocar telefone' : 'Informe seu telefone' ?></h1>
        <p class="muted">
            Para escrever no blog, confirme um telefone com o código que enviaremos. Seu número fica privado.
            <?php if ($trocar && telefoneVerificado($usuarioAtual)): ?>
                O número atual deixa de valer até você confirmar o novo.
            <?php endif; ?>
        </p>
        <?php if ($erro): ?>
            <p class="erro" role="alert"><?= escapar($erro) ?></p>
        <?php endif; ?>

        <form method="post" action="<?= escapar($estaPagina) ?>" class="formulario">
            <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
            <input type="hidden" name="acao" value="enviar">
            <label for="telefone">Telefone</label>
            <input id="telefone" name="telefone" type="tel" autocomplete="tel" maxlength="35"
                   placeholder="(00) 00000-0000" required value="<?= escapar($telefone) ?>">
            <button type="submit" class="btn">Enviar código</button>
        </form>
        <?php if ($trocar): ?>
            <p class="painel-link"><a href="<?= escapar($doPerfil ? 'perfil.php' : $estaPagina) ?>">Cancelar</a></p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
