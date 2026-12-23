<?php

namespace Fx\Prog\Est\Comprasemergencia;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Emergencia\Escrita;

/**
 * Compras Emergência do S.R.M. (srm001TabComprasEmergencia, src/hardness3/prog/srm/srm001/tab.php:285-292):
 * os itens de pedido de venda a cotar, em cotação e a comprar. A ficha não inclui. Marcar, gerar a
 * cotação, a transferência, recuperar a loja e a ordem de produção são comandos da lista
 * (est009/grid.php:1688 e est017/grid.php:295).
 */
final class Tela extends Base
{
    public const ABAS = array('cotando' => 'Cotando', 'comprar' => 'Comprar');

    public function permissao(): ?int
    {
        // srm001/tab.php:131.
        return 95;
    }

    public function nome(): string
    {
        return 'Cotar';
    }

    public function titulo(): string
    {
        return 'Compras emergência';
    }

    public function ligada(Contexto $contexto): bool
    {
        // srm001/tab.php:135.
        return $contexto->configuracao('desabilitarCompraEmergencia') === 'N';
    }

    public function abasDaLista(): array
    {
        return self::ABAS;
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'cotando' => Grade::cotando($contexto),
            'comprar' => Grade::comprar($contexto),
            default => null,
        };
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba === 'comprar') {
            // est009/grid.php:2178: o mesmo botão gera a OC ou põe os itens numa que já existe.
            return array(array('nome' => 'ordemCompra', 'rotulo' => 'Gerar O.C.', 'onde' => 'lista', 'campos' => array(
                array('id' => 'ordem', 'rotulo' => 'Ordem de compra (em branco, gera nova)', 'tipo' => 'texto'),
            )));
        }
        if ($aba !== '') {
            return array();
        }
        return array(
            array('nome' => 'marcar', 'rotulo' => 'Marcar', 'onde' => 'selecao', 'campos' => array(
                array('id' => 'campo', 'rotulo' => 'Marca', 'tipo' => 'escolha', 'opcoes' => array('cotar' => 'Cotar', 'producao' => 'Produzir'), 'valor' => 'cotar'),
                array('id' => 'valor', 'rotulo' => 'Valor', 'tipo' => 'escolha', 'opcoes' => array('S' => 'Sim', 'N' => 'Não'), 'valor' => 'S'),
            )),
            array('nome' => 'cotacaoManual', 'rotulo' => 'Gerar cotação manual', 'onde' => 'lista', 'campos' => array(
                array('id' => 'cotacao', 'rotulo' => 'Cotação', 'tipo' => 'texto'),
            )),
            array('nome' => 'cotacaoAutomatica', 'rotulo' => 'Gerar cotações automáticas', 'onde' => 'lista'),
            array('nome' => 'transferencia', 'rotulo' => 'Gerar transferência', 'onde' => 'lista', 'campos' => array(
                array('id' => 'empresa', 'rotulo' => 'Origem', 'tipo' => 'texto'),
            )),
            array('nome' => 'loja', 'rotulo' => 'Recuperar loja', 'onde' => 'lista'),
            array('nome' => 'ordemProducao', 'rotulo' => 'Gerar ordem de produção', 'onde' => 'lista'),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $chaves = is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array();
        return match ($nome) {
            'marcar' => Escrita::marcar($contexto, 'T006', (string) ($dados['campo'] ?? 'cotar'), (string) ($dados['valor'] ?? ''), $chaves),
            'cotacaoManual' => Escrita::manual($contexto, 'pedido', (string) ($dados['confirmado'] ?? ''), (string) ($dados['cotacao'] ?? '')),
            'cotacaoAutomatica' => Escrita::automatica($contexto, 'pedido', (string) ($dados['confirmado'] ?? '')),
            'transferencia' => Escrita::transferencia($contexto, (string) ($dados['confirmado'] ?? ''), (string) ($dados['empresa'] ?? '')),
            'loja' => Escrita::loja($contexto),
            'ordemProducao' => Escrita::producao($contexto, (string) ($dados['confirmado'] ?? '')),
            'ordemCompra' => Ordem::executar($contexto, (string) ($dados['confirmado'] ?? ''), (string) ($dados['ordem'] ?? '')),
            default => null,
        };
    }
}
