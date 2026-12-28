<?php

namespace Fx\Prog\Est\Ordemprodutos;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Gravacao;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Est\Ordemservicos\Copias;
use Fx\Prog\Est\Ordens\Regras as DaOrdem;

/**
 * O item da OC: a inclusão do EST016::incluirProduto (src/hardness3/bibliotecas/classes/EST016.php:2574-2990),
 * a edição do est016FormProdutosEditar (form.php:1455-1460) e os gatilhos e a trava da configuracoes/T225.php.
 *
 * Dos gatilhos da T225 rodam a totalização do item e da OC, o CFOP do item na OC sem CFOP e, na edição, o
 * preço sem desconto e o original iguais ao digitado (T225.php:84-90), como na cotação.
 * Diferença: na inclusão o desconto sobre o preço de tabela fica no item; o insertAfter do legado
 * (T225.php:53-58) põe o digitado como original e zera o percentual logo depois de gravar.
 * Os serviços do produto (D135 na T230, EST016.php:2970-3062) entram aqui, sem o veículo (T231).
 * Ficam de fora: o desconto e o IPV da inclusão (parte 4), o T189 (o legado grava T189_T225_Id, que não
 * existe), o controle de produto do pedido (C031 controleProdutoPedido), a alçada da OC
 * (aplicarAlcadaOC, ticket 25) e o reprocessamento das OCs dos pedidos.
 */
final class Regras extends Base
{
    /** As observações se mudam mesmo com a OC travada (T225.php:178-180). */
    private const OBSERVACOES = array('T225_Observacao_Entrega', 'T225_Observacao');

    public function pertence(Contexto $contexto, string $id): bool
    {
        return Itens::daEmpresa($contexto, $id) !== null;
    }

