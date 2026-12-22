<?php

namespace Fx\Prog\Est\Notasxml;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Notasrecebidas\Recebimentos;

/**
 * Os XML da pasta E (etc006XmlFornecedor, etc006/grid.php:306), filha do fornecedor no S.R.M.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 21;
    }

    public function nome(): string
    {
        return 'Recebidas por e-mail';
    }

    public function titulo(): string
    {
        return 'XML recebido por e-mail';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba !== '') {
            return array();
        }
        return array(array(
            'nome' => 'importar',
            'rotulo' => 'Importar XML',
            'campos' => array(
                array('id' => 'email', 'rotulo' => 'E-mail', 'tipo' => 'texto', 'obrigatorio' => true),
                array('id' => 'indice', 'rotulo' => 'Anexo', 'tipo' => 'texto', 'valor' => '0'),
            ),
        ));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'importar') {
            return null;
        }
        return Recebimentos::importarEmail($contexto, (string) ($dados['email'] ?? ''), (string) ($dados['indice'] ?? '0'));
    }
}
