<?php

namespace Fx\Prog\Imp\Quotationoc;

use Fx\Dominio\Comex\Compra;
use Fx\Dominio\Comex\ProdutoDaImportacao;
use Fx\Dominio\Comex\SaldoDaQuotation;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Prog\Imp\Quotationprodutos\Regras as DosItens;

/**
 * Os itens marcados da OC viram itens da Quotation (importarItensOC, IMP004.php:1100-1156). A quantidade sai do que a OC
 * tem disponível. Diferença: o item leva também o peso do produto e o ICMS do porto, que o cálculo usa. Como lá, o preço
 * é o da OC, tomado como moeda estrangeira.
 */
final class Trazer
{
    public const ACIMA = 'a quantidade passa do disponível na OC.';
    public const SEM_SALDO = 'a OC não tem mais quantidade disponível.';
    public const OUTRO_FORNECEDOR = 'a OC é de outro fornecedor.';
    public const FALHA = 'Não foi possível trazer os itens da OC. Tente de novo.';

    /** @param mixed $chaves ids da T225 */
    public static function executar(Contexto $contexto, string $quotation, mixed $chaves): array
    {
        $banco = $contexto->banco;
        $itens = is_array($chaves) ? array_map('intval', $chaves) : array();
        if ($banco === null || !Compra::Quotation->pertence($contexto, $quotation)) {
            return self::recusa(Compra::SEM_QUOTATION);
        }
        if ($itens === array() || !$banco->iniciar()) {
            return self::recusa(self::FALHA);
        }
        $novos = self::gravar($contexto, $quotation, $itens);
        if (is_string($novos) || !$banco->confirmar()) {
            $banco->desfazer();
            return self::recusa(is_string($novos) ? $novos : self::FALHA);
        }
        foreach ($novos as $id => $oc) {
            $auditoria = Auditoria::sql('I', 'T294', (string) $id, array(), 'trazer o item ' . $oc . ' da OC', $contexto->usuario, $contexto->ip);
            if ($auditoria !== '') {
                $banco->executar($auditoria);
            }
        }
        return array('ok' => true, 'chave' => '', 'mensagem' => 'Itens trazidos da OC: ' . count($novos) . '. Falta calcular.');
    }

