<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Est\Cotacaoprodutos\Itens;

/**
 * O cabeçalho da cotação: a gravação do est015FormOrcamento (src/hardness3/prog/est/est015/form.php:290-411)
 * e os gatilhos da configuracoes/T218.php. As listas do fornecedor seguem só leitura (RECUSA).
 */
final class Regras extends Base
{
    public const RECUSA = 'Aqui a cotação só se consulta: inclua e edite pela aba Cotação Compra do S.R.M.';
    public const FRETE_COM_ITENS = 'Com itens de orçamento ou pedido de venda na cotação, o valor do frete ainda se altera pelo Hardness.';

    /** Só a cotação da empresa da sessão, como a lista (Grade.php). */
    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT T218_Id FROM T218 WHERE T218_Id = ' . $id . ' AND T218_C004_Id = ' . $contexto->empresa);
        return is_array($linhas) && $linhas !== array();
    }

    /**
     * Trocar o frete reprecifica os itens ligados a orçamento ou pedido de venda
     * (EST015::atualizarPrecoNegociado, configuracoes/T218.php:109-121), que ainda não migrou.
     */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $id = (string) $pedido->acaoId;
        if ($id === '' || !ctype_digit($id) || $contexto->banco === null || !array_key_exists('T218_Valor_Frete', $pedido->campos)) {
            return array();
        }
        $linhas = $contexto->banco->consultar('SELECT T218_Valor_Frete,'
            . ' (SELECT COUNT(*) FROM T219 WHERE T219_T218_Id = T218_Id AND (T219_T004_Id > 0 OR T219_T006_Id > 0)) AS ligados'
            . ' FROM T218 WHERE T218_Id = ' . $id);
        $atual = is_array($linhas) ? ($linhas[0] ?? null) : null;
        $enviado = trim((string) $pedido->campos['T218_Valor_Frete']);
        $novo = $enviado === '' ? 0.0 : (float) (Validacao::convertido('moeda', $enviado, 2) ?? 0);
        if ($atual !== null && (int) ($atual['ligados'] ?? 0) > 0 && abs($novo - (float) ($atual['T218_Valor_Frete'] ?? 0)) > 0.004) {
            return array('T218_Valor_Frete' => self::FRETE_COM_ITENS);
        }
        return array();
    }

    /**
     * form.php:349-411: a empresa, o nome e a UF do fornecedor, o próximo grupo, o cálculo de ST,
     * IPI e ICMS pela C031 e a condição de pagamento do fornecedor, só a que ele tem preenchida.
     */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        $flag = static fn (string $chave): string => $contexto->configuracao($chave) === 'S' ? "'S'" : "'N'";
        $doFornecedor = '';
        // form.php:386-403: a coluna da T218 e a do fornecedor, que só vale preenchida.
        foreach (array(
            'T218_Pgto_Primeiro_Vcto_Tipo' => 'D024_Pgto_Primeiro_Vcto_Tipo',
            'T218_Pgto_Primeiro_Vcto_Valor' => 'D024_Prazo_Parcela',
            'T218_Pgto_Dias_Vcto_Tipo' => 'D024_Pgto_Dias_Vcto_Tipo',
            'T218_Pgto_Dias_Vcto_Valor' => 'D024_Dias_Vencimento',
            'T218_Pgto_Portador' => 'D024A_D031_Id',
            'T218_Pgto_Parcelas' => 'D024_Quantidade_Parcelas',
        ) as $coluna => $origem) {
            $doFornecedor .= ' ' . $coluna . " = IF(COALESCE(" . $origem . ", '') NOT IN ('', '0'), " . $origem . ', ' . $coluna . '),';
        }
        // form.php:374-376: o grupo seguinte ao maior da base, lido antes (o UPDATE não lê a própria T218).
        $maior = $contexto->banco?->consultar('SELECT MAX(T218_Grupo) AS grupo FROM T218');
        $grupo = (int) (is_array($maior) ? ($maior[0]['grupo'] ?? 0) : 0) + 1;
        return array(
            'UPDATE T218 LEFT JOIN D024 ON D024_Id = T218_D024_Id LEFT JOIN D024A ON D024A_D024_Id = D024_Id'
            . ' SET' . $doFornecedor
            . ' T218_C004_Id = ' . $contexto->empresa . ','
            . ' T218_Nome_Cliente = D024_Nome_Empresa, T218_D018_Id = D024_D018_Id, T218_Grupo = ' . $grupo . ','
            . ' T218_Flag_Calcular_ST = ' . $flag('comprasCalcularST') . ','
            . ' T218_Flag_Calcular_IPI = ' . $flag('comprasCalcularIPI') . ','
            . ' T218_Flag_Calcular_ICMS = ' . $flag('comprasCalcularICMS')
            . ' WHERE T218_Id = ' . $id,
        );
    }

    /**
     * form.php:303 e o updateAfter (configuracoes/T218.php:72-122): o nome e a UF do fornecedor, a
     * totalização de cada item e da cotação, e o status pela OC e pela marca de perdida.
     */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        $sql = array('UPDATE T218 LEFT JOIN D024 ON D024_Id = T218_D024_Id SET T218_Nome_Cliente = D024_Nome_Empresa, T218_D018_Id = D024_D018_Id WHERE T218_Id = ' . $id);
        $itens = $contexto->banco?->consultar('SELECT T219_Id FROM T219 WHERE T219_T218_Id = ' . $id);
        foreach (is_array($itens) ? array_column($itens, 'T219_Id') : array() as $item) {
            $sql[] = Itens::totalizar((string) $item);
        }
        // T218.php:85-110: fora de N, A e L, sem OC fica P (ou C se perdida); com OC, F (ou C).
        $sql[] = 'UPDATE T218 SET T218_Flag_Status_Orcamento = CASE'
            . " WHEN COALESCE(T218_Flag_Status_Orcamento, '') NOT IN ('N', 'A', 'L') THEN"
            . " IF(T218_Flag_Perdido = 'S', 'C', IF(EXISTS(SELECT 1 FROM T224 WHERE T224_T218_Id = T218_Id), 'F', 'P'))"
            . " WHEN T218_Flag_Status_Orcamento = 'A' AND T218_Flag_Perdido = 'F' THEN 'F'"
            . ' ELSE T218_Flag_Status_Orcamento END WHERE T218_Id = ' . $id;
        $sql[] = "CALL T218_Gravar_Totalizacao_3('" . $id . "')";
        return $sql;
    }
}
