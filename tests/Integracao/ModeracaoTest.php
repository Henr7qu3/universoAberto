<?php

/** T06 (parte de moderação): RF18, RF20, RN07 e RNF14. */
final class ModeracaoTest extends BancoDeTeste
{
    private int $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->criarUsuario('admin');
    }

    private function remover(string $tipo, int $id, int $quem = 0, string $motivo = 'Conteúdo ofensivo'): ?string
    {
        return moderarConteudo(self::$pdo, $quem ?: $this->admin, $tipo, $id, $motivo);
    }

    private function statusComentario(int $id): string
    {
        $stmt = self::$pdo->prepare('SELECT status FROM comentarios WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetchColumn();
    }

    public function testAdministradorRemovePostagemDeOutroAutor(): void
    {
        $postagem = $this->criarPostagem();
        $this->assertNull($this->remover('postagem', $postagem));

        $this->assertSame([], consultarPublicacoes(self::$pdo, $postagem));
        $this->assertNotContains($postagem, array_map('intval', array_column(consultarPublicacoes(self::$pdo), 'id')));
        $this->assertSame('removida', $this->postagem($postagem)['status']);
        $this->assertNotNull($this->postagem($postagem)['excluida_em']);
    }

    public function testEventoLigaAutorAdministradorDataEMotivo(): void
    {
        $postagem = $this->criarPostagem();
        $this->remover('postagem', $postagem, motivo: 'Discurso de ódio');

        $evento = listarEventos(self::$pdo, 'postagem', $postagem)[0];
        $this->assertSame('remover_postagem', $evento['acao']);
        $this->assertSame('Discurso de ódio', $evento['motivo']);
        $this->assertSame('outro', $evento['administrador']);
        $this->assertSame('teste', $evento['alvo_autor']);
        $this->assertSame('Título original', $evento['alvo_nome']);
        $this->assertNotNull($evento['criado_em']);
    }

    public function testRemoverPostagemOcultaSeusComentarios(): void
    {
        $postagem = $this->criarPostagem();
        criarComentario(self::$pdo, $this->criarUsuario(), $postagem, 'Um comentário');

        $this->remover('postagem', $postagem);
        $this->assertSame([], consultarComentarios(self::$pdo, $postagem));
    }

    public function testAdministradorRemoveComentario(): void
    {
        $postagem = $this->criarPostagem();
        $comentario = criarComentario(self::$pdo, $this->usuarioId, $postagem, 'Comentário ofensivo');

        $this->assertNull($this->remover('comentario', $comentario));
        $this->assertSame([], consultarComentarios(self::$pdo, $postagem));
        $this->assertSame('removido', $this->statusComentario($comentario));
        $this->assertSame('teste', listarEventos(self::$pdo, 'comentario', $comentario)[0]['alvo_autor']);
    }

    public function testMotivoEObrigatorio(): void
    {
        $postagem = $this->criarPostagem();
        $this->assertSame('Informe o motivo da ação.', $this->remover('postagem', $postagem, motivo: ' '));
        $this->assertSame('publicada', $this->postagem($postagem)['status']);
        $this->assertSame([], listarEventos(self::$pdo, 'postagem', $postagem));
    }

    public function testUsuarioComumNaoModera(): void
    {
        $postagem = $this->criarPostagem($this->criarUsuario());
        $comentario = criarComentario(self::$pdo, $this->outrosUsuarios[1], $postagem, 'Oi');

        $this->assertNotNull($this->remover('postagem', $postagem, $this->usuarioId));
        $this->assertNotNull($this->remover('comentario', $comentario, $this->usuarioId));
        $this->assertSame('publicada', $this->postagem($postagem)['status']);
        $this->assertSame('disponivel', $this->statusComentario($comentario));
    }

    public function testAdministradorBloqueadoNaoModera(): void
    {
        $segundoAdmin = $this->criarUsuario('admin');
        alterarSituacaoConta(self::$pdo, $this->admin, $segundoAdmin, true, 'Teste');

        $postagem = $this->criarPostagem();
        $this->assertSame('Seu acesso administrativo não está ativo.', $this->remover('postagem', $postagem, $segundoAdmin));
        $this->assertSame('publicada', $this->postagem($postagem)['status']);
    }

    public function testNaoRemoveRascunhoNemRepeteRemocao(): void
    {
        $rascunho = $this->criarPostagem(status: 'rascunho');
        $this->assertNotNull($this->remover('postagem', $rascunho));

        $postagem = $this->criarPostagem();
        $this->remover('postagem', $postagem);
        $this->assertNotNull($this->remover('postagem', $postagem));
        $this->assertCount(1, listarEventos(self::$pdo, 'postagem', $postagem));
    }

    public function testAutorNaoEditaNemExcluiPostagemRemovida(): void
    {
        $postagem = $this->criarPostagem();
        $this->remover('postagem', $postagem);

        $this->assertNull(consultarPublicacaoDoAutor(self::$pdo, $this->usuarioId, $postagem));
        $this->assertFalse(excluirPublicacao(self::$pdo, $this->usuarioId, $postagem));
        $this->assertSame('removida', $this->postagem($postagem)['status']);
    }

    public function testAdministradorNaoEditaTextoDeTerceiros(): void
    {
        $postagem = $this->criarPostagem();
        $edicao = ['id' => $postagem, 'versao' => 1, 'titulo' => 'Alterado', 'conteudo' => 'x', 'tema_id' => (string) $this->temaId()];

        $this->assertNull(editarPublicacao(self::$pdo, $this->admin, $edicao));
        $comentario = criarComentario(self::$pdo, $this->usuarioId, $postagem, 'Original');
        $this->assertFalse(editarComentario(self::$pdo, $this->admin, $comentario, 'Alterado'));
    }
}
