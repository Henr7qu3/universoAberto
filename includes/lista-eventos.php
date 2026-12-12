<?php
// Lista de eventos administrativos (RNF14). Espera $eventos definido pela página.
if (!isset($eventos)) {
    http_response_code(404);
    exit;
}
?>
<?php if (!$eventos): ?>
    <p class="muted">Nenhuma ação registrada até agora.</p>
<?php else: ?>
    <ul class="lista-eventos">
        <?php foreach ($eventos as $evento): ?>
            <li>
                <p>
                    <strong><?= escapar($evento['administrador']) ?></strong>
                    <?= escapar(mb_strtolower(ACOES_ADMINISTRATIVAS[$evento['acao']] ?? $evento['acao'])) ?>
                    <?php if ($evento['alvo_tipo'] === 'usuario'): ?>
                        <a href="admin-conta.php?id=<?= (int) $evento['alvo_id'] ?>"><?= escapar($evento['alvo_nome'] ?? '#' . $evento['alvo_id']) ?></a>
                    <?php elseif ($evento['alvo_tipo'] === 'comentario'): ?>
                        “<?= escapar(resumoPostagem($evento['alvo_nome'] ?? '', 60)) ?>”
                    <?php else: ?>
                        “<?= escapar($evento['alvo_nome'] ?? '#' . $evento['alvo_id']) ?>”
                    <?php endif; ?>
                    <?php if ($evento['alvo_autor']): ?>
                        de <?= escapar($evento['alvo_autor']) ?>
                    <?php endif; ?>
                </p>
                <p class="muted">Motivo: <?= escapar($evento['motivo']) ?></p>
                <p class="metadados">
                    <time datetime="<?= dataPublicacao($evento['criado_em'], 'Y-m-d\TH:i') ?>"><?= dataPublicacao($evento['criado_em'], 'd/m/Y, H:i') ?></time>
                </p>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