    /** restricaoTravar (T225.php:125-181). */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        if ($contexto->banco === null) {
            return null;
        }
        $id = (string) $pedido->acaoId;
        if ($id === '') {
            return self::travaDaInclusao($contexto, (string) ($pedido->campos['T225_T224_Id'] ?? ''));
        }
        if (!ctype_digit($id)) {
            return null;
        }
        $pares = array_diff_key(Gravacao::pares((new Formulario())->definicao($contexto), $pedido->campos, 'T225'), array_flip(self::OBSERVACOES));
        if ($pares === array()) {
            return null;
        }
        $iguais = array();
        foreach ($pares as $coluna => $valor) {
            $iguais[] = '(COALESCE(' . $coluna . ", '') = COALESCE(" . $valor . ", '')) AS " . $coluna;
        }
        $linhas = $contexto->banco->consultar('SELECT ' . implode(', ', $iguais) . ' FROM T225 WHERE T225_Id = ' . $id);
        $comparado = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        $mudados = array_keys(array_filter($comparado, static fn ($igual): bool => (string) $igual !== '1'));
        if ($mudados === array()) {
            return null;
        }
        $trava = self::trava($contexto, $id);
        $quantidade = (float) (Validacao::convertido('moeda', (string) ($pedido->campos['T225_Quantidade'] ?? ''), 3) ?? 0);
        foreach ($mudados as $campo) {
            $motivo = self::motivo($trava, (string) $campo, $quantidade);
            if ($motivo !== null) {
                return $motivo;
            }
        }
        return null;
    }

    /** restricaoTravar com operação excluir. */
    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return ctype_digit($id) ? self::motivo(self::trava($contexto, $id), '', 0.0) : null;
    }

    /** Ao escolher o produto, o que o JS da OC preenche (atualizarCamposProdutos). Na gravação, nada. */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        if ($campo !== 'T225_D009_Id') {
            return array();
        }
        return Itens::doProduto($contexto, (string) ($valores['T225_D009_Id'] ?? ''), (string) ($valores['T225_T224_Id'] ?? ''));
    }

    /**
     * incluirProduto (EST016.php:2583-2900): empresa, fornecedor, código, marca, estoque, custo, pesos e
     * cubagem do produto; o preço de tabela (cad002RetornaPrecoCompra) como original e o desconto sobre
     * ele; o código no fornecedor; as alíquotas (atualizarAliquotasProduto); a totalização do item e da
     * OC (2955-2967) e a renumeração.
     */
    public function depoisDeIncluir(Contexto $contexto, string $id): array|false
    {
        $linhas = $contexto->banco?->consultar('SELECT T225_T224_Id, T225_D009_Id, T224_D024_Id, T224_Flag_Lista_Preco, D009_D049_Id, D009_Quantidade_Estoque_Liquido, D009_Valor_Custo_Unitario'
            . ' FROM T225 JOIN T224 ON T224_Id = T225_T224_Id LEFT JOIN D009 ON D009_Id = T225_D009_Id WHERE T225_Id = ' . $id);
        $item = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($item === null) {
            return false;
        }
        $tabela = Itens::precoDeCompra($contexto, (string) $item['T225_D009_Id'], (string) ($item['T224_Flag_Lista_Preco'] ?? ''), (string) $item['T224_D024_Id']);
        $t = Literal::texto(number_format($tabela, 4, '.', ''));
        // 2715-2735: com preço de tabela, o desconto é o do digitado sobre ele; sem, o digitado é o original.
        $desconto = $tabela > 0
            ? ' T225_Percentual_Desconto = (1 - T225_Valor_Preco_Unitario / ' . $t . ') * 100, T225_Valor_Desconto_Unitario = ' . $t . ' * (T225_Valor_Preco_Unitario / 100),'
            : ' T225_Percentual_Desconto = 0, T225_Valor_Desconto_Unitario = 0,';
        $original = $tabela > 0 ? $t : 'T225_Valor_Preco_Unitario';
        // A D009 vem lida: o gatilho da T225 grava nela e não aceita a tabela neste UPDATE (Itens::saldo).
        $numero = static fn (string $coluna): string => is_numeric($item[$coluna] ?? null) ? (string) $item[$coluna] : 'NULL';
        return array_merge(
            array(
                'UPDATE T225 JOIN T224 ON T224_Id = T225_T224_Id LEFT JOIN D049 ON D049_Id = ' . (int) ($item['D009_D049_Id'] ?? 0)
                . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id SET T225_C004_Id = ' . $contexto->empresa . ', T225_D024_Id = T224_D024_Id, T225_Item = 9999,'
                . ' T225_Codigo_Produto = D001_Codigo_Produto, T225_D082_Id = D049_D082_Id, T225_Quantidade_Estoque = ' . $numero('D009_Quantidade_Estoque_Liquido') . ','
                . ' T225_Valor_Custo_Unitario = ' . $numero('D009_Valor_Custo_Unitario') . ', T225_Peso_Unitario = D001_Peso_Unitario_Kg, T225_Peso_Bruto = D001_Peso_Unitario_Bruto,'
                . " T225_Cubagem_Unitaria = D001_Cubagem_Unitaria, T225_Flag_Status = '',"
                . ' T225_Valor_Preco_Sem_Desconto_Unitario = T225_Valor_Preco_Unitario, T225_Valor_Preco_Original = ' . $original . ','
                . ' T225_Valor_Preco_Original_Bruto = ' . $original . ',' . $desconto
                . ' T225_Percentual_Desconto_Bruto = T225_Percentual_Desconto, T225_Valor_Desconto_Unitario_Bruto = T225_Valor_Desconto_Unitario'
                // 2808-2813: o preço bruto só com a C031 precopadraoVendaProduto bruto.
                . ($contexto->configuracao('precopadraoVendaProduto') === 'bruto' ? ', T225_Valor_Preco_Bruto = T225_Valor_Preco_Unitario' : '')
                . ' WHERE T225_Id = ' . $id,
            ),
            Itens::codigoNoFornecedor($id),
            self::aliquotas($contexto, $id),
            array(
                "CALL T225_Gravar_Totalizacao('" . $id . "')",
                // insertAfter (T225.php:62).
                'UPDATE T224 JOIN T225 ON T225_T224_Id = T224_Id SET T224_D006_Id = T225_D006_Id WHERE T225_Id = ' . $id . ' AND (T224_D006_Id IS NULL OR T224_D006_Id <= 0)',
            ),
            // A cópia do D135 entra antes da totalização da OC: o T224_Gravar_Totalizacao_3 lê o T230.
            Copias::doProduto($contexto, (string) $item['T225_T224_Id'], $id, (string) $item['T225_D009_Id']),
            Itens::refazerOrdem((string) $item['T225_T224_Id']),
        );
    }

    /** updateAfter (T225.php:83-107): o preço sem desconto e o original, a totalização e o código no fornecedor. */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array_merge(
            array(
                'UPDATE T225 SET T225_Valor_Preco_Sem_Desconto_Unitario = T225_Valor_Preco_Unitario, T225_Valor_Preco_Original = T225_Valor_Preco_Unitario,'
                . ' T225_Valor_Desconto_Unitario = ((T225_Valor_Preco_Original*(T225_Valor_Preco_Unitario/100))),'
                . ' T225_Percentual_Desconto = ((1-(T225_Valor_Preco_Unitario/T225_Valor_Preco_Original))*100) WHERE T225_Id = ' . $id,
                "CALL T225_Gravar_Totalizacao('" . $id . "')",
            ),
            Itens::refazerOrdem(Itens::ordemDoItem($contexto, $id)),
            Itens::codigoNoFornecedor($id),
        );
    }

    /** deleteBefore (T225.php:109-117) totaliza a OC; aqui depois, com o item fora. */
    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return Itens::refazerOrdem((string) ($registro['T225_T224_Id'] ?? ''));
    }

    /** As alíquotas; erro (produto sem dados fiscais) deixa o item com o que veio, como o legado. */
    private static function aliquotas(Contexto $contexto, string $id): array
    {
        $aliquotas = Aliquotas::doItem($contexto, $id);
        return $aliquotas['erro'] === '' ? $aliquotas['passos'] : array();
    }

    /** T225.php:135-148: incluir na OC aprovada só com a alçada 4 (a C029 199 não vale); com pedido, nunca. */
    private static function travaDaInclusao(Contexto $contexto, string $ordem): ?string
    {
        if (!ctype_digit($ordem)) {
            return null;
        }
        $linhas = $contexto->banco?->consultar('SELECT T224_Flag_Status, (SELECT COUNT(*) FROM T005 WHERE T005_T224_Id = T224_Id) AS pedidos FROM T224 WHERE T224_Id = ' . $ordem);
        $l = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($l === null) {
            return null;
        }
        if ((int) ($l['pedidos'] ?? 0) > 0) {
            return DaOrdem::COM_PEDIDO;
        }
        return !in_array((string) ($l['T224_Flag_Status'] ?? ''), array('0', '', '2'), true) && $contexto->alcada !== 4 ? DaOrdem::APROVADA : null;
    }

    /** O que trava o item $id: a OC aprovada, o pedido gerado e a NF-e travada com a quantidade dela. */
    private static function trava(Contexto $contexto, string $id): array
    {
        $linhas = $contexto->banco?->consultar("SELECT T224_Flag_Status,"
            . ' (SELECT COUNT(*) FROM T005 WHERE T005_T224_Id = T224_Id) AS pedidos,'
            . " (SELECT T013_Numero_Nota_Fiscal FROM T013 JOIN T014 ON T014_T013_Id = T013_Id WHERE T014_T225_Id = T225_Id AND T013_Flag_Travar_Nota = 'S' LIMIT 1) AS nota,"
            . " (SELECT SUM(T014_Quantidade) FROM T013 JOIN T014 ON T014_T013_Id = T013_Id WHERE T014_T225_Id = T225_Id AND T013_Flag_Travar_Nota = 'S') AS quantidadeNota"
            . ' FROM T225 JOIN T224 ON T224_Id = T225_T224_Id WHERE T225_Id = ' . $id);
        $l = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        // Consulta que falha trava: sem ela não se sabe se a OC está livre.
        $falha = !is_array($linhas);
        $aprovada = $l !== array() && !in_array((string) ($l['T224_Flag_Status'] ?? ''), array('0', '', '2'), true)
            && $contexto->alcada !== 4 && !$contexto->pode(199);
        return array('falha' => $falha, 'aprovada' => $aprovada, 'pedido' => (int) ($l['pedidos'] ?? 0) > 0,
            'nota' => (string) ($l['nota'] ?? ''), 'quantidadeNota' => (float) ($l['quantidadeNota'] ?? 0));
    }

    /** O retorno do restricaoTravar para um campo: cada teste sobrescreve o anterior, como no legado. */
    private static function motivo(array $trava, string $campo, float $quantidade): ?string
    {
        if ($trava['falha']) {
            return Itens::FALHA;
        }
        $motivo = $trava['aprovada'] ? DaOrdem::APROVADA : null;
        if ($trava['pedido']) {
            $motivo = DaOrdem::COM_PEDIDO;
        }
        if ($trava['quantidadeNota'] > 0) {
            if ($campo === 'T225_Quantidade') {
                $motivo = $quantidade > $trava['quantidadeNota']
                    ? 'Já existe a NF-e ' . $trava['nota'] . ' vinculada a OC, para editar a QTDE é necessário ter a mesma quantidade da nota fiscal.'
                    : null;
            } else {
                $motivo = 'Não é possível alterar OC vinculada a NF-e ' . $trava['nota'] . ' já finalizada.';
            }
        }
        return $motivo;
    }
}
