<?php

namespace Fx\Prog\Cad\Transportadoras;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Transportadoras (D022). Gerada por ferramentas/tela a partir de prog/cad/cad004 (grid.php: transportadoras;
 * form.php: form1). Edita em ficha (docs/adr/0020): são mais de trinta campos, em três assuntos.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php: Transportadoras [2].
        return 2;
    }

    public function nome(): string
    {
        return 'Transportadoras';
    }

    public function titulo(): string
    {
        return 'Nova transportadora';
    }

    public function tituloEditar(): string
    {
        return 'Transportadora';
    }

    public function desenho(): string
    {
        return 'react';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    public function abasDaLista(): array
    {
        return array('inativas' => 'Inativas');
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return $nome === 'inativas' ? Grade::inativas() : null;
    }

    /**
     * No legado se inativa pelo campo Ativo da ficha (D022A_Flag_Ativo, prog/cad/cad004/form.php:97),
     * que a ficha nova não tem. Aqui se inativa na lista e se reativa na aba Inativas, várias de uma vez.
     */
    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return $aba === 'inativas'
            ? array(array('nome' => 'reativar', 'rotulo' => 'Reativar', 'onde' => 'selecao'))
            : array(array('nome' => 'inativar', 'rotulo' => 'Inativar', 'onde' => 'selecao', 'perigo' => true));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'inativar' && $nome !== 'reativar') {
            return null;
        }
        return Situacao::mudar($contexto, $dados['chaves'] ?? array(), $nome === 'inativar' ? 'N' : 'S', ($dados['confirmado'] ?? '') === 'S');
    }

    public function cabecalho(Contexto $contexto, array $valores, ?string $acaoId): array
    {
        if ($acaoId === null || $acaoId === '' || !ctype_digit($acaoId)) {
            return array('titulo' => $this->titulo(), 'resumo' => array(), 'selos' => array());
        }
        $linhas = $contexto->banco?->consultar(
            'SELECT D020_Nome_Cidade AS cidade, D018_UF AS uf, D022A_Flag_Ativo AS ativo FROM D022'
            . ' LEFT JOIN D020 ON D020_Id = D022_D020_Id LEFT JOIN D018 ON D018_Id = D022_D018_Id'
            . ' LEFT JOIN D022A ON D022A_D022_Id = D022_Id'
            . ' WHERE D022_Id = ' . $acaoId
        );
        $linha = is_array($linhas) && isset($linhas[0]) ? $linhas[0] : array();
        return array(
            'titulo' => (string) ($valores['D022_Nome_Empresa'] ?? ''),
            'resumo' => array(
                array('rotulo' => 'Código', 'valor' => $acaoId),
                array('rotulo' => 'Cidade', 'valor' => (string) ($linha['cidade'] ?? '')),
                array('rotulo' => 'UF', 'valor' => (string) ($linha['uf'] ?? '')),
            ),
            // A lista só mostra quem está ativo na D022A (grid.php), mas a ficha abre pelo código.
            'selos' => ($linha['ativo'] ?? 'S') === 'N' ? array('Inativa') : array(),
        );
    }
}
