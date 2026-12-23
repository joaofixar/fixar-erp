<?php

namespace Fx\Prog\Crm\Catalogo;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * A aba Catálogo da bancada do C.R.M. (crm001, C029 128). Lista produtos e gera o
 * orçamento novo com os marcados (grid.php:4617, ven001/form.php:813-824).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 128;
    }

    public function tambemExige(): array
    {
        return array(104);
    }

    public function nome(): string
    {
        return 'Catálogo';
    }

    public function titulo(): string
    {
        return 'Produto';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::definicao($contexto);
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(
            array(
                'nome' => 'gerar',
                'rotulo' => 'Gerar Orçamento',
                'onde' => 'selecao',
                'permissao' => 130,
                'campos' => array(
                    array('id' => 'cliente', 'rotulo' => 'Cliente', 'tipo' => 'busca', 'busca' => 'cad/clientes', 'obrigatorio' => true),
                ),
            ),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === 'gerar' ? Catalogo::gerar($contexto, $dados) : null;
    }
}
