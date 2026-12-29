<?php

namespace Fx\Prog\Imp\Diprodutos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Os itens da D.I. (imp003GridProduto e imp003FormProdutoIncluir, src/hardness3/prog/imp/imp003). Só existe como
 * lista filha de imp/di, com o formulário ao lado.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 49;
    }

    public function nome(): string
    {
        return 'Produtos';
    }

    public function titulo(): string
    {
        return 'Produto da D.I.';
    }

    public function exclui(): bool
    {
        return true;
    }

    /** Fora da ficha da D.I. a lista não tem a que D.I. importar. */
    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(ImportarCsv::comando());
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return $acaoId === null ? array() : array_merge(Associacao::comandos($contexto, $acaoId), Origem::comandos($contexto, $acaoId));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $di = (string) ($dados['pai'] ?? '');
        return match ($nome) {
            'importarCsv' => ImportarCsv::receber($contexto, $di, $dados),
            'abrirPo', 'abrirQuotation' => Origem::abrir($nome, $contexto, (string) ($dados['chave'] ?? '')),
            default => Associacao::executar($nome, $contexto, $di, $dados),
        };
    }
}
