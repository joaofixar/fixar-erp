<?php

namespace Fx\Prog\Cad\Produtos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Produtos (D001). Gerada por ferramentas/tela a partir de prog/cad/cad002 (grid.php: lista; form.php: form2Comum).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php: Produtos [5].
        return 5;
    }

    public function titulo(): string
    {
        return 'Produtos';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    /** A linha de quem é o registro na ficha (modelo F): código · descrição e os selos. */
    public function cabecalho(Contexto $contexto, array $valores, ?string $acaoId): array
    {
        if ($acaoId === null || $acaoId === '') {
            return array('titulo' => 'Novo produto', 'resumo' => array(), 'selos' => array());
        }
        $texto = static fn (string $campo): string => trim((string) ($valores[$campo] ?? ''));
        $selos = array();
        if ($texto('D001_Flag_Pre_Cadastro') === 'S') {
            $selos[] = 'Pré-cadastro';
        }
        if ($texto('D001_Flag_Ativo') === 'N') {
            $selos[] = 'Inativo';
        }
        return array(
            'titulo' => trim($texto('D001_Codigo_Produto') . ' · ' . $texto('D001_Descricao_Produto'), ' ·'),
            'resumo' => array(),
            'selos' => $selos,
        );
    }

    /** O produto no inspetor da bancada: PRODUTO, PREÇO E CUSTO, ESTOQUE e as últimas vendas. */
    public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
    {
        return Inspecao::doProduto($contexto, $chave);
    }
}
