<?php

namespace Fx\Dominio\Fiscal;

/**
 * A alíquota e a redução do ICMS próprio de um item de venda, reescritas do CAD002::retornaICMS
 * (CAD002.php:4039-4389) para os tipos 2/3 (o que vai para a nota) e 22/33 (o "oculto", que ignora
 * a isenção da empresa e da CFOP para a observação da nota). O IPV (tipo 1) não entra: só a
 * formação de preço o usa.
 *
 * Ordem de decisão, a primeira que vale:
 *  1. isento pela empresa, pela CFOP (D = isento quando a CST é 40/41/50), pelo grupo tributário
 *     do cliente (D020) ou pelo produto: zero;
 *  2. venda para cliente isento na venda, ou compra de fornecedor isento: zero;
 *  3. mercadoria importada (origem 1, 2, 3 ou 8) para outra UF: a alíquota de importado da
 *     tabela de ICMS (D053), a 1 para não contribuinte e a 2 para contribuinte;
 *  4. a alíquota do produto (D009), do cliente (D024) ou da CFOP (D006), com a redução de cada um;
 *  5. a alíquota da UF (D053): 1 para quem não tem inscrição, 2 para contribuinte. O legado cruza
 *     as reduções (a 2 com a alíquota 1 e vice-versa), e isso fica como está.
 * Depois a redução da CFOP manda, a isenção zera de novo, a CST 51 (D059 8) não reduz no oculto e
 * o documento ACP 3 zera tudo.
 *
 * A origem que vale é a do item. O legado ignorava a origem 0 do item e voltava à do cadastro
 * (if ($origemProduto) com '0'), o que dava alíquota de importado a item nacional.
 */
