<?php

namespace Fx\Prog\Fin\Projecao;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Projeção Orçamentária no desktop novo (fin009, C029 150): a aba Projeção Orçamentária, com o
 * valor, o grupo DRE e o Confirmado editáveis na célula, o Recalcular e o Abrir conta; as abas
 * Por grupo e Por mês resumem a projeção, e Lançamentos é a tela fin/projecaolancamentos.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Projecao::PERMISSAO;
    }

    public function nome(): string
    {
        return 'Projeção Orçamentária';
    }

    public function titulo(): string
    {
        return 'Projeção Orçamentária';
    }

    public function tituloEditar(): string
    {
        return 'Projeção';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function abasDaLista(): array
    {
        return array('grupo' => 'Por grupo', 'mes' => 'Por mês', 'lancamentos' => array('rotulo' => 'Lançamentos', 'tela' => 'fin/projecaolancamentos'));
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'grupo' => Resumo::porGrupo($contexto),
            'mes' => Resumo::porMes($contexto),
            default => null,
        };
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return $aba === '' ? Projecao::comandos() : array();
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            Projecao::RECALCULAR => Projecao::recalcular($contexto),
            Projecao::ABRIR_CONTA => Projecao::abrirConta($contexto, is_array($dados['chaves'] ?? null) ? array_values($dados['chaves']) : array()),
            default => null,
        };
    }
}
