<?php

/** T01: RF01 e RNF05. */
final class AutenticacaoTest extends BancoDeTeste
{
    public function testCredenciaisValidasAutenticam(): void
    {
        $this->assertSame($this->usuarioId, autenticar(self::$pdo, $this->usuario()['email'], 'senha-correta'));
    }

    public function testSenhaErradaNaoAutentica(): void
    {
        $this->assertNull(autenticar(self::$pdo, $this->usuario()['email'], 'senha-errada'));
    }

    public function testCincoErrosBloqueiamPorDezMinutos(): void
    {
        $email = $this->usuario()['email'];
        for ($i = 0; $i < 5; $i++) {
            autenticar(self::$pdo, $email, 'senha-errada');
        }
        $this->assertNull(autenticar(self::$pdo, $email, 'senha-correta'));

        self::$pdo->prepare("UPDATE usuarios SET login_bloqueado_ate = now() - interval '1 second' WHERE id = ?")
            ->execute([$this->usuarioId]);
        $this->assertSame($this->usuarioId, autenticar(self::$pdo, $email, 'senha-correta'));
    }

    public function testContaBloqueadaNaoAutentica(): void
    {
        self::$pdo->prepare("UPDATE usuarios SET situacao = 'bloqueada' WHERE id = ?")->execute([$this->usuarioId]);
        $this->assertNull(autenticar(self::$pdo, $this->usuario()['email'], 'senha-correta'));
    }

    public function testEmailDuplicadoERecusadoPeloBanco(): void
    {
        $this->expectException(PDOException::class);
        self::$pdo->prepare("INSERT INTO usuarios (nome, apelido, email, senha_hash) VALUES ('X', 'x', ?, 'h')")
            ->execute([strtoupper($this->usuario()['email'])]);
    }
}
