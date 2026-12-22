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
    /** Os blocos que ainda saem sem movimento (tickets 08 a 11). */
    public const BLOCOS_QUE_FALTAM = array('D', 'E', 'G', 'H', 'K');
    /** C031 dataNFRecebidaSPED e dataNFRecebidaLancarSPED (fiscal.php:18-28); o resto é a data de entrada. */
    private const DATAS_DA_NOTA_RECEBIDA = array('2' => 'T013_Data_Emissao', '3' => 'T013_Data_Entrada_Estoque');

    /** @var list<string> o que falta no cadastro */
    public array $pendencias = array();
    /** @var array<int|string, string> o código de cada produto citado, pelo id */
    public array $produtos = array();
    /** @var array<int|string, true> as unidades citadas, pelo id */
    public array $unidades = array();
    /** @var array<int|string, string> as informações complementares citadas (0450), pelo código */
    public array $informacoes = array();
    /** @var array<int|string, string> as observações citadas (0460), pelo código */
    public array $observacoes = array();
    /** A data que põe a nota recebida no período, e a que sai escrita nela. */
    public readonly string $dataDaNotaRecebida;
    public readonly string $dataLancada;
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
        $this->dataDaNotaRecebida = self::DATAS_DA_NOTA_RECEBIDA[$opcoes['dataNFRecebidaSPED'] ?? ''] ?? 'T013_Data_Entrada';
        $this->dataLancada = self::DATAS_DA_NOTA_RECEBIDA[$opcoes['dataNFRecebidaLancarSPED'] ?? ''] ?? 'T013_Data_Entrada';
        $this->casas = (int) ($opcoes['CasasDecimaisSPED'] ?? 2);
    }

    /** @throws LeituraFalhou */
    public function gerar(): string
    {
        // O bloco 0 é montado por último, porque cadastra o que os outros citam, e sai primeiro.
        $blocos = array(...self::semMovimento('B'), ...BlocoC::linhas($this));
        foreach (self::BLOCOS_QUE_FALTAM as $bloco) {
            array_push($blocos, ...self::semMovimento($bloco));
        }
        array_push($blocos, ...Bloco1::linhas($this));
        return implode("\r\n", self::encerrar(array_merge(Bloco0::linhas($this), $blocos))) . "\r\n";
    }

    /**
     * As linhas, com todo valor em texto: a consulta preparada devolve inteiro nas colunas numéricas.
     *
     * @return list<array<string, ?string>>
     * @throws LeituraFalhou
     */
    public function ler(string $sql, array $valores): array
    {
        $linhas = $this->banco->consultar($sql, $valores);
        if (!is_array($linhas)) {
            throw new LeituraFalhou();
        }
        return array_map(static fn (array $linha): array => array_map(static fn (mixed $valor): ?string => $valor === null ? null : (string) $valor, $linha), $linhas);
    }

    /** Início, fim e empresa, para a coluna de data sem hora. */
    public function dias(): array
    {
        return array($this->pedido['dataInicial'], $this->pedido['dataFinal'], $this->empresa);
    }

    /** O mesmo, para a coluna com hora. */
    public function horas(): array
    {
        return array($this->pedido['dataInicial'] . ' 00:00:00', $this->pedido['dataFinal'] . ' 23:59:59', $this->empresa);
    }

    public function valor(mixed $numero): string
    {
        return Texto::decimal($numero, $this->casas);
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
