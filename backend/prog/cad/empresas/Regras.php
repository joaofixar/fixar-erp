<?php

namespace Fx\Prog\Cad\Empresas;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Seguranca\Permissoes;
use Fx\Framework\Tela\Regras as Base;

/**
 * As regras da ficha da empresa. As de campo vêm de src/hardness3/configuracoes/C004.php.
 */
class Regras extends Base
{
    public const SO_A_CONTA_63 = 'Só a conta 63 inclui empresa.';

    public const TIPO_DANFE = 'Selecione Retrato ou Paisagem para o DANFE RTC.';

    public const USAR_DANFE_RTC = 'Selecione se a empresa utiliza o DANFE RTC.';
    public const EMITENTE = 'Selecione o tipo de emitente do MDF-e.';
    public const SEGURADORA = 'A seguradora não é desta empresa.';
    public const APOLICE = 'A apólice não é da seguradora escolhida.';
    public const VEICULO = 'O veículo não é desta empresa.';

    /** Só a conta 63 inclui (cad031/grid.php:58-63); alterar segue a C029 57 da tela. */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $incluindo = $pedido->acaoId === null || $pedido->acaoId === '';
        return $incluindo && $contexto->usuario !== Permissoes::ROOT ? self::SO_A_CONTA_63 : null;
    }

    /**
     * A empresa nova nasce semeada, como no CAD031::inserirAposC004 (bibliotecas/classes/CAD031.php:12-43):
     * um D009 por produto, as UFs com código IBGE, a C020 copiada da primeira e uma D149 por NCM.
     * O legado faz as NCMs pelo FIS003::cadastrarNCM, que também completa as outras empresas; aqui
     * só a nova.
     */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        if (!ctype_digit($id)) {
            return array();
        }
        return array(
            "INSERT INTO D009 (D009_C004_Id, D009_D049_Id, D009_Data_Cadastro, D009_Flag_Ativo) SELECT {$id}, D049_Id, CURRENT_DATE, 'S' FROM D049"
                . " WHERE NOT EXISTS (SELECT 1 FROM D009 WHERE D009_D049_Id = D049_Id AND D009_C004_Id = {$id})",
            "INSERT INTO D053 (D053_C004_Id, D053_D018_Id, D053_UF) SELECT {$id}, D018_Id, D018_UF FROM D018 WHERE D018_Codigo_IBGE IS NOT NULL",
            "INSERT INTO C020 (C020_C004_Id, C020_Versao_NFe) SELECT {$id}, C020_Versao_NFe FROM C020 WHERE C020_Id = (SELECT MIN(C020_Id) FROM C020)",
            "INSERT INTO D149 (D149_D005_Id, D149_C004_Id) SELECT D005_Id, {$id} FROM D005"
                . " WHERE NOT EXISTS (SELECT 1 FROM D149 WHERE D149_D005_Id = D005_Id AND D149_C004_Id = {$id})",
        );
    }

    /** C004.php:112 e :115. Só o campo que veio: a edição na célula manda só a Ordem acesso. */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $erros = array();
        $campos = $pedido->campos;
        if (array_key_exists('C004_Tipo_DANFE', $campos) && !in_array($campos['C004_Tipo_DANFE'], array('V', 'H'), true)) {
            $erros['C004_Tipo_DANFE'] = self::TIPO_DANFE;
        }
        if (array_key_exists('C004_Flag_Usar_DANFE_RTC', $campos) && !in_array($campos['C004_Flag_Usar_DANFE_RTC'], array('N', 'S'), true)) {
            $erros['C004_Flag_Usar_DANFE_RTC'] = self::USAR_DANFE_RTC;
        }
        // C004.php:44: quem tem a C029 242 não grava a empresa sem o tipo de emitente.
        if (array_key_exists('C004_Flag_Emitente', $campos) && (string) $campos['C004_Flag_Emitente'] === '' && $contexto->pode(242)) {
            $erros['C004_Flag_Emitente'] = self::EMITENTE;
        }
        return $erros + self::mdfe($contexto, $pedido);
    }

    /**
     * Seguradora e veículo da própria empresa, apólice da seguradora escolhida: o legado só oferecia
     * esses (form.php:345-350, form_func-ajax.php:15), mas não conferia o que chegava.
     */
    private static function mdfe(Contexto $contexto, Pedido $pedido): array
    {
        $campos = $pedido->campos;
        $empresa = (string) ($pedido->acaoId ?? '');
        $seguradora = (string) ($campos['C004_D172_Id'] ?? '');
        // campo => [SQL que acha o registro, valores, mensagem]
        $conferir = array(
            'C004_D172_Id' => array('SELECT D172_Id FROM D172 WHERE D172_Id = ? AND D172_C004_Id = ?', array($empresa), self::SEGURADORA),
            'C004_D173_Id' => array('SELECT D173_Id FROM D173 WHERE D173_Id = ? AND D173_D172_Id = ?', array($seguradora), self::APOLICE),
            'C004_D170_Id' => array('SELECT D170_Id FROM D170 WHERE D170_Id = ? AND D170_C004_Id = ?', array($empresa), self::VEICULO),
        );
        $erros = array();
        foreach ($conferir as $campo => [$sql, $valores, $mensagem]) {
            $valor = (string) ($campos[$campo] ?? '');
            if ($valor === '' || $contexto->banco === null) {
                continue;
            }
            $linhas = $contexto->banco->consultar($sql, array_merge(array($valor), $valores));
            if (!is_array($linhas) || $linhas === array()) {
                $erros[$campo] = $mensagem;
            }
        }
        return $erros;
    }
}
