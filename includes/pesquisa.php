<?php

const LIMITE_BUSCA = 100;
const MAXIMO_TERMOS = 8;
const MAXIMO_RESULTADOS = 50;

/** Separa a busca em palavras distintas, sem repetir e com um limite de quantidade. */
function termosDaBusca(string $busca): array
{
    $busca = mb_substr(trim(preg_replace('/\s+/u', ' ', $busca)), 0, LIMITE_BUSCA);
    if ($busca === '') {
        return [];
    }

    $termos = [];
    foreach (explode(' ', $busca) as $termo) {
        $termos[mb_strtolower($termo)] ??= $termo;
    }
    return array_slice(array_values($termos), 0, MAXIMO_TERMOS);
}

/** Impede que % e _ digitados pelo usuário funcionem como curingas do LIKE. */
function escaparLike(string $termo): string
{
    return strtr($termo, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
}

function consultarTemas(PDO $pdo): array
{
    return $pdo->query('SELECT id, nome, slug FROM temas ORDER BY nome')->fetchAll();
}

/**
 * RF10 e RF11: cada palavra precisa aparecer no título ou no conteúdo; o tema, se informado,
 * restringe o resultado. Só publicações disponíveis entram (RNF13).
 */
function pesquisarPublicacoes(PDO $pdo, array $termos, ?int $temaId = null): array
{
    $condicoes = ["p.status = 'publicada'"];
    $parametros = [];
    foreach ($termos as $termo) {
        $condicoes[] = "sem_acento(p.titulo || ' ' || p.conteudo) LIKE '%' || sem_acento(?) || '%'";
        $parametros[] = escaparLike($termo);
    }
    if ($temaId !== null) {
        $condicoes[] = 'p.tema_id = ?';
        $parametros[] = $temaId;
    }

    $stmt = $pdo->prepare("SELECT p.id, p.autor_id, p.titulo, p.conteudo, p.publicada_em,
                                  t.nome AS tema, u.apelido AS autor
                          FROM postagens p
                          JOIN usuarios u ON u.id = p.autor_id
                          JOIN temas t ON t.id = p.tema_id
                          WHERE " . implode(' AND ', $condicoes) . '
                          ORDER BY p.publicada_em DESC, p.id DESC
                          LIMIT ' . MAXIMO_RESULTADOS);
    $stmt->execute($parametros);
    return $stmt->fetchAll();
}
