<?php

namespace Fx\Prog\Est\Cotacoesanalise;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Cotacoes\Liberacao;

/**
 * Análise de Cotação de Compra (est015ContentPrincipalAnalise, est015/content.php:1327): as cotações
 * enviadas para análise, para aprovar ou não liberar com motivo.
 */
final class Tela extends Base
{
    public const APROVAR = 'aprovar';
    public const REPROVAR = 'reprovar';

    public function permissao(): ?int
    {
        // A C029 172 do menu legado (menu.php:210, comentado) não existe; 173 é a análise de OC, o papel de analista.
        return 173;
    }

    public function nome(): string
    {
        return 'Análise de cotação';
    }

    public function titulo(): string
    {
        return 'Cotação em análise';
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(
            array('nome' => self::APROVAR, 'rotulo' => 'Aprovar', 'onde' => 'selecao'),
            array('nome' => self::REPROVAR, 'rotulo' => 'Não liberar', 'onde' => 'selecao', 'perigo' => true, 'campos' => array(
                array('id' => 'motivo', 'rotulo' => 'Motivo', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            self::APROVAR => Liberacao::aprovar($contexto, $dados['chaves'] ?? array()),
            self::REPROVAR => Liberacao::reprovar($contexto, $dados['chaves'] ?? array(), (string) ($dados['motivo'] ?? '')),
            default => null,
        };
    }
}
