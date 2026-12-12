<?php
require_once __DIR__ . '/funcoes.php';

function iniciarSessao(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start([
            'use_strict_mode' => true,
            'cookie_httponly' => true,
            'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'cookie_samesite' => 'Lax',
        ]);
    }
}

function tokenCsrf(): string
{
    iniciarSessao();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrfValido(): bool
{
    return hash_equals(tokenCsrf(), texto($_POST['csrf'] ?? ''));
}

function exigirCsrf(): void
{
    if (!csrfValido()) {
        paginaErro(403, 'Envio expirado', 'Reabra a página e tente novamente.');
    }
}

function usuarioAtual(PDO $pdo): ?array
{
    iniciarSessao();
    if (!isset($_SESSION['usuario_id'])) {
        return null;
    }

    // A situação é conferida a cada requisição: uma conta bloqueada perde a sessão na hora (RF17).
    $usuario = consultarUsuarioAtivo($pdo, (int) $_SESSION['usuario_id']);
    if (!$usuario) {
        unset($_SESSION['usuario_id']);
        return null;
    }

    return $usuario;
}

function consultarUsuarioAtivo(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT id, nome, apelido, email, telefone, papel,
                                 CASE WHEN telefone_verificado THEN 1 ELSE 0 END AS telefone_verificado
                          FROM usuarios WHERE id = ? AND situacao = 'ativa'");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function ehAdministrador(?array $usuario): bool
{
    return ($usuario['papel'] ?? null) === 'admin';
}

/** RF20: o papel é conferido no servidor, mesmo quando a rota é aberta direto, sem passar pelo menu. */
function exigirAdministrador(PDO $pdo): array
{
    $usuario = exigirUsuario($pdo);
    if (!ehAdministrador($usuario)) {
        paginaErro(403, 'Acesso negado', 'Esta área é restrita à administração do blog.');
    }
    return $usuario;
}

function exigirUsuario(PDO $pdo, bool $voltarAoEditor = false): array
{
    $usuario = usuarioAtual($pdo);
    if ($usuario === null) {
        redirecionar($voltarAoEditor ? 'login.php?escrever=1' : 'login.php');
    }

    return $usuario;
}

function telefoneVerificado(array $usuario): bool
{
    return (int) ($usuario['telefone_verificado'] ?? 0) === 1 && trim($usuario['telefone'] ?? '') !== '';
}

function autenticar(PDO $pdo, string $email, string $senha): ?int
{
    $pdo->beginTransaction();
    try {
        // A trava por conta impede que envios simultâneos percam tentativas.
        $stmt = $pdo->prepare("SELECT id, senha_hash, tentativas_login,
                   CASE WHEN login_bloqueado_ate > now() THEN 1 ELSE 0 END AS limite_ativo
            FROM usuarios WHERE lower(email) = ? AND situacao = 'ativa' FOR UPDATE");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();

        if (!$usuario || $usuario['limite_ativo']) {
            $pdo->commit();
            return null;
        }

        if (strlen($senha) <= 72 && !str_contains($senha, "\0") && password_verify($senha, $usuario['senha_hash'])) {
            $stmt = $pdo->prepare('UPDATE usuarios SET tentativas_login = 0, login_bloqueado_ate = NULL WHERE id = ?');
            $stmt->execute([$usuario['id']]);
            $pdo->commit();
            return (int) $usuario['id'];
        }

        $tentativas = ((int) $usuario['tentativas_login'] % 5) + 1;
        $stmt = $pdo->prepare("UPDATE usuarios SET tentativas_login = ?,
                    login_bloqueado_ate = CASE WHEN ? = 5 THEN now() + interval '10 minutes' ELSE NULL END
                WHERE id = ?");
        $stmt->execute([$tentativas, $tentativas, $usuario['id']]);
        $pdo->commit();
        return null;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

