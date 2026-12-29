<?php

namespace Fx\Prog\Imp\Quotation;

use Fx\Dominio\Comex\Compra;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Imp\Po\Grade as DaPo;

/**
 * Quotation (imp004 do Hardness, src/hardness3/prog/imp/imp004): a lista, os produtos de todas e a ficha com os itens, as
 * despesas, os itens da OC e a comparação do grupo. Gerar a PO é da imp/gerarpo. O menu passa para cá no 13. As rotinas
 * de nota, estoque e XML de L.I. copiadas da D.I. não vieram (spec).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Compra::Quotation->permissao();
    }

    public function nome(): string
    {
        return 'Quotations';
    }

    public function titulo(): string
    {
        return 'Nova Quotation';
    }

    public function tituloEditar(): string
    {
        return 'Quotation';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    public function exclui(): bool
    {
        return true;
    }

    public function filhas(): array
    {
        return array(
            'produtos' => array('rotulo' => 'Produtos', 'tela' => 'imp/quotationprodutos', 'coluna' => 'T294_T293_Id', 'edicao' => 'aoLado'),
            'despesas' => array('rotulo' => 'Despesas', 'tela' => 'imp/quotationdespesas', 'coluna' => 'T299_T293_Id'),
            'oc' => array('rotulo' => 'Itens da OC', 'tela' => 'imp/quotationoc',
                'vinculo' => 'T225_T224_Id IN (SELECT T224_Id FROM T224 WHERE T224_D024_Id = (SELECT T293_D024_Id FROM T293 WHERE T293_Id = {pai}))'),
            'grupo' => array('rotulo' => 'Comparar grupo', 'tela' => 'imp/quotationgrupo',
                'vinculo' => 'T294_T293_Id IN (SELECT G.T293_Id FROM T293 AS G JOIN T293 AS P ON P.T293_Grupo = G.T293_Grupo WHERE P.T293_Id = {pai} AND G.T293_Grupo > 0)'),
        );
    }

    public function abasDaLista(): array
    {
        return array('produtos' => 'Produtos', 'gerarpo' => array('rotulo' => 'Gerar PO', 'tela' => 'imp/gerarpo'));
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return $nome === 'produtos' ? Grade::produtos($contexto) : null;
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return $acaoId === null ? array() : array(
            array('nome' => 'calcular', 'rotulo' => 'Calcular'),
            array('nome' => 'duplicar', 'rotulo' => 'Duplicar', 'descricao' => 'A cópia leva os itens e fica no mesmo grupo, para comparar.', 'campos' => array(
                array('id' => 'fornecedor', 'rotulo' => 'Fornecedor da cópia', 'tipo' => 'busca', 'busca' => 'imp/fornecedoresdadi', 'obrigatorio' => true),
            )),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $id = (string) ($dados['chave'] ?? '');
        if (!in_array($nome, array('calcular', 'duplicar'), true)) {
            return null;
        }
        if (!$this->regras()->pertence($contexto, $id)) {
            return array('ok' => false, 'geral' => Compra::SEM_QUOTATION);
        }
        return $nome === 'calcular' ? Calculo::gravar($contexto, $id) : Duplicar::executar($contexto, $id, (string) ($dados['fornecedor'] ?? ''));
    }

    public function cabecalho(Contexto $contexto, array $valores, ?string $acaoId): array
    {
        if ($acaoId === null || $contexto->banco === null) {
            return array();
        }
        $n = Compra::Quotation->traduzir(...);
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_quotation_cabecalho' AS fx_origem, T293_Nome_Status, T293_Valor_VMLE, T293_Cotacao_ME, D024_Nome_Empresa, D030_Nome_Pais, D044_Simbolo,"
            . ' (SELECT COUNT(*) FROM T294 WHERE T294_T293_Id = T293_Id) AS Itens, ' . $n(DaPo::CUSTO) . ' AS TotalCusto, ' . $n(DaPo::SALDO) . ' AS Saldo'
            . ' FROM T293 LEFT JOIN D024 ON D024_Id = T293_D024_Id LEFT JOIN D030 ON D030_Id = D024_D030_Id LEFT JOIN D044 ON D044_Id = T293_D044_Id WHERE T293_Id = ? AND T293_C004_Id = ?',
            array($acaoId, $contexto->empresa)
        );
        $quotation = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($quotation === null) {
            return array();
        }
        $numero = static fn (mixed $valor): string => number_format((float) ($valor ?? 0), 2, ',', '.');
        return array(
            'titulo' => 'Quotation ' . $acaoId,
            'resumo' => array(
                array('rotulo' => 'Fornecedor', 'valor' => (string) ($quotation['D024_Nome_Empresa'] ?? '')),
                array('rotulo' => 'País', 'valor' => (string) ($quotation['D030_Nome_Pais'] ?? '')),
                array('rotulo' => 'Itens', 'valor' => (string) ($quotation['Itens'] ?? '0')),
                array('rotulo' => 'Total ME', 'valor' => trim(($quotation['D044_Simbolo'] ?? '') . ' ' . $numero($quotation['T293_Valor_VMLE'] ?? 0))),
                array('rotulo' => 'Total R$', 'valor' => $numero((float) ($quotation['T293_Valor_VMLE'] ?? 0) * (float) ($quotation['T293_Cotacao_ME'] ?? 0))),
                array('rotulo' => 'Custo R$', 'valor' => $numero($quotation['TotalCusto'] ?? 0)),
                array('rotulo' => 'Saldo', 'valor' => $numero($quotation['Saldo'] ?? 0)),
            ),
            'selos' => array_values(array_filter(array(
                (string) ($quotation['T293_Nome_Status'] ?? ''),
                Calculo::pendentes($contexto, $acaoId) === array() ? '' : 'Cálculo pendente',
            ))),
        );
    }
}
