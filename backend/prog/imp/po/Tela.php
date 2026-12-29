<?php

namespace Fx\Prog\Imp\Po;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Purchase Order (imp005 do Hardness, src/hardness3/prog/imp/imp005): a lista, os produtos de todas as POs e a ficha
 * com os itens, as despesas, o Calcular e o PDF, que se envia para análise e se cancela (Status). Aprovar é da
 * imp/poanalise e gerar a D.I., da imp/gerardi. O menu passa para cá no 13.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // A aba Purchase Order da Importação (imp003/tab.php:23).
        return 261;
    }

    public function nome(): string
    {
        return 'Purchase Orders';
    }

    public function titulo(): string
    {
        return 'Nova Purchase Order';
    }

    public function tituloEditar(): string
    {
        return 'Purchase Order';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    /** As abas Produtos e Despesas da ficha (imp005TabDiIncluir, imp005/tab.php:31-70). */
    public function filhas(): array
    {
        return array(
            'produtos' => array('rotulo' => 'Produtos', 'tela' => 'imp/poprodutos', 'coluna' => 'T296_T295_Id', 'edicao' => 'aoLado'),
            'despesas' => array('rotulo' => 'Despesas', 'tela' => 'imp/podespesas', 'coluna' => 'T300_T295_Id'),
        );
    }

    public function abasDaLista(): array
    {
        return array('produtos' => 'Produtos', 'gerardi' => array('rotulo' => 'Gerar D.I.', 'tela' => 'imp/gerardi'));
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return $nome === 'produtos' ? Grade::produtos($contexto) : null;
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return $acaoId === null ? array() : array(array('nome' => 'calcular', 'rotulo' => 'Calcular'), ...Status::daFicha($contexto, $acaoId));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $id = (string) ($dados['chave'] ?? '');
        if (!in_array($nome, array('calcular', 'pdf', 'enviar', 'cancelar'), true)) {
            return null;
        }
        if (!$this->regras()->pertence($contexto, $id)) {
            return array('ok' => false, 'geral' => Regras::SEM_PO);
        }
        return match ($nome) {
            'calcular' => Calculo::gravar($contexto, $id),
            'pdf' => Impressao::po($contexto, $id),
            'enviar' => Status::enviar($contexto, $id),
            'cancelar' => Status::cancelar($contexto, $id),
        };
    }

    /** O fornecedor, os totais, o saldo e o status, com o motivo da PO negada e o aviso do cálculo velho. */
    public function cabecalho(Contexto $contexto, array $valores, ?string $acaoId): array
    {
        if ($acaoId === null || $contexto->banco === null) {
            return array();
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_po_cabecalho' AS fx_origem, T295_Ordem_Compra, T295_Flag_Status, T295_Nome_Status, T295_Valor_Total, T295_Liberou_Alcada_Observacao_Nao_Liberado, D024_Nome_Empresa, D030_Nome_Pais, D044_Simbolo,"
            . ' (SELECT COUNT(*) FROM T296 WHERE T296_T295_Id = T295_Id) AS Itens, (SELECT SUM(T296_Peso_Kg_Liquido_Total) FROM T296 WHERE T296_T295_Id = T295_Id) AS Peso, ' . Grade::NOTA . ' AS TotalNota, ' . Grade::CUSTO . ' AS TotalCusto, ' . Grade::SALDO . ' AS Saldo, ' . Grade::DIVERGENCIA . ' AS Divergencia'
            . ' FROM T295 LEFT JOIN D024 ON D024_Id = T295_D024_Id LEFT JOIN D030 ON D030_Id = D024_D030_Id LEFT JOIN D044 ON D044_Id = T295_D044_Id WHERE T295_Id = ? AND T295_C004_Id = ?',
            array($acaoId, $contexto->empresa)
        );
        $po = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($po === null) {
            return array();
        }
        $numero = static fn (mixed $valor): string => number_format((float) ($valor ?? 0), 2, ',', '.');
        $motivo = trim((string) ($po['T295_Liberou_Alcada_Observacao_Nao_Liberado'] ?? ''));
        return array(
            'titulo' => 'PO ' . ((string) ($po['T295_Ordem_Compra'] ?? '') ?: $acaoId),
            'resumo' => array(
                array('rotulo' => 'Fornecedor', 'valor' => (string) ($po['D024_Nome_Empresa'] ?? '')),
                array('rotulo' => 'País', 'valor' => (string) ($po['D030_Nome_Pais'] ?? '')),
                array('rotulo' => 'Itens', 'valor' => (string) ($po['Itens'] ?? '0')),
                array('rotulo' => 'Total ME', 'valor' => trim(($po['D044_Simbolo'] ?? '') . ' ' . $numero($po['T295_Valor_Total'] ?? 0))),
                array('rotulo' => 'Peso KG', 'valor' => $numero($po['Peso'] ?? 0)),
                array('rotulo' => 'Nota R$', 'valor' => $numero($po['TotalNota'] ?? 0)),
                array('rotulo' => 'Custo R$', 'valor' => $numero($po['TotalCusto'] ?? 0)),
                array('rotulo' => 'Saldo', 'valor' => $numero($po['Saldo'] ?? 0)),
            ),
            'selos' => array_values(array_filter(array(
                (string) ($po['T295_Nome_Status'] ?? ''),
                (string) ($po['T295_Flag_Status'] ?? '') === '2' && $motivo !== '' ? 'Motivo: ' . $motivo : '',
                ($po['Divergencia'] ?? '') === 'S' ? 'Com divergência' : '',
                Calculo::pendentes($contexto, $acaoId) === array() ? '' : 'Cálculo pendente',
            ))),
        );
    }
}
