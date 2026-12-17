<?php

namespace Fx\Prog\Est\Cotacaoservicos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/**
 * EST015::insereServico (src/hardness3/bibliotecas/classes/EST015.php:1221-1261): o total do serviço é
 * o valor vezes a quantidade. Os processos (D113) e materiais (D114) do cadastro não são copiados: a
 * T146 e a T152 ligam ao serviço do orçamento de venda (T146_T145_Id, T152_T145_Id) e não têm a coluna
 * T146_T223_Id ou T152_T223_Id que o legado grava. Como a ficha de totais do legado, que totaliza ao
 * abrir (form.php:1695-1699), a cotação se totaliza a cada gravação.
 */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT 1 FROM T223 JOIN T218 ON T218_Id = T223_T218_Id WHERE T223_Id = ' . $id . ' AND T218_C004_Id = ' . $contexto->empresa) : null;
        return is_array($linhas) && $linhas !== array();
    }

    /** O atualizarCamposServicos (src/hardness3/prog/ven/ven001/form_func-ajax.php:252) que a pesquisa chama. */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        $servico = (string) ($valores['T223_D112_Id'] ?? '');
        if ($campo !== 'T223_D112_Id' || !ctype_digit($servico)) {
            return array();
        }
        $linhas = $contexto->banco?->consultar('SELECT D112_Titulo, D112_Descricao, D112_Tempo_Estimado, D112_Valor_Unitario, D112_D110_Id FROM D112 WHERE D112_Id = ' . $servico);
        $d = is_array($linhas) ? ($linhas[0] ?? null) : null;
        return $d === null ? array() : array('valores' => array(
            'T223_Titulo' => (string) $d['D112_Titulo'],
            'T223_Descricao' => (string) $d['D112_Descricao'],
            'T223_Tempo_Estimado' => (string) $d['D112_Tempo_Estimado'],
            'T223_Valor_Unitario' => number_format((float) $d['D112_Valor_Unitario'], 2, ',', '.'),
            'T223_D110_Id' => (string) $d['D112_D110_Id'],
        ));
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return self::totais($contexto, $id);
    }

    /** O legado só refaz o total ao incluir; aqui também ao alterar valor ou quantidade. */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return self::totais($contexto, $id);
    }

    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return self::cotacao((string) ($registro['T223_T218_Id'] ?? ''));
    }

    private static function totais(Contexto $contexto, string $id): array
    {
        $linhas = $contexto->banco?->consultar('SELECT T223_T218_Id FROM T223 WHERE T223_Id = ' . $id);
        return array_merge(
            array('UPDATE T223 SET T223_Valor_Total = (T223_Valor_Unitario*T223_Quantidade) WHERE T223_Id = ' . $id),
            self::cotacao(is_array($linhas) ? (string) ($linhas[0]['T223_T218_Id'] ?? '') : ''),
        );
    }

    private static function cotacao(string $cotacao): array
    {
        return ctype_digit($cotacao) ? array("CALL T218_Gravar_Totalizacao_3('" . $cotacao . "')") : array();
    }
}
