<?php

function texto($valor): string
{
    return is_string($valor) && mb_check_encoding($valor, 'UTF-8')
        ? str_replace("\0", '', $valor)
        : '';
}

function escapar($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirecionar(string $destino): never
{
    header('Location: ' . $destino, true, 303);
    exit;
}

function paginaErro(int $codigo, string $titulo, string $mensagem): never
{
    http_response_code($codigo);
    require __DIR__ . '/header.php';
    ?>
    <section class="linha estado-vazio">
        <h1><?= escapar($titulo) ?></h1>
        <p><?= escapar($mensagem) ?></p>
        <a class="btn" href="index.php">Voltar ao início</a>
    </section>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}

function dataPublicacao(string $data, string $formato = 'd/m/Y'): string
{
    return (new DateTimeImmutable($data))
        ->setTimezone(new DateTimeZone('America/Sao_Paulo'))
        ->format($formato);
}

function resumoPostagem(string $conteudo, int $limite = 155): string
{
    $resumo = trim(preg_replace('/\s+/u', ' ', $conteudo));
    if (mb_strlen($resumo) <= $limite) {
        return $resumo;
    }

    $trecho = mb_substr($resumo, 0, $limite);
    $ultimoEspaco = mb_strrpos($trecho, ' ');
    if ($ultimoEspaco !== false && $ultimoEspaco >= $limite * 0.75) {
        $trecho = mb_substr($trecho, 0, $ultimoEspaco);
    }

    return rtrim($trecho, ' ,.;:') . '…';
}

