<?php

const VALIDADE_CODIGO_MINUTOS = 10;
const MAX_TENTATIVAS_CODIGO = 5;

/** Devolve o telefone só com dígitos (e o + inicial, se houver) ou null se for inválido. */
function normalizarTelefone(string $telefone): ?string
{
    $telefone = trim($telefone);
    $digitos = preg_replace('/\D/', '', $telefone);
    if (!preg_match('/^\+?[0-9(). -]+$/D', $telefone) || strlen($digitos) < 7 || strlen($digitos) > 15) {
        return null;
    }

    return str_starts_with($telefone, '+') ? '+' . $digitos : $digitos;
}

function gerarCodigoTelefone(): string
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

/** Exibe apenas os quatro últimos dígitos do número. */
function mascararTelefone(string $telefone): string
{
    return '•••• ' . substr($telefone, -4);
}

/**
 * Grava o número, desfaz a confirmação anterior, invalida códigos pendentes e
 * gera um novo código. Serve para o primeiro envio, o reenvio e a troca de número.
 */
function solicitarCodigoTelefone(PDO $pdo, int $usuarioId, string $telefone, EnviadorMensagem $enviador): void
{
    $codigo = gerarCodigoTelefone();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT telefone FROM usuarios WHERE id = ? AND situacao = 'ativa' FOR UPDATE");
        $stmt->execute([$usuarioId]);
        if ($stmt->fetch() === false) {
            throw new RuntimeException('Conta indisponível para verificação.');
        }

        $stmt = $pdo->prepare('UPDATE usuarios SET telefone = ?, telefone_verificado = false WHERE id = ?');
        $stmt->execute([$telefone, $usuarioId]);

        $stmt = $pdo->prepare('UPDATE codigos_telefone SET invalidado_em = now()
            WHERE usuario_id = ? AND usado_em IS NULL AND invalidado_em IS NULL');
        $stmt->execute([$usuarioId]);

        $stmt = $pdo->prepare("INSERT INTO codigos_telefone (usuario_id, telefone, codigo_hash, expira_em)
            VALUES (?, ?, ?, now() + make_interval(mins => ?)) RETURNING expira_em");
        $stmt->execute([$usuarioId, $telefone, password_hash($codigo, PASSWORD_DEFAULT), VALIDADE_CODIGO_MINUTOS]);
        $expiraEm = new DateTimeImmutable($stmt->fetchColumn());

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    $enviador->enviarCodigo($telefone, $codigo, $expiraEm);
}

/** Código pendente da conta, sem o hash, ou null. */
function codigoTelefonePendente(PDO $pdo, int $usuarioId): ?array
{
    $stmt = $pdo->prepare("SELECT telefone, expira_em, tentativas,
               CASE WHEN expira_em <= now() THEN 1 ELSE 0 END AS expirado
        FROM codigos_telefone WHERE usuario_id = ? AND usado_em IS NULL AND invalidado_em IS NULL");
    $stmt->execute([$usuarioId]);
    return $stmt->fetch() ?: null;
}

/**
 * Confere o código pendente. Retorna 'confirmado', 'invalido', 'expirado', 'limite' ou 'inexistente'.
 * Toda tentativa conta, inclusive as erradas; da sexta em diante nenhuma é aceita.
 */
function confirmarCodigoTelefone(PDO $pdo, int $usuarioId, string $codigo): string
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT c.id, c.codigo_hash, c.tentativas,
                   CASE WHEN c.expira_em <= now() THEN 1 ELSE 0 END AS expirado
            FROM codigos_telefone c JOIN usuarios u ON u.id = c.usuario_id
            WHERE c.usuario_id = ? AND c.usado_em IS NULL AND c.invalidado_em IS NULL
                AND c.telefone = u.telefone AND u.situacao = 'ativa'
            FOR UPDATE OF c");
        $stmt->execute([$usuarioId]);
        $pendente = $stmt->fetch();

        if (!$pendente) {
            $resultado = 'inexistente';
        } elseif ($pendente['expirado']) {
            $resultado = 'expirado';
        } elseif ($pendente['tentativas'] >= MAX_TENTATIVAS_CODIGO) {
            $resultado = 'limite';
        } else {
            $stmt = $pdo->prepare('UPDATE codigos_telefone SET tentativas = tentativas + 1 WHERE id = ?');
            $stmt->execute([$pendente['id']]);

            $valido = preg_match('/^\d{6}$/D', $codigo) && password_verify($codigo, $pendente['codigo_hash']);
            if ($valido) {
                $stmt = $pdo->prepare('UPDATE codigos_telefone SET usado_em = now() WHERE id = ?');
                $stmt->execute([$pendente['id']]);
                $stmt = $pdo->prepare('UPDATE usuarios SET telefone_verificado = true WHERE id = ?');
                $stmt->execute([$usuarioId]);
            }
            $resultado = $valido ? 'confirmado' : 'invalido';
        }

        $pdo->commit();
        return $resultado;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
