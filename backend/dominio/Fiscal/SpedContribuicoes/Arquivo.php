<?php

namespace Fx\Dominio\Fiscal\SpedContribuicoes;

use Fx\Dominio\Fiscal\SpedFiscal\Leitura;
use Fx\Dominio\Fiscal\SpedFiscal\LeituraFalhou;
use Fx\Dominio\Fiscal\SpedFiscal\Texto;
use Fx\Framework\Banco\Conexao;

/**
 * O arquivo do SPED Contribuições de uma empresa, portado de src/hardness3/bibliotecas/SPED/EFD. O layout do
 * Hardness é o contrato: registros, ordem, casas decimais e CRLF. Só lê. As filiais do mesmo arquivo ficam
 * fora: o campo está escondido no formulário do Hardness (form.php:34).
 */
final class Arquivo
{
    use Leitura;

    /** Os blocos que ainda saem sem movimento (tickets 15 e 16). */
    public const BLOCOS_QUE_FALTAM = array('D', 'M');

    /** @var list<string> o que falta no cadastro */
    public array $pendencias = array();
    /** @var array<int|string, string> o código de cada conta contábil citada, pelo id */
    public array $contas = array();
    /** @var array<int|string, true> o que os outros blocos citam, pelo id, na ordem em que aparece */
    public array $participantes = array();
    public array $unidades = array();
    public array $produtos = array();
    public array $naturezas = array();
    public array $centros = array();
    public bool $temDocumento = false;
    /** @var array<string, ?string> a C004 com o estado e a cidade */
    public array $matriz = array();
    public string $cnpj = '';

    /**
     * @param array<string, string> $opcoes a C031 da empresa da sessão
     * @param array<string, string> $pedido os campos da tela, com as datas em aaaa-mm-dd
     */
    public function __construct(
        private readonly Conexao $banco,
        public readonly int $empresa,
        array $opcoes,
        public readonly array $pedido,
    ) {
        $this->escolherDatas($opcoes);
    }

    /** @throws LeituraFalhou */
    public function gerar(): string
    {
        $this->matriz = $this->ler(
            'SELECT C004_Id, C004_Nome_Empresa, C004_Cnpj, C004_Numero_Suframa, D018_UF, D020_Codigo_IBGE, C004_Flag_Natureza_Pessoa_Juridica, C004_Flag_Tipo_Atividade, C004_Flag_Incidencia_Tributaria,'
            . ' C004_Flag_Metodo_Apropriacao_Credito, C004_Flag_Tipo_Contribuicao FROM C004 LEFT JOIN D018 ON D018_Id = C004_D018_Id LEFT JOIN D020 ON D020_Id = C004_D020_Id WHERE C004_Id = ?',
            array($this->empresa),
        )[0] ?? throw new LeituraFalhou();
        $this->cnpj = Texto::codigo($this->matriz['C004_Cnpj']);
        // O bloco 0 é montado por último, porque cadastra o que os outros citam, e sai primeiro.
        $blocos = array(...BlocoA::linhas($this), ...BlocoC::linhas($this));
        foreach (self::BLOCOS_QUE_FALTAM as $bloco) {
            array_push($blocos, '|' . $bloco . '001|1|', '|' . $bloco . '990|2|');
        }
        array_push($blocos, '|P001|1|', '|P990|2|', '|1001|1|', '|1990|2|', '|9001|0|');
        return implode("\r\n", self::encerrar(array_merge(Bloco0::linhas($this), $blocos))) . "\r\n";
    }

    /** A nota emitida no período que a pessoa não tirou do SPED Contribuições. Pede dias() e o LEFT JOIN da T007A. */
    public static function emitida(): string
    {
        return "T007_Data_Emissao >= ? AND T007_Data_Emissao <= ? AND T007_C004_Id = ? AND T007_Flag_Cancelada != 'S' AND IFNULL(T007A_Flag_Escritura_Sped_Contribuicoes, 'S') = 'S'";
    }

    /** O mesmo da recebida, já no estoque. Pede horas() e o LEFT JOIN da T013A. */
    public function recebida(): string
    {
        return "{$this->dataDaNotaRecebida} >= ? AND {$this->dataDaNotaRecebida} <= ? AND T013_C004_Id = ? AND T013_Flag_Cancelada != 'S' AND T013_Flag_Estoque_Finalizado = 'S' AND IFNULL(T013A_Flag_Escritura_Sped_Contribuicoes, 'S') = 'S'";
    }

    /** As linhas de um cadastro, na ordem dos ids. O %1$s da consulta recebe os marcadores, no IN e no FIELD. */
    public function citados(string $sql, array $ids): array
    {
        return $ids === array() ? array() : $this->ler(sprintf($sql, implode(', ', array_fill(0, count($ids), '?'))), array(...$ids, ...$ids));
    }

    /** O bloco 9 (contribuicoes.php:62-90). O total de 9900 sai sem contar os três últimos, como no Hardness. */
    private static function encerrar(array $linhas): array
    {
        $totais = array_count_values(array_map(static fn (string $linha): string => explode('|', $linha, 3)[1], $linhas));
        foreach ($totais as $registro => $quantidade) {
            $linhas[] = '|9900|' . $registro . '|' . $quantidade . '|';
        }
        array_push($linhas, '|9900|9990|1|', '|9900|9999|1|', '|9900|9900|' . count($totais) . '|', '|9990|' . (count($totais) + 6) . '|');
        $linhas[] = '|9999|' . (count($linhas) + 1) . '|';
        return $linhas;
    }
}
