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
    /** @var int[] contas extras criadas pelo teste, apagadas no tearDown */
    protected array $outrosUsuarios = [];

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
        if (!isset($this->usuarioId)) {
            return;
        }

        $ids = [$this->usuarioId, ...$this->outrosUsuarios];
        // Comentários primeiro: podem ligar contas diferentes do mesmo teste.
        $lista = implode(',', array_map('intval', $ids));
        self::$pdo->exec("DELETE FROM comentarios WHERE autor_id IN ($lista)
            OR postagem_id IN (SELECT id FROM postagens WHERE autor_id IN ($lista))");
        self::$pdo->exec("DELETE FROM eventos_administrativos WHERE administrador_id IN ($lista)
            OR (alvo_tipo = 'usuario' AND alvo_id IN ($lista))");

        foreach ($ids as $id) {
            self::$pdo->prepare('DELETE FROM codigos_telefone WHERE usuario_id = ?')->execute([$id]);
            self::$pdo->prepare('DELETE FROM postagens WHERE autor_id = ?')->execute([$id]);
            self::$pdo->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$id]);
        }
        $this->outrosUsuarios = [];
    }

    protected function criarUsuario(string $papel = 'usuario'): int
    {
        $stmt = self::$pdo->prepare("INSERT INTO usuarios (nome, apelido, email, senha_hash, papel)
            VALUES ('Outro', 'outro', ?, 'h', ?) RETURNING id");
        $stmt->execute(['outro-' . bin2hex(random_bytes(6)) . '@example.test', $papel]);
        return $this->outrosUsuarios[] = (int) $stmt->fetchColumn();
    }

    protected function temaId(): int
    {
        return (int) self::$pdo->query('SELECT min(id) FROM temas')->fetchColumn();
    }

    /** Cria uma postagem já publicada (ou um rascunho) direto no banco. */
    protected function criarPostagem(
        ?int $autorId = null,
        string $status = 'publicada',
        string $titulo = 'Título original',
        string $conteudo = 'Conteúdo original',
        ?int $temaId = null,
    ): int {
        $stmt = self::$pdo->prepare("INSERT INTO postagens (autor_id, titulo, conteudo, tema_id, status, publicada_em)
            VALUES (?, ?, ?, ?, ?, CASE WHEN ? = 'publicada' THEN now() END)
            RETURNING id");
        $stmt->execute([$autorId ?? $this->usuarioId, $titulo, $conteudo, $temaId ?? $this->temaId(), $status, $status]);
        return (int) $stmt->fetchColumn();
    }

    protected function postagem(int $id): array
    {
        $stmt = self::$pdo->prepare('SELECT titulo, conteudo, status, versao, excluida_em FROM postagens WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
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
