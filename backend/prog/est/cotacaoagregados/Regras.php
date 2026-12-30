<?php

namespace Fx\Prog\Est\Cotacaoagregados;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Est\Cotacaoprodutos\Itens;

/**
 * O agregado é de um item de cotação da empresa. O legado não totaliza ao gravar o agregado, só ao
 * abrir a ficha de totais (form.php:1695-1699); aqui o item e a cotação se totalizam a cada gravação.
 */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT 1 FROM T202 JOIN T219 ON T219_Id = T202_T219_Id JOIN T218 ON T218_Id = T219_T218_Id'
            . ' WHERE T202_Id = ' . $id . ' AND T218_C004_Id = ' . $contexto->empresa) : null;
        return is_array($linhas) && $linhas !== array();
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return self::totais($contexto, $id);
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return self::totais($contexto, $id);
    }

    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return self::doItem($contexto, (string) ($registro['T202_T219_Id'] ?? ''));
    }

    private static function totais(Contexto $contexto, string $id): array
    {
        $linhas = $contexto->banco?->consultar('SELECT T202_T219_Id FROM T202 WHERE T202_Id = ' . $id);
        return self::doItem($contexto, is_array($linhas) ? (string) ($linhas[0]['T202_T219_Id'] ?? '') : '');
    }

    private static function doItem(Contexto $contexto, string $item): array
    {
        $linhas = ctype_digit($item) ? $contexto->banco?->consultar('SELECT T219_T218_Id FROM T219 WHERE T219_Id = ' . $item) : null;
        $cotacao = is_array($linhas) ? (string) ($linhas[0]['T219_T218_Id'] ?? '') : '';
        return ctype_digit($cotacao) ? array(Itens::totalizar((string) $item), "CALL T218_Gravar_Totalizacao_3('" . $cotacao . "')") : array();
    }
}
