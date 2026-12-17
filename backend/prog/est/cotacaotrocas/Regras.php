<?php

namespace Fx\Prog\Est\Cotacaotrocas;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/**
 * A troca é da cotação da empresa. Na inclusão, a empresa da troca (T222_C004_Id, o hidden de
 * form.php:1281). A cotação se totaliza a cada gravação, como a ficha de totais do legado ao abrir
 * (form.php:1695-1699). O legado inclui uma troca nova mesmo ao editar (form.php:1319); aqui altera.
 */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT 1 FROM T222 JOIN T218 ON T218_Id = T222_T218_Id WHERE T222_Id = ' . $id . ' AND T218_C004_Id = ' . $contexto->empresa) : null;
        return is_array($linhas) && $linhas !== array();
    }

    /**
     * A marca do produto escolhido (est015CampoProcuraProdutoTroca, form_func-js.php:80-95). O valor que
     * o JS lê (D041_Valor_Base) o atualizarCamposProdutos não devolve: lá ele fica vazio, aqui também.
     */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        $produto = (string) ($valores['T222_D009_Id'] ?? '');
        if ($campo !== 'T222_D009_Id' || !ctype_digit($produto)) {
            return array();
        }
        $linhas = $contexto->banco?->consultar('SELECT D082_Marca FROM D009 LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D082 ON D082_Id = D049_D082_Id'
            . ' WHERE D009_Id = ' . $produto . ' AND D009_C004_Id = ' . $contexto->empresa);
        return is_array($linhas) && isset($linhas[0]) ? array('valores' => array('fx_Marca' => (string) $linhas[0]['D082_Marca'])) : array();
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array_merge(array('UPDATE T222 SET T222_C004_Id = ' . $contexto->empresa . ' WHERE T222_Id = ' . $id), self::totais($contexto, $id));
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return self::totais($contexto, $id);
    }

    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        $cotacao = (string) ($registro['T222_T218_Id'] ?? '');
        return ctype_digit($cotacao) ? array("CALL T218_Gravar_Totalizacao_3('" . $cotacao . "')") : array();
    }

    private static function totais(Contexto $contexto, string $id): array
    {
        $linhas = $contexto->banco?->consultar('SELECT T222_T218_Id FROM T222 WHERE T222_Id = ' . $id);
        $cotacao = is_array($linhas) ? (string) ($linhas[0]['T222_T218_Id'] ?? '') : '';
        return ctype_digit($cotacao) ? array("CALL T218_Gravar_Totalizacao_3('" . $cotacao . "')") : array();
    }
}
