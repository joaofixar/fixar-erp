<?php

namespace Fx\Prog\Est\Estoque;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Estoque (est003TabProdutos, src/hardness3/prog/est/est003/tab.php:58-84).
 * A linha abre o produto que o FX ERP já tem (cad/produtos), não uma ficha nova.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php: Estoque [110].
        return 110;
    }

    public function nome(): string
    {
        return 'Produtos';
    }

    public function titulo(): string
    {
        return 'Estoque';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function abasDaLista(): array
    {
        return array(
            'locacoes' => 'Locações',
            'defeitos' => array('rotulo' => 'Outros Estoques', 'tela' => 'est/defeitos'),
            'balanco' => array('rotulo' => 'Balanço', 'tela' => 'est/balanco'),
            'loja' => array('rotulo' => 'Loja', 'tela' => 'est/loja'),
            'movimentacao' => array('rotulo' => 'Movimentação', 'tela' => 'est/movimentacao'),
            'coletas' => array('rotulo' => 'Coletas', 'tela' => 'est/coletas'),
            // A C029 some com a aba quando a pessoa não abre a tela de destino (est003/tab.php:78-83).
            'divergencias' => array('rotulo' => 'D.E.', 'tela' => 'est/divergenciasestoque'),
            'montagens' => array('rotulo' => 'Montagens/Desmontagens', 'tela' => 'est/montagens'),
            'terceiros' => array('rotulo' => 'Participante', 'tela' => 'est/terceiros'),
        );
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::produtos($contexto);
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return $nome === 'locacoes' ? Grade::locacoes($contexto) : null;
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba !== '') {
            return array();
        }
        return array(
            array('nome' => 'produto', 'rotulo' => 'Abrir', 'onde' => 'selecao'),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'produto') {
            return null;
        }
        $chaves = is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array();
        $id = (string) ($chaves[0] ?? '');
        if (!ctype_digit($id)) {
            return array('ok' => false, 'geral' => 'Produto não encontrado.');
        }
        return array(
            'ok' => true,
            'chave' => $id,
            'abrir' => array('chave' => $id, 'titulo' => 'Produto', 'rota' => '/fx/cad/produtos/'),
        );
    }
}