final class Icms
{
    /**
     * @param array<string, mixed> $dados empresa (C004_Flag_Isento_ICMS, C004_D018_Id), cliente
     *   (D024_*, D020_Flag_ICMS, D053_* da UF do cliente), CFOP (D006_*), produto (D009_*) e origem
     * @return array{aliquota: float, reducao: float, fonte: string} a fonte diz de onde veio a alíquota (Trilha)
     */
    public static function calcular(array $dados, string $origem, string $documento, bool $oculto): array
    {
        $isentoEmpresa = (string) ($dados['C004_Flag_Isento_ICMS'] ?? '') === '1';
        $isentoCfop = (string) ($dados['D006_Flag_Isento_ICMS'] ?? '');
        if ($oculto) {
            $isentoEmpresa = false;
            $isentoCfop = 'N';
        }
        $cst = (string) ($dados['D006_D059_Id'] ?? '');
        if ($isentoCfop === 'D' && in_array($cst, array('5', '6', '7'), true)) {
            $isentoCfop = 'S';
        }
        $isentoGrupo = (string) ($dados['D020_Flag_ICMS'] ?? '') === 'S';
        $isentoProduto = (string) ($dados['D009_Flag_Isento_ICMS_Venda'] ?? '') === '1';
        $operacao = (string) ($dados['D006_Flag_Venda_Compra_Outros'] ?? '');
        $inscricao = (string) ($dados['D024_Inscricao_Estadual'] ?? '');
        $semInscricao = $inscricao === '' || $inscricao === 'ISENTO';
        $pessoa = (string) ($dados['D024_Flag_Pessoa_Fisica_Juridica'] ?? '');
        $importado = in_array($origem, array('1', '2', '3', '8'), true)
            && (string) ($dados['D024_D018_Id'] ?? '') !== (string) ($dados['C004_D018_Id'] ?? '')
            && $isentoCfop !== 'S';

        $aliquota = 0.0;
        $reducao = 0.0;
        $fonte = '';
        $isento = $isentoEmpresa || $isentoCfop === 'S' || $isentoGrupo || $isentoProduto;
        if ($isento) {
            $fonte = match (true) {
                $isentoEmpresa => 'isento: empresa isenta de ICMS (C004_Flag_Isento_ICMS)',
                $isentoCfop === 'S' => 'isento: a CFOP isenta o ICMS (D006_Flag_Isento_ICMS)',
                $isentoGrupo => 'isento: grupo tributário do cliente (D020_Flag_ICMS)',
                default => 'isento: produto isento na venda (D009_Flag_Isento_ICMS_Venda)',
            };
        } elseif ($operacao === 'V' && (string) ($dados['D024_Flag_Isento_ICMS_Venda'] ?? '') === 'S') {
            $fonte = 'isento: cliente isento na venda (D024_Flag_Isento_ICMS_Venda)';
        } elseif ($operacao === 'C' && (string) ($dados['D024_Flag_Isento_ICMS'] ?? '') === '1') {
            $fonte = 'isento: fornecedor isento na compra (D024_Flag_Isento_ICMS)';
        } elseif ($importado && ($semInscricao || $pessoa === 'F')) {
            $aliquota = (float) ($dados['D053_Aliquota_ICMS_Importado'] ?? 0);
            $fonte = 'importado para outra UF, sem inscrição: ICMS da UF (D053_Aliquota_ICMS_Importado)';
        } elseif ($importado && (!$semInscricao || $pessoa === 'J')) {
            $aliquota = (float) ($dados['D053_Aliquota_ICMS_Importado_2'] ?? 0);
            $fonte = 'importado para outra UF, contribuinte: ICMS da UF (D053_Aliquota_ICMS_Importado_2)';
        } elseif ((float) ($dados['D009_Aliquota_ICMS_Venda'] ?? 0) > 0) {
            $aliquota = (float) $dados['D009_Aliquota_ICMS_Venda'];
            $reducao = (float) ($dados['D009_Percentual_Reducao_ICMS_Venda'] ?? 0);
            $fonte = 'alíquota própria do produto na empresa (D009_Aliquota_ICMS_Venda), passa por cima de cliente, CFOP e UF';
        } elseif ((float) ($dados['D024_Aliquota_ICMS'] ?? 0) > 0) {
            $aliquota = (float) $dados['D024_Aliquota_ICMS'];
            $reducao = (float) ($dados['D024_Percentual_Reducao_ICMS'] ?? 0);
            $fonte = 'alíquota própria do cliente (D024_Aliquota_ICMS), passa por cima de CFOP e UF';
        } elseif ((float) ($dados['D006_Aliquota_ICMS'] ?? 0) > 0) {
            $aliquota = (float) $dados['D006_Aliquota_ICMS'];
            $reducao = (float) ($dados['D006_Percentual_Reducao_ICMS'] ?? 0);
            $fonte = 'alíquota própria da CFOP (D006_Aliquota_ICMS), passa por cima da UF';
        } elseif ($semInscricao) {
            $aliquota = (float) ($dados['D053_Aliquota_ICMS_1'] ?? 0);
            $reducao = (float) ($dados['D053_Percentual_Reducao_ICMS_2'] ?? 0);
            $fonte = 'ICMS da UF para quem não tem inscrição (D053_Aliquota_ICMS_1, redução da coluna 2)';
        } else {
            $aliquota = (float) ($dados['D053_Aliquota_ICMS_2'] ?? 0);
            $reducao = (float) ($dados['D053_Percentual_Reducao_ICMS_1'] ?? 0);
            $fonte = 'ICMS da UF para contribuinte (D053_Aliquota_ICMS_2, redução da coluna 1)';
        }

        if ($documento === '3') {
            return array('aliquota' => 0.0, 'reducao' => 0.0, 'fonte' => 'documento sem nota (ACP 3): tudo zero');
        }
        if ((float) ($dados['D006_Percentual_Reducao_ICMS'] ?? 0) > 0) {
            $reducao = (float) $dados['D006_Percentual_Reducao_ICMS'];
            $fonte .= '; redução da CFOP (D006_Percentual_Reducao_ICMS) manda';
        }
        if ($isento) {
            $aliquota = 0.0;
            $reducao = 0.0;
        }
        if ($cst === '8' && $oculto) {
            $reducao = 0.0;
        }
        return array('aliquota' => $aliquota, 'reducao' => $reducao, 'fonte' => $fonte);
    }
}
