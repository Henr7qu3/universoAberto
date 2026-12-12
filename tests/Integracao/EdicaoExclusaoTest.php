<?php

/** T03: RF03, RF05 e RF06. */
final class EdicaoExclusaoTest extends BancoDeTeste
{
    private function edicao(int $id, int $versao, string $titulo = 'Título editado'): array
    {
        return [
            'id' => $id,
            'versao' => $versao,
            'titulo' => $titulo,
            'conteudo' => 'Conteúdo editado',
            'tema_id' => (string) $this->temaId(),
        ];
    }

    public function testListagemPublicaMostraSoPublicadas(): void
    {
        $publicada = $this->criarPostagem();
        $rascunho = $this->criarPostagem(status: 'rascunho');
        $ids = array_column(consultarPublicacoes(self::$pdo), 'id');

        $this->assertContains($publicada, $ids);
        $this->assertNotContains($rascunho, $ids);
        $this->assertSame([], consultarPublicacoes(self::$pdo, $rascunho));
    }

    public function testAutorEditaPublicacao(): void
    {
        $id = $this->criarPostagem();
        $resultado = editarPublicacao(self::$pdo, $this->usuarioId, $this->edicao($id, 1));

        $this->assertSame(2, (int) $resultado['versao']);
        $this->assertSame('Título editado', consultarPublicacoes(self::$pdo, $id)['titulo']);
    }

    public function testOutroUsuarioNaoEdita(): void
    {
        $id = $this->criarPostagem();
        $this->assertNull(editarPublicacao(self::$pdo, $this->criarUsuario(), $this->edicao($id, 1)));
        $this->assertSame('Título original', $this->postagem($id)['titulo']);
    }

    public function testEdicaoAntigaNaoSobrescreveAMaisRecente(): void
    {
        $id = $this->criarPostagem();
        editarPublicacao(self::$pdo, $this->usuarioId, $this->edicao($id, 1, 'Primeira edição'));

        $this->assertNull(editarPublicacao(self::$pdo, $this->usuarioId, $this->edicao($id, 1, 'Edição antiga')));
        $this->assertSame('Primeira edição', $this->postagem($id)['titulo']);
    }

    public function testFalhaNaGravacaoPreservaAVersaoPublica(): void
    {
        $id = $this->criarPostagem();
        try {
            // Título vazio viola a restrição do banco; nada da edição pode ser gravado.
            editarPublicacao(self::$pdo, $this->usuarioId, $this->edicao($id, 1, ''));
            $this->fail('O banco deveria recusar a edição.');
        } catch (PDOException) {
        }

        $postagem = $this->postagem($id);
        $this->assertSame('Título original', $postagem['titulo']);
        $this->assertSame('Conteúdo original', $postagem['conteudo']);
        $this->assertSame(1, (int) $postagem['versao']);
    }

    public function testRascunhoNaoEEditadoComoPublicacao(): void
    {
        $id = $this->criarPostagem(status: 'rascunho');
        $this->assertNull(consultarPublicacaoDoAutor(self::$pdo, $this->usuarioId, $id));
        $this->assertNull(editarPublicacao(self::$pdo, $this->usuarioId, $this->edicao($id, 1)));
    }

    public function testAutorExcluiPublicacao(): void
    {
        $id = $this->criarPostagem();
        $this->assertTrue(excluirPublicacao(self::$pdo, $this->usuarioId, $id));

        $this->assertSame([], consultarPublicacoes(self::$pdo, $id));
        $this->assertNotContains($id, array_column(consultarPublicacoes(self::$pdo), 'id'));
        $this->assertSame('excluida', $this->postagem($id)['status']);
        $this->assertNotNull($this->postagem($id)['excluida_em']);
    }

    public function testOutroUsuarioNaoExclui(): void
    {
        $id = $this->criarPostagem();
        $this->assertFalse(excluirPublicacao(self::$pdo, $this->criarUsuario(), $id));
        $this->assertSame('publicada', $this->postagem($id)['status']);
    }

    public function testExclusaoRepetidaNaoTemEfeito(): void
    {
        $id = $this->criarPostagem();
        excluirPublicacao(self::$pdo, $this->usuarioId, $id);
        $this->assertFalse(excluirPublicacao(self::$pdo, $this->usuarioId, $id));
    }

    public function testPostagemExcluidaNaoPodeSerEditada(): void
    {
        $id = $this->criarPostagem();
        excluirPublicacao(self::$pdo, $this->usuarioId, $id);
        $this->assertNull(editarPublicacao(self::$pdo, $this->usuarioId, $this->edicao($id, 1)));
    }
}
