<?php

/** T02: RF12 e RNF05. */
final class VerificacaoTelefoneTest extends BancoDeTeste
{
    private CaixaDeTeste $caixa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->caixa = new CaixaDeTeste();
        solicitarCodigoTelefone(self::$pdo, $this->usuarioId, '35999998888', $this->caixa);
    }

    public function testContaNovaNaoTemTelefoneConfirmado(): void
    {
        $this->assertFalse(telefoneVerificado($this->usuario()));
    }

    public function testCodigoCorretoConfirmaOTelefone(): void
    {
        $resultado = confirmarCodigoTelefone(self::$pdo, $this->usuarioId, $this->caixa->ultimoCodigo());
        $this->assertSame('confirmado', $resultado);
        $this->assertTrue(telefoneVerificado($this->usuario()));
    }

    public function testCodigoIncorretoNaoConfirma(): void
    {
        $errado = $this->caixa->ultimoCodigo() === '000000' ? '111111' : '000000';
        $this->assertSame('invalido', confirmarCodigoTelefone(self::$pdo, $this->usuarioId, $errado));
        $this->assertFalse(telefoneVerificado($this->usuario()));
    }

    public function testCodigoExpiradoNaoConfirma(): void
    {
        self::$pdo->prepare("UPDATE codigos_telefone SET expira_em = now() - interval '1 second' WHERE usuario_id = ?")
            ->execute([$this->usuarioId]);
        $this->assertSame('expirado', confirmarCodigoTelefone(self::$pdo, $this->usuarioId, $this->caixa->ultimoCodigo()));
        $this->assertFalse(telefoneVerificado($this->usuario()));
    }

    public function testSextaTentativaERecusadaMesmoComCodigoCorreto(): void
    {
        $certo = $this->caixa->ultimoCodigo();
        $errado = $certo === '000000' ? '111111' : '000000';
        for ($i = 0; $i < MAX_TENTATIVAS_CODIGO; $i++) {
            $this->assertSame('invalido', confirmarCodigoTelefone(self::$pdo, $this->usuarioId, $errado));
        }
        $this->assertSame('limite', confirmarCodigoTelefone(self::$pdo, $this->usuarioId, $certo));
        $this->assertFalse(telefoneVerificado($this->usuario()));
    }

    public function testReenvioInvalidaOCodigoAnterior(): void
    {
        $anterior = $this->caixa->ultimoCodigo();
        do {
            solicitarCodigoTelefone(self::$pdo, $this->usuarioId, '35999998888', $this->caixa);
        } while ($this->caixa->ultimoCodigo() === $anterior);

        $this->assertNotSame('confirmado', confirmarCodigoTelefone(self::$pdo, $this->usuarioId, $anterior));
        $this->assertSame('confirmado', confirmarCodigoTelefone(self::$pdo, $this->usuarioId, $this->caixa->ultimoCodigo()));
    }

    public function testTrocaDeNumeroDesfazAConfirmacao(): void
    {
        confirmarCodigoTelefone(self::$pdo, $this->usuarioId, $this->caixa->ultimoCodigo());
        $this->assertTrue(telefoneVerificado($this->usuario()));

        solicitarCodigoTelefone(self::$pdo, $this->usuarioId, '35988887777', $this->caixa);
        $usuario = $this->usuario();
        $this->assertSame('35988887777', $usuario['telefone']);
        $this->assertFalse(telefoneVerificado($usuario));
    }

    public function testCodigoNaoFicaGuardadoEmTextoPuro(): void
    {
        $stmt = self::$pdo->prepare('SELECT codigo_hash FROM codigos_telefone WHERE usuario_id = ?');
        $stmt->execute([$this->usuarioId]);
        $hash = $stmt->fetchColumn();
        $this->assertNotSame($this->caixa->ultimoCodigo(), $hash);
        $this->assertTrue(password_verify($this->caixa->ultimoCodigo(), $hash));
    }
}
