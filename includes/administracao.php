<?php

const LIMITE_MOTIVO = 500;
const MAXIMO_CONTAS = 100;

const ACOES_ADMINISTRATIVAS = [
    'bloquear_conta' => 'Bloqueou a conta',
    'desbloquear_conta' => 'Desbloqueou a conta',
    'remover_postagem' => 'Removeu a postagem',
    'remover_comentario' => 'Removeu o comentário',
];

function rotuloSituacao(string $situacao): string
{
    return ['ativa' => 'Ativa', 'bloqueada' => 'Bloqueada', 'excluida' => 'Excluída'][$situacao] ?? $situacao;
}

function validarMotivo(string $motivo): ?string
{
    if (!preg_match('/\S/u', $motivo)) {
        return 'Informe o motivo da ação.';
    }
    if (mb_strlen($motivo) > LIMITE_MOTIVO) {
        return 'O motivo pode ter até ' . LIMITE_MOTIVO . ' caracteres.';
    }
    return null;
}

/** RF17: lista contas para consulta, com filtro opcional por texto e situação. */
function listarContas(PDO $pdo, string $busca = '', string $situacao = ''): array
{
    $condicoes = [];
    $parametros = [];
    if ($busca !== '') {
        $condicoes[] = "(sem_acento(u.nome || ' ' || u.apelido || ' ' || u.email) LIKE '%' || sem_acento(?) || '%')";
        $parametros[] = escaparLike($busca);
    }
    if (in_array($situacao, ['ativa', 'bloqueada', 'excluida'], true)) {
        $condicoes[] = 'u.situacao = ?';
        $parametros[] = $situacao;
    }

    $stmt = $pdo->prepare("SELECT u.id, u.nome, u.apelido, u.email, u.papel, u.situacao, u.criado_em,
                                  (SELECT count(*) FROM postagens p WHERE p.autor_id = u.id AND p.status = 'publicada') AS publicacoes
                          FROM usuarios u
                          " . ($condicoes ? 'WHERE ' . implode(' AND ', $condicoes) : '') . '
                          ORDER BY u.criado_em DESC, u.id DESC
                          LIMIT ' . MAXIMO_CONTAS);
    $stmt->execute($parametros);
    return $stmt->fetchAll();
}

function consultarConta(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT u.id, u.nome, u.apelido, u.email, u.papel, u.situacao, u.criado_em,
                                  (SELECT count(*) FROM postagens p WHERE p.autor_id = u.id AND p.status = 'publicada') AS publicacoes,
                                  (SELECT count(*) FROM comentarios c WHERE c.autor_id = u.id AND c.status = 'disponivel') AS comentarios
                          FROM usuarios u WHERE u.id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function registrarEvento(PDO $pdo, int $administradorId, string $acao, string $alvoTipo, int $alvoId, string $motivo): void
{
    $stmt = $pdo->prepare('INSERT INTO eventos_administrativos (administrador_id, acao, alvo_tipo, alvo_id, motivo)
                          VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$administradorId, $acao, $alvoTipo, $alvoId, $motivo]);
}

/**
 * RF17: bloqueia ou desbloqueia uma conta e registra o evento na mesma transação.
 * Devolve null em caso de sucesso ou a mensagem que explica a recusa.
 */
function alterarSituacaoConta(PDO $pdo, int $administradorId, int $alvoId, bool $bloquear, string $motivo): ?string
{
    $erro = validarMotivo($motivo);
    if ($erro !== null) {
        return $erro;
    }

    $pdo->beginTransaction();
    try {
        // Travar os administradores ativos impede que dois bloqueios simultâneos deixem o blog sem nenhum.
        $administradores = $pdo->query("SELECT id FROM usuarios WHERE papel = 'admin' AND situacao = 'ativa'
                                        ORDER BY id FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
        $administradores = array_map('intval', $administradores);

        $stmt = $pdo->prepare('SELECT id, papel, situacao FROM usuarios WHERE id = ? FOR UPDATE');
        $stmt->execute([$alvoId]);
        $alvo = $stmt->fetch();

        $erro = match (true) {
            !in_array($administradorId, $administradores, true) => 'Seu acesso administrativo não está ativo.',
            !$alvo || $alvo['situacao'] === 'excluida' => 'Conta não encontrada.',
            $bloquear && $alvoId === $administradorId => 'Você não pode bloquear a própria conta.',
            $bloquear && $alvo['situacao'] === 'bloqueada' => 'A conta já está bloqueada.',
            $bloquear && $alvo['papel'] === 'admin' && count($administradores) <= 1
                => 'Não é possível bloquear o último administrador ativo.',
            !$bloquear && $alvo['situacao'] !== 'bloqueada' => 'A conta não está bloqueada.',
            default => null,
        };
        if ($erro !== null) {
            $pdo->rollBack();
            return $erro;
        }

        $stmt = $pdo->prepare('UPDATE usuarios SET situacao = ? WHERE id = ?');
        $stmt->execute([$bloquear ? 'bloqueada' : 'ativa', $alvoId]);
        registrarEvento($pdo, $administradorId, $bloquear ? 'bloquear_conta' : 'desbloquear_conta', 'usuario', $alvoId, $motivo);
        $pdo->commit();
        return null;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Confere, dentro da transação, se quem age ainda é administrador ativo (RF20). */
function administradorAtivo(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios WHERE id = ? AND papel = 'admin' AND situacao = 'ativa' FOR SHARE");
    $stmt->execute([$id]);
    return (bool) $stmt->fetchColumn();
}

/**
 * RF18: remove da consulta pública uma postagem publicada ou um comentário disponível,
 * de qualquer autor, e registra o evento na mesma transação. Devolve null ou o motivo da recusa.
 */
function moderarConteudo(PDO $pdo, int $administradorId, string $tipo, int $alvoId, string $motivo): ?string
{
    $erro = validarMotivo($motivo);
    if ($erro !== null) {
        return $erro;
    }

    [$sql, $acao, $naoEncontrado] = match ($tipo) {
        'postagem' => [
            "UPDATE postagens SET status = 'removida', excluida_em = now(), atualizada_em = now()
             WHERE id = ? AND status = 'publicada'",
            'remover_postagem',
            'A postagem não está mais publicada.',
        ],
        'comentario' => [
            "UPDATE comentarios SET status = 'removido', excluido_em = now()
             WHERE id = ? AND status = 'disponivel'",
            'remover_comentario',
            'O comentário não está mais disponível.',
        ],
    };

    $pdo->beginTransaction();
    try {
        if (!administradorAtivo($pdo, $administradorId)) {
            $pdo->rollBack();
            return 'Seu acesso administrativo não está ativo.';
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$alvoId]);
        if ($stmt->rowCount() !== 1) {
            $pdo->rollBack();
            return $naoEncontrado;
        }

        registrarEvento($pdo, $administradorId, $acao, $tipo, $alvoId, $motivo);
        $pdo->commit();
        return null;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function consultarComentarioParaModeracao(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT c.id, c.postagem_id, c.conteudo, c.criado_em, u.apelido AS autor, p.titulo AS postagem
                          FROM comentarios c
                          JOIN usuarios u ON u.id = c.autor_id
                          JOIN postagens p ON p.id = c.postagem_id
                          WHERE c.id = ? AND c.status = 'disponivel' AND p.status = 'publicada'");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** RNF14: eventos mais recentes, de todo o blog ou de um alvo específico. */
function listarEventos(PDO $pdo, ?string $alvoTipo = null, ?int $alvoId = null, int $limite = 30): array
{
    $filtro = $alvoTipo === null ? '' : 'WHERE e.alvo_tipo = ? AND e.alvo_id = ?';
    $stmt = $pdo->prepare("SELECT e.id, e.acao, e.alvo_tipo, e.alvo_id, e.motivo, e.criado_em,
                                  a.apelido AS administrador,
                                  CASE e.alvo_tipo
                                      WHEN 'usuario' THEN (SELECT apelido FROM usuarios WHERE id = e.alvo_id)
                                      WHEN 'postagem' THEN (SELECT titulo FROM postagens WHERE id = e.alvo_id)
                                      WHEN 'comentario' THEN (SELECT left(conteudo, 80) FROM comentarios WHERE id = e.alvo_id)
                                  END AS alvo_nome,
                                  CASE e.alvo_tipo
                                      WHEN 'postagem' THEN (SELECT u.apelido FROM postagens p JOIN usuarios u ON u.id = p.autor_id WHERE p.id = e.alvo_id)
                                      WHEN 'comentario' THEN (SELECT u.apelido FROM comentarios c JOIN usuarios u ON u.id = c.autor_id WHERE c.id = e.alvo_id)
                                  END AS alvo_autor
                          FROM eventos_administrativos e
                          JOIN usuarios a ON a.id = e.administrador_id
                          $filtro
                          ORDER BY e.criado_em DESC, e.id DESC
                          LIMIT " . max(1, $limite));
    $stmt->execute($alvoTipo === null ? [] : [$alvoTipo, $alvoId]);
    return $stmt->fetchAll();
}
