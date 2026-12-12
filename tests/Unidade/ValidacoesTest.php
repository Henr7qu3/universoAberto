<?php

use PHPUnit\Framework\TestCase;

final class ValidacoesTest extends TestCase
{
    private const TEMAS = [1 => 'Ciência', 2 => 'Cultura'];

    private function postagem(string $titulo, string $conteudo, string $tema): array
    {
        return ['titulo' => $titulo, 'conteudo' => $conteudo, 'tema_id' => $tema];
    }

    public function testRascunhoPodeFicarIncompleto(): void
    {
        $this->assertSame([], validarPostagem($this->postagem('', '', ''), self::TEMAS, false));
    }

    public function testPublicacaoExigeTituloConteudoETema(): void
    {
        $erros = validarPostagem($this->postagem('  ', "\n", ''), self::TEMAS, true);
        $this->assertCount(3, $erros);
    }

    public function testPublicacaoValidaNaoGeraErros(): void
    {
        $this->assertSame([], validarPostagem($this->postagem('Título', 'Texto', '2'), self::TEMAS, true));
    }

    public function testTemaForaDaListaERecusado(): void
    {
        $erros = validarPostagem($this->postagem('Título', 'Texto', '99'), self::TEMAS, true);
        $this->assertSame(['Selecione um tema da lista.'], $erros);
    }

    public function testTituloAcimaDoLimiteERecusadoMesmoEmRascunho(): void
    {
        $erros = validarPostagem($this->postagem(str_repeat('a', LIMITE_TITULO + 1), '', ''), self::TEMAS, false);
        $this->assertCount(1, $erros);
    }

    public function testComentarioVazioOuSoComEspacosERecusado(): void
    {
        $this->assertNotNull(validarComentario(''));
        $this->assertNotNull(validarComentario(normalizarComentario("  \r\n\t ")));
        $this->assertNull(validarComentario('Ótimo texto!'));
    }

    public function testComentarioAcimaDoLimiteERecusado(): void
    {
        $this->assertNull(validarComentario(str_repeat('é', LIMITE_COMENTARIO)));
        $this->assertNotNull(validarComentario(str_repeat('é', LIMITE_COMENTARIO + 1)));
    }

    public function testTermosDaBuscaSemRepeticaoNemEspacosExtras(): void
    {
        $this->assertSame([], termosDaBusca("   \t "));
        $this->assertSame(['caderno', 'Cidade'], termosDaBusca('  caderno   Cidade CADERNO '));
        $this->assertCount(MAXIMO_TERMOS, termosDaBusca('a b c d e f g h i j k'));
    }

    public function testEscaparLikeNeutralizaCuringas(): void
    {
        $this->assertSame('100\\%', escaparLike('100%'));
        $this->assertSame('a\\_b', escaparLike('a_b'));
        $this->assertSame('c:\\\\x', escaparLike('c:\\x'));
    }

    public function testIdPositivo(): void
    {
        $this->assertSame(7, idPositivo('7'));
        $this->assertNull(idPositivo('0'));
        $this->assertNull(idPositivo('-3'));
        $this->assertNull(idPositivo('7abc'));
        $this->assertNull(idPositivo(null));
    }

    public function testNormalizarTelefone(): void
    {
        $this->assertSame('35999998888', normalizarTelefone('(35) 99999-8888'));
        $this->assertSame('+5535999998888', normalizarTelefone('+55 35 99999-8888'));
        $this->assertNull(normalizarTelefone('123'));
        $this->assertNull(normalizarTelefone('35 9999a-8888'));
        $this->assertNull(normalizarTelefone('1234567890123456'));
    }

    public function testCodigoTemSeisDigitos(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $this->assertMatchesRegularExpression('/^\d{6}$/D', gerarCodigoTelefone());
        }
    }

    public function testMascaraMostraSoOsQuatroUltimosDigitos(): void
    {
        $this->assertSame('•••• 8888', mascararTelefone('35999998888'));
    }

    public function testEscaparNeutralizaHtml(): void
    {
        $this->assertSame('&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;', escapar("<script>alert('x')</script>"));
    }

    public function testResumoCortaEmPalavraInteira(): void
    {
        $resumo = resumoPostagem(str_repeat('palavra ', 40), 30);
        $this->assertStringEndsWith('…', $resumo);
        $this->assertLessThanOrEqual(31, mb_strlen($resumo));
        $this->assertStringNotContainsString('  ', $resumo);
    }
}
