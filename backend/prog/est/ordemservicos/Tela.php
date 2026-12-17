<?php

namespace Fx\Prog\Est\Ordemservicos;

use Fx\Framework\Tela\Base;

/**
 * Os serviços da OC (est016grid03 e est016form03, src/hardness3/prog/est/est016): lista filha de
 * est/ordens, com o formulário ao lado. Materiais e processos são listas desta ficha.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 171;
    }

    public function nome(): string
    {
        return 'Serviços';
    }

    public function titulo(): string
    {
        return 'Serviço da ordem de compra';
    }

    public function exclui(): bool
    {
        return true;
    }

    /** Materiais (est016grid04) e processos (est016grid05) ao lado do serviço. */
    public function filhas(): array
    {
        return array(
            'materiais' => array('rotulo' => 'Materiais', 'tela' => 'est/ordemservicomateriais', 'coluna' => 'T149_T230_Id', 'edicao' => 'aoLado'),
            'processos' => array('rotulo' => 'Processos', 'tela' => 'est/ordemservicoprocessos', 'coluna' => 'T148_T230_Id', 'edicao' => 'aoLado'),
        );
    }
}
