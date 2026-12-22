<?php

namespace Fx\Prog\Fis\Ncmcadastro;

use Fx\Dominio\Fiscal\ReformaTributaria;
use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** As regras da D005 (src/hardness3/configuracoes/D005.php) e o par CST e classificação da reforma. */
final class Regras extends Base
{
    /** CST => a classificação dela. */
    private const REFORMA = array(
        'D005_Situacao_Tributaria_CBS_IBS' => 'D005_Classificacao_Tributaria_CBS_IBS',
        'D005_Situacao_Tributaria_CBS_IBS_Regular' => 'D005_Classificacao_Tributaria_CBS_IBS_Regular',
    );

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $reforma = new ReformaTributaria();
        $erros = array();
        foreach (self::REFORMA as $cstCampo => $classificacaoCampo) {
            $enviados = array_intersect_key($pedido->campos, array($cstCampo => true, $classificacaoCampo => true));
            if ($enviados === array()) {
                continue;
            }
            if (count($enviados) === 1 && (string) $pedido->acaoId !== '') {
                // A célula manda um campo só: o outro do par é o gravado.
                $linhas = $contexto->banco?->consultar("SELECT {$cstCampo}, {$classificacaoCampo} FROM D005 WHERE D005_Id = ? LIMIT 1", array($pedido->acaoId));
                if (!is_array($linhas) || !isset($linhas[0])) {
                    $erros[(string) array_key_first($enviados)] = 'Não foi possível conferir a CST com a classificação.';
                    continue;
                }
                $enviados += $linhas[0];
            }
            $cst = self::texto($enviados[$cstCampo] ?? '');
            $classificacao = self::texto($enviados[$classificacaoCampo] ?? '');
            if ($cst !== '' && !$reforma->existeCst($cst)) {
                $erros[$cstCampo] = 'CST fora da tabela oficial da Reforma.';
            } elseif ($classificacao !== '' && !$reforma->pertence($classificacao, $cst)) {
                $erros[$classificacaoCampo] = "A classificação {$classificacao} não é da CST escolhida.";
            }
        }
        return $erros;
    }

    /** A NCM antiga sem ST: o campo não aparece, então a gravação põe o padrão em vez de recusar. */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        return array('valores' => self::texto($valores['D005_Flag_ST'] ?? 'N') === '' ? array('D005_Flag_ST' => 'N') : array());
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array(self::regraNasEmpresas($id));
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array(self::regraNasEmpresas($id));
    }

    /** FIS003::cadastrarNCM (FIS003.php:13-27): a D149 que faltar em cada empresa; as que existem ficam. */
    private static function regraNasEmpresas(string $id): string
    {
        $id = (int) $id;
        return "INSERT INTO D149 (D149_D005_Id, D149_C004_Id) SELECT {$id}, C004_Id FROM C004"
            . " WHERE NOT EXISTS (SELECT 1 FROM D149 WHERE D149_D005_Id = {$id} AND D149_C004_Id = C004_Id)";
    }

    private static function texto(mixed $valor): string
    {
        return is_array($valor) ? '' : trim((string) $valor);
    }
}
