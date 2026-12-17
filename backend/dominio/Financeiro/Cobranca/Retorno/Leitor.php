<?php

namespace Fx\Dominio\Financeiro\Cobranca\Retorno;

/**
 * Lê o arquivo de retorno CNAB de cobrança e devolve o Arquivo no formato comum. Descobre o
 * banco e o layout pelo próprio arquivo: o 400 traz o banco nas posições 77-79 do header, o 240
 * nas posições 1-3. Bancos lidos: Itaú 400, Santander 400, Banco do Brasil 400 e 240.
 *
 * Os leitores seguem os layouts do legado (bibliotecas/layouts_remessa/{341,033,001}/retorno_*.php)
 * e os manuais dos bancos, sem os enganos de posição do legado (o IOF do BB 400, o número do
 * documento do Santander).
 */
final class Leitor
{
    public static function ler(string $conteudo): Arquivo
    {
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo) ?? $conteudo;
        $linhas = array();
        foreach (preg_split('/\r\n|\r|\n/', $conteudo) ?: array() as $linha) {
            if (trim($linha) !== '') {
                $linhas[] = $linha;
            }
        }
        if (count($linhas) < 2) {
            throw new ArquivoInvalido('O arquivo está vazio ou não é um retorno de cobrança.');
        }
        // Há banco que corta os brancos do fim da linha: o layout sai do conteúdo, não da largura.
        $largura = strlen($linhas[0]);
        if ($largura <= 400 && str_starts_with($linhas[0], '02RETORNO')) {
            $layout = '400';
            $banco = substr(str_pad($linhas[0], 400), 76, 3);
        } elseif ($largura <= 240 && preg_match('/^\d{3}00000/', $linhas[0]) === 1) {
            $layout = '240';
            $banco = substr($linhas[0], 0, 3);
            if (substr(str_pad($linhas[0], 240), 142, 1) !== '2') {
                throw new ArquivoInvalido('Este arquivo é uma remessa, não um retorno.');
            }
        } else {
            throw new ArquivoInvalido('O arquivo não é um retorno CNAB 240 ou 400.');
        }
        $tamanho = (int) $layout;
        $linhas = array_map(static fn (string $l): string => str_pad(substr($l, 0, $tamanho), $tamanho), $linhas);
        return match ($banco . '/' . $layout) {
            '341/400' => Itau400::ler($linhas),
            '033/400' => Santander400::ler($linhas),
            '001/400' => BancoDoBrasil400::ler($linhas),
            '001/240' => BancoDoBrasil240::ler($linhas),
            default => throw new ArquivoInvalido('O retorno do banco ' . $banco . ' (CNAB ' . $layout . ') ainda não é lido pelo sistema.'),
        };
    }
}
