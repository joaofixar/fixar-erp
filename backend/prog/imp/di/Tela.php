<?php

namespace Fx\Prog\Imp\Di;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Declaração de Importação (imp003 do Hardness, src/hardness3/prog/imp/imp003): a lista, os produtos de todas as
 * D.I. e a ficha com os itens, nos dois modelos de cálculo. Despesas e cálculo, nota, estoque, XML e CSV,
 * documentos e DUIMP são dos tickets 05 a 11 do Comex; o menu passa para cá no 13.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Comex > Importação [49].
        return 49;
    }

    public function nome(): string
    {
        return 'Declarações de importação';
    }

    public function titulo(): string
    {
        return 'Nova declaração de importação';
    }

    public function tituloEditar(): string
    {
        return 'Declaração de importação';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    /** excluirDI (IMP003.php:3591). */
    public function exclui(): bool
    {
        return true;
    }

    /** A aba Produtos da ficha (tab.php:60-125). */
    public function filhas(): array
    {
        return array('produtos' => array('rotulo' => 'Produtos', 'tela' => 'imp/diprodutos', 'coluna' => 'T055_T075_Id', 'edicao' => 'aoLado'));
    }

    public function abasDaLista(): array
    {
        return array('produtos' => 'Produtos');
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return $nome === 'produtos' ? Grade::produtos($contexto) : null;
    }

    /** O processo e em que pé ele está: nota, estoque e divergência. */
    public function cabecalho(Contexto $contexto, array $valores, ?string $acaoId): array
    {
        if ($acaoId === null || $contexto->banco === null) {
            return array();
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_di_cabecalho' AS fx_origem, T075_Numero_DI, T075_Modelo_Calculos, D024_Nome_Empresa, D119_Nome AS Despachante, "
            . Regras::NOTA . ' AS Nota, ' . Regras::ESTOQUE . ' AS Estoque, (SELECT COUNT(*) FROM T055 WHERE T055_T075_Id = T075_Id) AS Itens,'
            . " (SELECT COUNT(*) FROM T055 WHERE T055_T075_Id = T075_Id AND T055_Flag_Produto_Divergencia = 'S') AS Divergentes"
            . ' FROM T075 LEFT JOIN D024 ON D024_Id = T075_D024_Id LEFT JOIN D119 ON D119_Id = T075_D119_Id WHERE T075_Id = ? AND T075_C004_Id = ?',
            array($acaoId, $contexto->empresa)
        );
        $d = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($d === null) {
            return array();
        }
        $nota = (string) ($d['Nota'] ?? '');
        $estoque = (string) ($d['Estoque'] ?? '');
        return array(
            'titulo' => 'D.I. ' . ((string) ($d['T075_Numero_DI'] ?? '') ?: $acaoId),
            'resumo' => array(
                array('rotulo' => 'Fornecedor', 'valor' => (string) ($d['D024_Nome_Empresa'] ?? '')),
                array('rotulo' => 'Despachante', 'valor' => (string) ($d['Despachante'] ?? '')),
                array('rotulo' => 'Itens', 'valor' => (string) ($d['Itens'] ?? '0')),
            ),
            'selos' => array_values(array_filter(array(
                $nota === '' ? 'Sem NF-e' : 'NF-e ' . $nota,
                $estoque === '' ? 'Fora do estoque' : 'No estoque em ' . $estoque,
                (int) ($d['Divergentes'] ?? 0) > 0 ? 'Com divergência' : '',
                'Modelo ' . $d['T075_Modelo_Calculos'],
            ))),
        );
    }
}
