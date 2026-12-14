<?php

namespace Fx\Prog\Est\Comprasestoque;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Compras de estoque do S.R.M. (srm001TabComprasEstoqueModelos, src/hardness3/prog/srm/srm001/tab.php:303-311),
 * só leitura: os modelos M1 a M4 das grades do est009. Marcar para cotar, editar quantidade e gerar a
 * cotação ou a OC ficam com os tickets de escrita.
 */
final class Tela extends Base
{
    public const ABAS = array(
        'm2' => 'M2',
        'm3' => 'M3',
        'm4' => 'M4',
        // As abas de emergência (srm001/tab.php:131-138): a C029 95 e a chave da C031 de cada uma.
        'cotacaoemergencia' => array('rotulo' => 'Cotação Emergência', 'tela' => 'est/cotacaoemergencia'),
        'comprasemergencia' => array('rotulo' => 'Compras Emergência', 'tela' => 'est/comprasemergencia'),
    );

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
}
