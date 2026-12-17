<?php

namespace Fx\Prog\Est\Ordemtrocas;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/**
 * A troca é da OC da empresa. Na inclusão, a empresa (T222_C004_Id, o hidden de form.php:2809).
 * O incluirProdutoTroca (EST016.php:2528-2565) não totaliza; a ficha totaliza ao gravar e ao
 * excluir, como a cotação. O legado inclui uma troca nova mesmo ao editar (form.php:2847); aqui altera.
 */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar(
            'SELECT 1 FROM T222 JOIN T224 ON T224_Id = T222_T224_Id WHERE T222_Id = ' . $id . ' AND T224_C004_Id = ' . $contexto->empresa
        ) : null;
        return is_array($linhas) && $linhas !== array();
    }

    /**
     * est016CampoProcuraProdutoTroca (form_func-js.php:73-84): marca, descrição e o D041_Valor_Base
     * que o SELECT * de atualizarCamposProdutos devolve (form_func-ajax.php:323-335). A formatação
     * desse preço está comentada no ajax (411).
     */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        $produto = (string) ($valores['T222_D009_Id'] ?? '');
        if ($campo !== 'T222_D009_Id' || !ctype_digit($produto)) {
            return array();
        }
        $linhas = $contexto->banco?->consultar(
            'SELECT D082_Marca, D001_Descricao_Produto, D041_Valor_Base FROM D009'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D082 ON D082_Id = D049_D082_Id LEFT JOIN D041 ON D041_D049_Id = D049_Id'
            . ' WHERE D009_Id = ' . $produto . ' AND D009_C004_Id = ' . $contexto->empresa
        );
        $linha = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if (!is_array($linha) || !array_key_exists('D082_Marca', $linha)) {
            return array();
        }
        $preenchido = array(
            'fx_Marca' => (string) ($linha['D082_Marca'] ?? ''),
            'fx_Descricao' => (string) ($linha['D001_Descricao_Produto'] ?? ''),
        );
        if (array_key_exists('D041_Valor_Base', $linha) && $linha['D041_Valor_Base'] !== null && $linha['D041_Valor_Base'] !== '') {
            $preenchido['T222_Valor_Preco_Unitario'] = number_format((float) $linha['D041_Valor_Base'], 2, ',', '.');
        }
        return array('valores' => $preenchido);
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array_merge(
            array('UPDATE T222 SET T222_C004_Id = ' . $contexto->empresa . ' WHERE T222_Id = ' . $id),
            self::totalizar($contexto, $id),
        );
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return self::totalizar($contexto, $id);
    }

    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return self::chamada((string) ($registro['T222_T224_Id'] ?? ''));
    }

    /** @return list<string> */
    private static function totalizar(Contexto $contexto, string $id): array
    {
        $linhas = $contexto->banco?->consultar('SELECT T222_T224_Id FROM T222 WHERE T222_Id = ' . $id);
        return self::chamada(is_array($linhas) ? (string) ($linhas[0]['T222_T224_Id'] ?? '') : '');
    }

    /** @return list<string> */
    private static function chamada(string $ordem): array
    {
        return ctype_digit($ordem) ? array("CALL T224_Gravar_Totalizacao_3('" . $ordem . "')") : array();
    }
}
