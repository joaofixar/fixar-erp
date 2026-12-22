<?php

namespace Fx\Dominio\Fiscal\SpedFiscal;

use Fx\Framework\Banco\Conexao;

/**
 * O arquivo do SPED Fiscal, portado de src/hardness3/bibliotecas/SPED/Fiscal. O layout do Hardness é o
 * contrato: registros, ordem, casas decimais e CRLF. Só lê: a baixa do CIAP, que o Hardness fazia aqui
 * (fiscal.php:371-377), não acontece na geração.
 */
final class Arquivo
{
    /** Os blocos que ainda saem sem movimento (tickets 07 a 11). */
    public const BLOCOS_QUE_FALTAM = array('C', 'D', 'E', 'G', 'H', 'K');
    /** C031 dataNFRecebidaSPED (fiscal.php:18-22); o resto é a data de entrada. */
    private const DATA_DA_NOTA_RECEBIDA = array('2' => 'T013_Data_Emissao', '3' => 'T013_Data_Entrada_Estoque');

    /** @var list<string> o que falta no cadastro */
    public array $pendencias = array();
    public readonly string $dataDaNotaRecebida;
    public readonly int $casas;

    /**
     * @param array<string, string> $opcoes a C031 da empresa
     * @param array{dataInicial: string, dataFinal: string, tipoEscrituracao: string, contador: string} $pedido datas em aaaa-mm-dd
     */
    public function __construct(
        private readonly Conexao $banco,
        public readonly int $empresa,
        public readonly array $opcoes,
        public readonly array $pedido,
    ) {
        $this->dataDaNotaRecebida = self::DATA_DA_NOTA_RECEBIDA[$opcoes['dataNFRecebidaSPED'] ?? ''] ?? 'T013_Data_Entrada';
        $this->casas = (int) ($opcoes['CasasDecimaisSPED'] ?? 2);
    }

    /** @throws LeituraFalhou */
    public function gerar(): string
    {
        // O bloco 0 é montado por último, porque cadastra o que os outros citam, e sai primeiro.
        $blocos = self::semMovimento('B');
        foreach (self::BLOCOS_QUE_FALTAM as $bloco) {
            array_push($blocos, ...self::semMovimento($bloco));
        }
        array_push($blocos, ...Bloco1::linhas($this));
        return implode("\r\n", self::encerrar(array_merge(Bloco0::linhas($this), $blocos))) . "\r\n";
    }

    /** @throws LeituraFalhou */
    public function ler(string $sql, array $valores): array
    {
        $linhas = $this->banco->consultar($sql, $valores);
        return is_array($linhas) ? $linhas : throw new LeituraFalhou();
    }

    /** O bloco 9: a contagem de cada registro e do arquivo (fiscal.php:69-101). */
    public static function encerrar(array $linhas): array
    {
        $totais = array_count_values(array_map(static fn (string $linha): string => explode('|', $linha, 3)[1], $linhas));
        $linhas[] = '|9001|0|';
        foreach ($totais as $registro => $quantidade) {
            $linhas[] = '|9900|' . $registro . '|' . $quantidade . '|';
        }
        $do9900 = count($totais) + 4;
        array_push($linhas, '|9900|9001|1|', '|9900|9990|1|', '|9900|9999|1|', '|9900|9900|' . $do9900 . '|', '|9990|' . ($do9900 + 3) . '|');
        $linhas[] = '|9999|' . (count($linhas) + 1) . '|';
        return $linhas;
    }

    private static function semMovimento(string $bloco): array
    {
        return array('|' . $bloco . '001|1|', '|' . $bloco . '990|2|');
    }
}
