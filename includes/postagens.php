<?php

const LIMITE_TITULO = 200;
const LIMITE_CONTEUDO = 100000;

function idPositivo($valor): ?int
{
    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

function consultarPublicacoes(PDO $pdo, ?int $id = null): array
{
    $sql = "SELECT p.id, p.autor_id, p.titulo, p.conteudo, p.publicada_em, t.nome AS tema, t.slug AS tema_slug, u.apelido AS autor
            FROM postagens p JOIN usuarios u ON u.id = p.autor_id
            JOIN temas t ON t.id = p.tema_id
            WHERE p.status = 'publicada'";

    if ($id === null) {
        return $pdo->query($sql . ' ORDER BY p.publicada_em DESC, p.id DESC')->fetchAll();
    }

    $stmt = $pdo->prepare($sql . ' AND p.id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: [];
}

function consultarRascunho(PDO $pdo, int $autorId, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT id, titulo, tema_id, conteudo, versao, chave_rascunho
                          FROM postagens WHERE id = ? AND autor_id = ? AND status = 'rascunho'");
    $stmt->execute([$id, $autorId]);
    return $stmt->fetch() ?: null;
}

function consultarPublicacaoDoAutor(PDO $pdo, int $autorId, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT id, titulo, tema_id, conteudo, versao
                          FROM postagens WHERE id = ? AND autor_id = ? AND status = 'publicada'");
    $stmt->execute([$id, $autorId]);
    return $stmt->fetch() ?: null;
}

/**
 * RF05: substitui a versão pública em uma única instrução, então ela muda por inteiro ou não muda.
 * A versão esperada impede que uma edição antiga sobrescreva outra mais recente.
 */
function editarPublicacao(PDO $pdo, int $autorId, array $dados): ?array
{
    $stmt = $pdo->prepare("UPDATE postagens
        SET titulo = ?, conteudo = ?, tema_id = ?, atualizada_em = now(), versao = versao + 1
        WHERE id = ? AND autor_id = ? AND status = 'publicada' AND versao = ?
        RETURNING id, versao");
    $stmt->execute([
        $dados['titulo'], $dados['conteudo'], $dados['tema_id'], $dados['id'], $autorId, $dados['versao'],
    ]);
    return $stmt->fetch() ?: null;
}

/** RF06: só o autor exclui a própria publicação; a remoção administrativa fica para o RF18. */
function excluirPublicacao(PDO $pdo, int $autorId, int $id): bool
{
    $stmt = $pdo->prepare("UPDATE postagens
        SET status = 'excluida', excluida_em = now(), atualizada_em = now()
        WHERE id = ? AND autor_id = ? AND status = 'publicada'");
    $stmt->execute([$id, $autorId]);
    return $stmt->rowCount() === 1;
}

function validarPostagem(array $dados, array $temas, bool $publicar): array
{
    $erros = [];
    if (($publicar && !preg_match('/\S/u', $dados['titulo'])) || mb_strlen($dados['titulo']) > LIMITE_TITULO) {
        $erros[] = 'Informe um título de até ' . LIMITE_TITULO . ' caracteres.';
    }
    if (($publicar && !preg_match('/\S/u', $dados['conteudo'])) || mb_strlen($dados['conteudo']) > LIMITE_CONTEUDO) {
        $erros[] = 'Informe um conteúdo de até ' . LIMITE_CONTEUDO . ' caracteres.';
    }
    if (($publicar || $dados['tema_id'] !== '') && !isset($temas[$dados['tema_id']])) {
        $erros[] = 'Selecione um tema da lista.';
    }

    return $erros;
}

function gravarPostagem(PDO $pdo, int $autorId, array $dados, bool $publicar): ?array
{
    $tema = $dados['tema_id'] === '' ? null : $dados['tema_id'];
    $status = $publicar ? 'publicada' : 'rascunho';
    $dataPublicacao = $publicar ? 'now()' : 'NULL';

    // Uma nova chave identifica a primeira gravação, mesmo se o navegador a reenviar.
    if ($dados['id'] === null) {
        $stmt = $pdo->prepare("INSERT INTO postagens
                (autor_id, chave_rascunho, titulo, conteudo, tema_id, status, publicada_em)
            VALUES (?, ?, ?, ?, ?, ?, $dataPublicacao)
            ON CONFLICT (chave_rascunho) DO NOTHING RETURNING id, versao, status");
        $stmt->execute([$autorId, $dados['chave_rascunho'], $dados['titulo'], $dados['conteudo'], $tema, $status]);
        $filtroReenvio = 'chave_rascunho = ?';
        $chaveReenvio = $dados['chave_rascunho'];
        $versaoReenvio = 1;
    } else {
        $stmt = $pdo->prepare("UPDATE postagens
            SET titulo = ?, conteudo = ?, tema_id = ?, status = ?, publicada_em = $dataPublicacao,
                atualizada_em = now(), versao = versao + 1
            WHERE id = ? AND autor_id = ? AND status = 'rascunho' AND versao = ?
            RETURNING id, versao, status");
        $stmt->execute([
            $dados['titulo'], $dados['conteudo'], $tema, $status, $dados['id'], $autorId, $dados['versao'],
        ]);
        $filtroReenvio = 'id = ?';
        $chaveReenvio = $dados['id'];
        $versaoReenvio = $dados['versao'] + 1;
    }

    $postagem = $stmt->fetch();
    if ($postagem) {
        return $postagem;
    }

    // Um envio repetido pode ser a confirmação de uma gravação cuja resposta se perdeu.
    $stmt = $pdo->prepare("SELECT id, versao, status FROM postagens
        WHERE $filtroReenvio AND autor_id = ? AND versao = ? AND status = ?
            AND titulo = ? AND conteudo = ? AND tema_id IS NOT DISTINCT FROM CAST(? AS integer)");
    $stmt->execute([
        $chaveReenvio, $autorId, $versaoReenvio, $status, $dados['titulo'], $dados['conteudo'], $tema,
    ]);
    return $stmt->fetch() ?: null;
}

