<?php

namespace Fx\Prog\Est\Ordemanalise;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Análise da ordem de compra (est016AnaliseOC, outro.php:517). Quem aprova ou não libera é o
 * analista, C029 173 (bibliotecas/menu.php:39). O comprador continua na C029 171 de est/ordens.
 * A fila da análise (status 1 e a alçada do comprador, grid.php:2690-2698). O menu abre esta tela
 * (Estoque > Análise de Ordem de compra).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 173;
    }

    public function nome(): string
    {
        return 'Análise';
    }

    public function titulo(): string
    {
        return 'Análise de ordem de compra';
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        if ($acaoId === null || !$this->regras()->pertence($contexto, $acaoId)) {
            return array();
        }
        return array(
            array('nome' => 'aprovar', 'rotulo' => 'Aprovar'),
            array('nome' => 'naoLiberar', 'rotulo' => 'Não liberar', 'campos' => array(
                array('id' => 'motivo', 'rotulo' => 'Motivo', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!in_array($nome, array('aprovar', 'naoLiberar'), true)) {
            return null;
        }
        $id = (string) ($dados['chave'] ?? '');
        if (!$this->regras()->pertence($contexto, $id)) {
            return array('ok' => false, 'geral' => 'Ordem de compra não encontrada.');
        }
        return $nome === 'aprovar'
            ? Analise::aprovar($contexto, $id)
            : Analise::naoLiberar($contexto, $id, (string) ($dados['motivo'] ?? ''));
    }
}
