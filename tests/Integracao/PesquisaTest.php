<?php

/** T05 (parte de pesquisa e filtro): RF10, RF11 e RNF13. */
final class PesquisaTest extends BancoDeTeste
{
    /** Palavra que só existe nas postagens deste teste, para não colidir com outros dados do banco. */
    private string $marca;

    protected function setUp(): void
    {
        parent::setUp();
        $this->marca = 'marca' . bin2hex(random_bytes(5));
    }

    private function ids(array $postagens): array
    {
        return array_map('intval', array_column($postagens, 'id'));
    }

    private function doisTemas(): array
    {
        return array_map('intval', self::$pdo->query('SELECT id FROM temas ORDER BY id LIMIT 2')->fetchAll(PDO::FETCH_COLUMN));
    }

    public function testEncontraPorTituloEPorConteudo(): void
    {
        $peloTitulo = $this->criarPostagem(titulo: "Sobre {$this->marca}");
        $peloConteudo = $this->criarPostagem(conteudo: "Um texto que cita {$this->marca} no meio.");
        $semRelacao = $this->criarPostagem();

        $encontradas = $this->ids(pesquisarPublicacoes(self::$pdo, [$this->marca]));
        $this->assertContains($peloTitulo, $encontradas);
        $this->assertContains($peloConteudo, $encontradas);
        $this->assertNotContains($semRelacao, $encontradas);
    }

    public function testIgnoraMaiusculasEAcentos(): void
    {
        $id = $this->criarPostagem(titulo: "Ciência e {$this->marca}");
        $this->assertSame([$id], $this->ids(pesquisarPublicacoes(self::$pdo, ['CIENCIA', strtoupper($this->marca)])));
    }

    public function testTodasAsPalavrasPrecisamAparecer(): void
    {
        $ambas = $this->criarPostagem(titulo: "{$this->marca} caderno", conteudo: 'Fala de cidade.');
        $this->criarPostagem(titulo: "{$this->marca} caderno", conteudo: 'Fala de outra coisa.');

        $this->assertSame([$ambas], $this->ids(pesquisarPublicacoes(self::$pdo, [$this->marca, 'cidade'])));
    }

    public function testRascunhosEExcluidasNaoAparecem(): void
    {
        $this->criarPostagem(status: 'rascunho', titulo: $this->marca);
        $excluida = $this->criarPostagem(titulo: $this->marca);
        excluirPublicacao(self::$pdo, $this->usuarioId, $excluida);

        $this->assertSame([], pesquisarPublicacoes(self::$pdo, [$this->marca]));
    }

    public function testFiltroPorTemaCombinaComAPalavra(): void
    {
        [$temaA, $temaB] = $this->doisTemas();
        $noTemaA = $this->criarPostagem(titulo: $this->marca, temaId: $temaA);
        $noTemaB = $this->criarPostagem(titulo: $this->marca, temaId: $temaB);
        $this->criarPostagem(titulo: 'Outro assunto', temaId: $temaA);

        $this->assertSame([$noTemaA], $this->ids(pesquisarPublicacoes(self::$pdo, [$this->marca], $temaA)));
        $this->assertSame([$noTemaB], $this->ids(pesquisarPublicacoes(self::$pdo, [$this->marca], $temaB)));
    }

    public function testSoOTemaListaTodasAsPublicacoesDele(): void
    {
        [$temaA, $temaB] = $this->doisTemas();
        $noTemaA = $this->criarPostagem(temaId: $temaA);
        $noTemaB = $this->criarPostagem(temaId: $temaB);

        $resultado = pesquisarPublicacoes(self::$pdo, [], $temaA);
        $this->assertContains($noTemaA, $this->ids($resultado));
        $this->assertNotContains($noTemaB, $this->ids($resultado));
    }

    public function testSemCorrespondenciaRetornaListaVazia(): void
    {
        $this->assertSame([], pesquisarPublicacoes(self::$pdo, [$this->marca . 'inexistente']));
    }

    public function testCuringasDigitadosSaoTratadosComoTexto(): void
    {
        $this->criarPostagem(titulo: $this->marca);
        $this->assertSame([], pesquisarPublicacoes(self::$pdo, [$this->marca, '%']));
        $this->assertSame([], pesquisarPublicacoes(self::$pdo, [$this->marca, '_']));
    }
}
