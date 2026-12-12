<?php

const LIMITE_COMENTARIO = 2000;

/** RF07 e RF21: o comentário precisa de algum texto além de espaços. */
function validarComentario(string $conteudo): ?string
{
    if (!preg_match('/\S/u', $conteudo)) {
        return 'Escreva um comentário antes de enviar.';
    }
    if (mb_strlen($conteudo) > LIMITE_COMENTARIO) {
        return 'O comentário pode ter até ' . LIMITE_COMENTARIO . ' caracteres.';
    }
    return null;
}

function normalizarComentario($valor): string
{
    return trim(str_replace(["\r\n", "\r"], "\n", texto($valor)));
}

/** RF03: comentários disponíveis de uma postagem publicada, do mais antigo ao mais novo. */
function consultarComentarios(PDO $pdo, int $postagemId): array
{
    $stmt = $pdo->prepare("SELECT c.id, c.autor_id, c.conteudo, c.criado_em, c.atualizado_em,
                                  u.apelido AS autor,
                                  CASE WHEN c.atualizado_em > c.criado_em THEN 1 ELSE 0 END AS editado
                          FROM comentarios c
                          JOIN postagens p ON p.id = c.postagem_id
                          JOIN usuarios u ON u.id = c.autor_id
                          WHERE c.postagem_id = ? AND c.status = 'disponivel' AND p.status = 'publicada'
                          ORDER BY c.criado_em, c.id");
    $stmt->execute([$postagemId]);
    return $stmt->fetchAll();
}

/** Grava só se a postagem ainda estiver publicada; devolve o id do comentário ou null. */
function criarComentario(PDO $pdo, int $autorId, int $postagemId, string $conteudo): ?int
{
    $stmt = $pdo->prepare("INSERT INTO comentarios (postagem_id, autor_id, conteudo)
                          SELECT id, ?, ? FROM postagens WHERE id = ? AND status = 'publicada'
                          RETURNING id");
    $stmt->execute([$autorId, $conteudo, $postagemId]);
    $id = $stmt->fetchColumn();
    return $id === false ? null : (int) $id;
}

function consultarComentarioDoAutor(PDO $pdo, int $autorId, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT c.id, c.postagem_id, c.conteudo, p.titulo AS postagem
                          FROM comentarios c JOIN postagens p ON p.id = c.postagem_id
                          WHERE c.id = ? AND c.autor_id = ? AND c.status = 'disponivel' AND p.status = 'publicada'");
    $stmt->execute([$id, $autorId]);
    return $stmt->fetch() ?: null;
}

/** RF21: só o autor edita o próprio comentário, e só enquanto ele e a postagem estiverem disponíveis. */
function editarComentario(PDO $pdo, int $autorId, int $id, string $conteudo): bool
{
    $stmt = $pdo->prepare("UPDATE comentarios c SET conteudo = ?, atualizado_em = now()
                          FROM postagens p
                          WHERE c.id = ? AND c.autor_id = ? AND c.status = 'disponivel'
                            AND p.id = c.postagem_id AND p.status = 'publicada'");
    $stmt->execute([$conteudo, $id, $autorId]);
    return $stmt->rowCount() === 1;
}

/** RF21: o autor exclui o próprio comentário; a remoção administrativa fica para o RF18. */
function excluirComentario(PDO $pdo, int $autorId, int $id): bool
{
    $stmt = $pdo->prepare("UPDATE comentarios SET status = 'excluido', excluido_em = now()
                          WHERE id = ? AND autor_id = ? AND status = 'disponivel'");
    $stmt->execute([$id, $autorId]);
    return $stmt->rowCount() === 1;
}
