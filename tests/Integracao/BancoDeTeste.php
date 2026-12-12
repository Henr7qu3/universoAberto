<?php

use PHPUnit\Framework\TestCase;

/** Caixa de mensagens em memória, usada no lugar do envio real de SMS. */
final class CaixaDeTeste implements EnviadorMensagem
{
    public array $mensagens = [];

    public function enviarCodigo(string $telefone, string $codigo, DateTimeImmutable $expiraEm): void
    {
        $this->mensagens[] = ['telefone' => $telefone, 'codigo' => $codigo];
    }

    public function ultimoCodigo(): string
    {
        return end($this->mensagens)['codigo'];
    }
}

/**
 * Base dos testes de integração. Usa um banco separado, indicado por PGDATABASE_TESTE,
 * com os scripts de database/ aplicados. Sem essa variável, os testes são ignorados.
 */
abstract class BancoDeTeste extends TestCase
{
    protected static ?PDO $pdo = null;
    protected int $usuarioId;

    protected function setUp(): void
    {
        $banco = getenv('PGDATABASE_TESTE');
        if (!$banco) {
            $this->markTestSkipped('Defina PGDATABASE_TESTE para rodar os testes de integração.');
        }

        self::$pdo ??= new PDO(
            sprintf('pgsql:host=%s;port=%s;dbname=%s', getenv('PGHOST') ?: 'localhost', getenv('PGPORT') ?: '5432', $banco),
            getenv('PGUSER') ?: 'postgres',
            getenv('PGPASSWORD') ?: null,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );

        $stmt = self::$pdo->prepare("INSERT INTO usuarios (nome, apelido, email, senha_hash)
            VALUES ('Teste', 'teste', ?, ?) RETURNING id");
        $stmt->execute(['teste-' . bin2hex(random_bytes(6)) . '@example.test', password_hash('senha-correta', PASSWORD_DEFAULT)]);
        $this->usuarioId = (int) $stmt->fetchColumn();
    }

    protected function tearDown(): void
    {
        if (isset($this->usuarioId)) {
            self::$pdo->prepare('DELETE FROM codigos_telefone WHERE usuario_id = ?')->execute([$this->usuarioId]);
            self::$pdo->prepare('DELETE FROM postagens WHERE autor_id = ?')->execute([$this->usuarioId]);
            self::$pdo->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$this->usuarioId]);
        }
    }

    protected function usuario(): array
    {
        $stmt = self::$pdo->prepare("SELECT id, email, telefone,
                CASE WHEN telefone_verificado THEN 1 ELSE 0 END AS telefone_verificado
            FROM usuarios WHERE id = ?");
        $stmt->execute([$this->usuarioId]);
        return $stmt->fetch();
    }
}
