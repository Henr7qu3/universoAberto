<?php
require_once __DIR__ . '/auth.php';

/**
 * Fronteira com o serviço que entrega o código ao telefone (seção 7 do documento).
 * Um provedor real de SMS implementa esta interface sem alterar as regras do RF12.
 */
interface EnviadorMensagem
{
    public function enviarCodigo(string $telefone, string $codigo, DateTimeImmutable $expiraEm): void;
}

/**
 * Adaptador de teste: em vez de enviar um SMS, guarda a mensagem na sessão para que
 * a tela de confirmação a exiba identificada como simulação.
 */
final class EnviadorSimulado implements EnviadorMensagem
{
    public function enviarCodigo(string $telefone, string $codigo, DateTimeImmutable $expiraEm): void
    {
        iniciarSessao();
        $_SESSION['mensagem_simulada'] = [
            'telefone' => $telefone,
            'codigo' => $codigo,
            'expira_em' => $expiraEm->format(DATE_ATOM),
        ];
    }

    public static function ultimaMensagem(): ?array
    {
        iniciarSessao();
        return $_SESSION['mensagem_simulada'] ?? null;
    }

    public static function descartar(): void
    {
        iniciarSessao();
        unset($_SESSION['mensagem_simulada']);
    }
}

function enviadorMensagens(): EnviadorMensagem
{
    return new EnviadorSimulado();
}
