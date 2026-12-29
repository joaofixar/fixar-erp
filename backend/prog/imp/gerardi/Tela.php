<?php

namespace Fx\Prog\Imp\Gerardi;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Gerar D.I. (imp005GridGerarDI, src/hardness3/prog/imp/imp005/grid.php:1593-1810): os itens com saldo das POs
 * aprovadas, com a quantidade editável na lista. Aba da imp/po. Diferença: gera com as linhas marcadas, não com tudo o
 * que tem quantidade; a que outra pessoa deixou preenchida não entra junto.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 261;
    }

    public function nome(): string
    {
        return 'Gerar D.I.';
    }

    public function titulo(): string
    {
        return 'Quantidade para a D.I.';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(
            array('nome' => 'gerar', 'rotulo' => 'Gerar D.I.', 'onde' => 'selecao'),
            array('nome' => 'incluir', 'rotulo' => 'Incluir na D.I.', 'onde' => 'selecao', 'permissao' => 49, 'campos' => array(
                array('id' => 'di', 'rotulo' => 'D.I.', 'tipo' => 'busca', 'busca' => 'imp/di', 'obrigatorio' => true),
            )),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!in_array($nome, array('gerar', 'incluir'), true)) {
            return null;
        }
        $itens = is_array($dados['chaves'] ?? null) ? array_values(array_unique(array_map('strval', $dados['chaves']))) : array();
        $confirmado = ($dados['confirmado'] ?? '') === 'S';
        return $nome === 'gerar' ? Gerar::executar($contexto, $itens, $confirmado) : Incluir::naDi($contexto, $itens, (string) ($dados['di'] ?? ''), $confirmado);
    }
}