    /**
     * @param list<int> $itens
     * @return array<int, int>|string o item da OC por item novo, ou a recusa
     */
    private static function gravar(Contexto $contexto, string $quotation, array $itens): array|string
    {
        $banco = $contexto->banco;
        $dono = $banco?->consultar("SELECT 'fx_quotation_fornecedor' AS fx_origem, T293_D024_Id FROM T293 WHERE T293_Id = ? FOR UPDATE", array($quotation));
        // Os cadastros em subconsulta: num JOIN, o FOR UPDATE travaria também o produto e a NCM.
        $da = static fn (string $coluna): string => '(SELECT ' . $coluna . ' FROM D149 WHERE D149_D005_Id = T225_D005_Id AND D149_C004_Id = T224_C004_Id LIMIT 1) AS ' . $coluna;
        $linhas = $banco?->consultar(
            "SELECT 'fx_itens_da_oc' AS fx_origem, T225_Id, T225_Codigo_Produto, T225_D009_Id, T225_D005_Id, T225_D037_Id, T225_Descricao_Produto, T225_Valor_Preco_Unitario, T225_Quantidade_Dividir,"
            . ' IFNULL(T224_D024_Id, 0) AS Fornecedor, ' . Grade::DISPONIVEL . ' AS Disponivel, (SELECT D001_Peso_Unitario_Kg FROM D009 JOIN D049 ON D049_Id = D009_D049_Id JOIN D001 ON D001_Id = D049_D001_Id WHERE D009_Id = T225_D009_Id) AS Peso, '
            . implode(', ', array_map($da, array('D149_Imposto_Importacao', 'D149_Importacao_IPI', 'D149_Importacao_PIS', 'D149_Importacao_COFINS')))
            . ' FROM T225 JOIN T224 ON T224_Id = T225_T224_Id WHERE T225_Id IN (' . implode(', ', array_fill(0, count($itens), '?')) . ') AND T224_C004_Id = ? AND T224_Flag_Tipo = 1 ORDER BY T225_Id FOR UPDATE',
            array(...$itens, $contexto->empresa)
        );
        if ($banco === null || !is_array($dono) || $dono === array() || !is_array($linhas) || count($linhas) !== count($itens)) {
            return self::FALHA;
        }
        $icms = ProdutoDaImportacao::icms($contexto, 'T294', 'T293', $quotation);
        $novos = array();
        foreach ($linhas as $linha) {
            $disponivel = (float) $linha['Disponivel'];
            $pedida = (float) $linha['T225_Quantidade_Dividir'];
            $motivo = match (true) {
                (int) $linha['Fornecedor'] !== (int) $dono[0]['T293_D024_Id'] => self::OUTRO_FORNECEDOR,
                $disponivel <= 0 => self::SEM_SALDO,
                $pedida > $disponivel => self::ACIMA,
                default => null,
            };
            if ($motivo !== null) {
                return $linha['T225_Codigo_Produto'] . ': ' . $motivo;
            }
            $quantidade = $pedida > 0 ? $linha['T225_Quantidade_Dividir'] : $linha['Disponivel'];
            $campos = array(
                'T294_T293_Id' => $quotation, 'T294_T225_Id' => $linha['T225_Id'], 'T294_C004_Id' => $contexto->empresa, 'T294_D009_Id' => $linha['T225_D009_Id'], 'T294_D005_Id' => $linha['T225_D005_Id'], 'T294_D037_Id' => $linha['T225_D037_Id'],
                'T294_Codigo_Produto' => $linha['T225_Codigo_Produto'], 'T294_Descricao_Produto' => mb_substr((string) $linha['T225_Descricao_Produto'], 0, 120), 'T294_Quantidade' => $quantidade, 'T294_Quantidade_Container' => 0,
                'T294_Valor_Custo_Unitario' => $linha['T225_Valor_Preco_Unitario'], 'T294_Flag_ME' => 'S', 'T294_Peso_Kg_Liquido_Unitario' => $linha['Peso'], 'T294_Aliquota_Imposto_Importacao' => $linha['D149_Imposto_Importacao'],
                'T294_Aliquota_IPI' => $linha['D149_Importacao_IPI'], 'T294_Aliquota_PIS' => $linha['D149_Importacao_PIS'], 'T294_Aliquota_COFINS' => $linha['D149_Importacao_COFINS'],
            ) + $icms;
            $id = $banco->executar('INSERT INTO T294 (' . implode(', ', array_keys($campos)) . ') VALUES (' . implode(', ', array_fill(0, count($campos), '?')) . ')', array_values($campos));
            if (!is_string($id) || (int) $id <= 0
                || $banco->executar('UPDATE T225 SET T225_Quantidade_Dividido = IFNULL(T225_Quantidade_Dividido, 0) + ?, T225_Quantidade_Dividir = 0 WHERE T225_Id = ?', array($quantidade, $linha['T225_Id'])) === false) {
                return self::FALHA;
            }
            $novos[(int) $id] = (int) $linha['T225_Id'];
        }
        $ids = implode(', ', array_keys($novos));
        $passos = array(
            'UPDATE T294 SET T294_Valor_Total_Custo = T294_Valor_Custo_Unitario * T294_Quantidade, T294_Peso_Kg_Liquido_Total = T294_Peso_Kg_Liquido_Unitario * T294_Quantidade WHERE T294_Id IN (' . $ids . ')',
            ...SaldoDaQuotation::refazer($ids),
            ...DosItens::totalizar($quotation),
        );
        foreach ($passos as $passo) {
            if ($banco->executar($passo) === false) {
                return self::FALHA;
            }
        }
        return $novos;
    }

    /** @return array{ok: false, geral: string} */
    private static function recusa(string $motivo): array
    {
        return array('ok' => false, 'geral' => $motivo);
    }
}
