<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * C.R.M. de orçamentos e pedidos no desktop novo. A lista é a padrão: os orçamentos da T003.
 * Os pedidos da T005 têm a opção própria ven/pedidos, que usa a Grade::pedidos e esta tela. O clique na linha abre a janela livre
 * do documento (frontend/src/desktop/livres/ven/crm.tsx). Gravar, o item, a parcela, o anexo,
 * gerar o pedido e pedir aprovação são comando() nesta mesma rota. As linhas de menu do
 * ven001 e do ven002 seguem comentadas (docs/adr/0002).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php:185, Vendas > Orçamentos [14], comentada. O item novo usa a mesma C029.
        return 14;
    }

    public function nome(): string
    {
        return 'Orçamentos';
    }

    public function titulo(): string
    {
        return 'Orçamento';
    }

    public function desenho(): string
    {
        return 'react';
    }

    public function edicao(): string
    {
        return 'livre';
    }

    // Os pedidos têm opção própria no menu (ven/pedidos, 16/12). A grade da aba continua aqui para
    // o número do pedido na lista de orçamentos (abreAba) e o Ir para com a aba pedidos.
    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return $nome === 'pedidos' ? Grade::pedidos($contexto) : null;
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        // O vendedor de fato só abre o documento de cliente da carteira (Carteira.php).
        if (($nome === 'documento' || $nome === 'parcelas' || $nome === 'pdf')
            && !Carteira::documento($contexto, (string) ($dados['tipo'] ?? ''), (string) ($dados['id'] ?? ''))) {
            return null;
        }
        return match ($nome) {
            'documento' => Documentos::documento($contexto, (string) ($dados['tipo'] ?? ''), (string) ($dados['id'] ?? '')),
            'novo' => Documentos::novo($contexto),
            'parcelas' => Parcelas::previa($contexto, $dados),
            'produtos' => Itens::procurar($contexto, $dados),
            'clientes' => Cabecalho::procurar($contexto, $dados),
            'transportadoras' => Cabecalho::transportadoras($contexto, $dados),
            'arquivo' => Anexos::abrir($contexto, $dados),
            'pdf' => Impressao::link($contexto, $dados),
            'contatos' => Contatos::lista($contexto, $dados),
            default => null,
        };
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!self::daCarteira($nome, $contexto, $dados)) {
            return Apoio::geral(Carteira::FORA);
        }
        return match ($nome) {
            'gravar' => Cabecalho::gravar($contexto, $dados),
            'item' => Itens::comando($contexto, $dados),
            'parcela' => Parcelas::editar($contexto, $dados),
            'recalcularParcelas' => Parcelas::recalcular($contexto, $dados),
            'recalcular' => Recalculo::documento($contexto, $dados),
            'anexo' => Anexos::incluir($contexto, $dados),
            'gerar' => GerarPedido::gerar($contexto, $dados),
            'aprovar' => Aprovacao::pedir($contexto, $dados),
            'separar' => Separacao::separar($contexto, $dados),
            'liberar' => Liberacao::liberar($contexto, $dados),
            'pedirAnalise' => Liberacao::pedirAnalise($contexto, $dados),
            'contato' => Contatos::gravar($contexto, $dados),
            'codigoCliente' => Itens::codigoDoCliente($contexto, $dados),
            'ocDoItem' => Itens::ocDoItem($contexto, $dados),
            default => null,
        };
    }

    /** O documento do comando, e o cliente que o gravar manda, são da carteira do vendedor de fato. */
    private static function daCarteira(string $nome, Contexto $contexto, array $dados): bool
    {
        $tipo = match ($nome) {
            'gerar' => 'orcamento',
            'separar', 'liberar', 'pedirAnalise' => 'pedido',
            default => ($dados['tipo'] ?? '') === 'pedido' ? 'pedido' : 'orcamento',
        };
        if (!Carteira::documento($contexto, $tipo, (string) ($dados['chave'] ?? ''))) {
            return false;
        }
        $cliente = (string) ($dados['cliente'] ?? '');
        if ($nome === 'contato') {
            return Carteira::cliente($contexto, $cliente);
        }
        return $nome !== 'gravar' || $cliente === '' || Carteira::cliente($contexto, $cliente);
    }
}
