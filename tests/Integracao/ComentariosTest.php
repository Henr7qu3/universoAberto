<?php

/** T04 (parte de comentários): RF03, RF06, RF07 e RF21. */
final class ComentariosTest extends BancoDeTeste
{
    public function testComentarioValidoFicaLigadoAoAutorEAPostagem(): void
    {
        $postagem = $this->criarPostagem($this->criarUsuario());
        $id = criarComentario(self::$pdo, $this->usuarioId, $postagem, 'Gostei do texto.');

        $comentarios = consultarComentarios(self::$pdo, $postagem);
        $this->assertCount(1, $comentarios);
        $this->assertSame($id, (int) $comentarios[0]['id']);
        $this->assertSame($this->usuarioId, (int) $comentarios[0]['autor_id']);
        $this->assertSame('Gostei do texto.', $comentarios[0]['conteudo']);
    }

    public function testBancoRecusaComentarioSoComEspacos(): void
    {
        $this->expectException(PDOException::class);
        criarComentario(self::$pdo, $this->usuarioId, $this->criarPostagem(), "  \n\t ");
    }

    public function testNaoComentaEmRascunhoNemEmPostagemExcluida(): void
    {
        $rascunho = $this->criarPostagem(status: 'rascunho');
        $this->assertNull(criarComentario(self::$pdo, $this->usuarioId, $rascunho, 'Oi'));

        $publicada = $this->criarPostagem();
        excluirPublicacao(self::$pdo, $this->usuarioId, $publicada);
        $this->assertNull(criarComentario(self::$pdo, $this->usuarioId, $publicada, 'Oi'));
    }

    public function testComentariosAparecemEmOrdemDeCriacao(): void
    {
        $postagem = $this->criarPostagem();
        $primeiro = criarComentario(self::$pdo, $this->usuarioId, $postagem, 'Primeiro');
        $segundo = criarComentario(self::$pdo, $this->criarUsuario(), $postagem, 'Segundo');

        $this->assertSame([$primeiro, $segundo], array_map('intval', array_column(consultarComentarios(self::$pdo, $postagem), 'id')));
    }

    public function testAutorEditaOProprioComentario(): void
    {
        $postagem = $this->criarPostagem();
        $id = criarComentario(self::$pdo, $this->usuarioId, $postagem, 'Texto antigo');

        $this->assertTrue(editarComentario(self::$pdo, $this->usuarioId, $id, 'Texto novo'));
        $comentario = consultarComentarios(self::$pdo, $postagem)[0];
        $this->assertSame('Texto novo', $comentario['conteudo']);
    }

    public function testOutraContaNaoEditaNemExclui(): void
    {
        $postagem = $this->criarPostagem();
        $id = criarComentario(self::$pdo, $this->usuarioId, $postagem, 'Meu comentário');
        $outro = $this->criarUsuario();

        $this->assertNull(consultarComentarioDoAutor(self::$pdo, $outro, $id));
        $this->assertFalse(editarComentario(self::$pdo, $outro, $id, 'Alterado'));
        $this->assertFalse(excluirComentario(self::$pdo, $outro, $id));
        $this->assertSame('Meu comentário', consultarComentarios(self::$pdo, $postagem)[0]['conteudo']);
    }

    public function testAutorExcluiOProprioComentario(): void
    {
        $postagem = $this->criarPostagem();
        $id = criarComentario(self::$pdo, $this->usuarioId, $postagem, 'Vou apagar');

        $this->assertTrue(excluirComentario(self::$pdo, $this->usuarioId, $id));
        $this->assertSame([], consultarComentarios(self::$pdo, $postagem));
        $this->assertFalse(excluirComentario(self::$pdo, $this->usuarioId, $id));
        $this->assertFalse(editarComentario(self::$pdo, $this->usuarioId, $id, 'Voltei'));
    }

    public function testExcluirPostagemOcultaSeusComentarios(): void
    {
        $postagem = $this->criarPostagem();
        $id = criarComentario(self::$pdo, $this->criarUsuario(), $postagem, 'Comentário de outra conta');

        excluirPublicacao(self::$pdo, $this->usuarioId, $postagem);
        $this->assertSame([], consultarComentarios(self::$pdo, $postagem));
        $this->assertNull(consultarComentarioDoAutor(self::$pdo, $this->outrosUsuarios[0], $id));
    }
}
