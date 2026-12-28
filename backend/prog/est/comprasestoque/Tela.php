<?php

namespace Fx\Prog\Est\Comprasestoque;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Emergencia\Faltas;

/**
 * Compras de estoque do S.R.M. (srm001TabComprasEstoqueModelos, src/hardness3/prog/srm/srm001/tab.php:303-311),
 * os modelos M1 a M4 das grades do est009. A ficha não inclui: marcar, calcular e gerar a cotação
 * ou a OC são comandos da lista (est009/grid_func-ajax.php:267, 469, 876 e 1045).
 */
final class Tela extends Base
{
    public const ABAS = array(
        'm2' => 'M2',
        'm3' => 'M3',
        'm4' => 'M4',
        // As abas de emergência (srm001/tab.php:131-147): a C029 95 e a chave da C031 de cada uma.
        'cotacaoemergencia' => array('rotulo' => 'Cotação Emergência', 'tela' => 'est/cotacaoemergencia'),
        'comprasemergencia' => array('rotulo' => 'Compras Emergência', 'tela' => 'est/comprasemergencia'),
    ) + Faltas::ABAS;

    public function permissao(): ?int
    {
        // srm001/tab.php:128.
        return 94;
    }

    public function nome(): string
    {
        return 'M1';
    }

    public function titulo(): string
    {
        return 'Compras de estoque';
    }

    public function abasDaLista(): array
    {
        return self::ABAS;
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'm2' => Modelo2::definicao($contexto),
            'm3' => Modelo3::definicao($contexto),
            'm4' => Grade::empresas($contexto),
            default => null,
        };
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba !== '') {
            return array();
        }
        return array(
            array('nome' => 'calcular', 'rotulo' => 'Calcular estoque', 'onde' => 'selecao'),
            array('nome' => 'marcar', 'rotulo' => 'Marcar', 'onde' => 'selecao', 'campos' => array(
                array('id' => 'campo', 'rotulo' => 'Marca', 'tipo' => 'escolha', 'obrigatorio' => true, 'opcoes' => array(
                    'cotar' => 'Cotar', 'comprar' => 'Comprar', 'nao' => 'Não comprar',
                )),
                array('id' => 'valor', 'rotulo' => 'Valor', 'tipo' => 'escolha', 'opcoes' => array('S' => 'Sim', 'N' => 'Não'), 'valor' => 'S'),
            )),
            array('nome' => 'cotacao', 'rotulo' => 'Gerar cotação', 'onde' => 'lista'),
            array('nome' => 'ordem', 'rotulo' => 'Gerar ordem de compra', 'onde' => 'lista'),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $chaves = is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array();
        return match ($nome) {
            'calcular' => Geracao::calcular($contexto, $chaves),
            'marcar' => Geracao::marcar($contexto, (string) ($dados['campo'] ?? ''), (string) ($dados['valor'] ?? ''), $chaves),
            'cotacao' => Geracao::cotacao($contexto, (string) ($dados['confirmado'] ?? '')),
            'ordem' => Geracao::ordem($contexto, (string) ($dados['confirmado'] ?? '')),
            default => null,
        };
    }
}
