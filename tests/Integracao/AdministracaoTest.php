<?php

/** T06 (parte de contas): RF17, RF20 e RNF14. */
final class AdministracaoTest extends BancoDeTeste
{
    private int $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->criarUsuario('admin');
    }

    private function situacao(int $id): string
    {
        $stmt = self::$pdo->prepare('SELECT situacao FROM usuarios WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetchColumn();
    }

    private function bloquear(int $administrador, int $alvo, string $motivo = 'Spam repetido'): ?string
    {
        return alterarSituacaoConta(self::$pdo, $administrador, $alvo, true, $motivo);
    }

    public function testSoOPapelAdminDaAcessoAoPainel(): void
    {
        $this->assertFalse(ehAdministrador(consultarUsuarioAtivo(self::$pdo, $this->usuarioId)));
        $this->assertTrue(ehAdministrador(consultarUsuarioAtivo(self::$pdo, $this->admin)));
        $this->assertFalse(ehAdministrador(null));
    }

    public function testAdministradorBloqueiaContaComMotivoERegistraEvento(): void
    {
        $this->assertNull($this->bloquear($this->admin, $this->usuarioId, 'Publicou spam'));
        $this->assertSame('bloqueada', $this->situacao($this->usuarioId));

        $evento = listarEventos(self::$pdo, 'usuario', $this->usuarioId)[0];
        $this->assertSame('bloquear_conta', $evento['acao']);
        $this->assertSame('Publicou spam', $evento['motivo']);
        $this->assertSame('outro', $evento['administrador']);
        $this->assertNotNull($evento['criado_em']);
    }

    public function testContaBloqueadaPerdeASessaoEOLogin(): void
    {
        $this->bloquear($this->admin, $this->usuarioId);
        $this->assertNull(consultarUsuarioAtivo(self::$pdo, $this->usuarioId));
        $this->assertNull(autenticar(self::$pdo, $this->usuario()['email'], 'senha-correta'));
    }

    public function testDesbloquearDevolveOAcesso(): void
    {
        $this->bloquear($this->admin, $this->usuarioId);
        $this->assertNull(alterarSituacaoConta(self::$pdo, $this->admin, $this->usuarioId, false, 'Revisado'));

        $this->assertSame('ativa', $this->situacao($this->usuarioId));
        $this->assertSame($this->usuarioId, autenticar(self::$pdo, $this->usuario()['email'], 'senha-correta'));
        $this->assertSame(['desbloquear_conta', 'bloquear_conta'], array_column(listarEventos(self::$pdo, 'usuario', $this->usuarioId), 'acao'));
    }

    public function testMotivoEObrigatorio(): void
    {
        $this->assertNotNull($this->bloquear($this->admin, $this->usuarioId, "  \n "));
        $this->assertSame('ativa', $this->situacao($this->usuarioId));
        $this->assertSame([], listarEventos(self::$pdo, 'usuario', $this->usuarioId));
    }

    public function testUsuarioComumNaoBloqueiaNinguem(): void
    {
        $outro = $this->criarUsuario();
        $this->assertNotNull($this->bloquear($this->usuarioId, $outro));
        $this->assertSame('ativa', $this->situacao($outro));
    }

    public function testAdministradorNaoBloqueiaAPropriaConta(): void
    {
        $this->assertSame('Você não pode bloquear a própria conta.', $this->bloquear($this->admin, $this->admin));
        $this->assertSame('ativa', $this->situacao($this->admin));
    }

    public function testAdministradorBloqueadoPerdeOsPoderes(): void
    {
        $segundoAdmin = $this->criarUsuario('admin');
        $this->assertNull($this->bloquear($this->admin, $segundoAdmin));

        $this->assertSame('Seu acesso administrativo não está ativo.', $this->bloquear($segundoAdmin, $this->usuarioId));
        $this->assertSame('ativa', $this->situacao($this->usuarioId));
    }

    public function testNaoRepeteBloqueioNemDesbloqueia(): void
    {
        $this->assertSame('A conta não está bloqueada.', alterarSituacaoConta(self::$pdo, $this->admin, $this->usuarioId, false, 'x'));
        $this->bloquear($this->admin, $this->usuarioId);
        $this->assertSame('A conta já está bloqueada.', $this->bloquear($this->admin, $this->usuarioId));
        $this->assertCount(1, listarEventos(self::$pdo, 'usuario', $this->usuarioId));
    }

    public function testContaInexistenteERecusada(): void
    {
        $this->assertSame('Conta não encontrada.', $this->bloquear($this->admin, PHP_INT_MAX));
    }

    public function testListaDeContasFiltraPorTextoESituacao(): void
    {
        $email = $this->usuario()['email'];
        $this->assertSame([$this->usuarioId], array_map('intval', array_column(listarContas(self::$pdo, $email), 'id')));
        $this->assertSame([], listarContas(self::$pdo, $email, 'bloqueada'));

        $this->bloquear($this->admin, $this->usuarioId);
        $this->assertCount(1, listarContas(self::$pdo, $email, 'bloqueada'));
    }
}
