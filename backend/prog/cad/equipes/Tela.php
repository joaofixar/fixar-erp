<?php

namespace Fx\Prog\Cad\Equipes;

use Fx\Dominio\Acesso\Equipes;
use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Equipes de vendas (fx_equipe; docs/adr/0061): responsáveis e vendedores. Aqui se cria, renomeia,
 * ativa e exclui a equipe; quem entra e sai é pela lista de Usuários (marcar e "Equipe de vendas").
 * Só grava depois da virada do acesso. Aba da janela Configuração > Usuários/Perfis.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 84;
    }

    public function titulo(): string
    {
        return 'Equipes de vendas';
    }

    public function tituloEditar(): string
    {
        return 'Equipe de vendas';
    }

    public function exclui(): bool
    {
        return true;
    }

    public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
    {
        if ($contexto->banco === null || !ctype_digit($chave)) {
            return null;
        }
        foreach (Equipes::listar($contexto->banco) as $equipe) {
            if ($equipe['id'] !== (int) $chave) {
                continue;
            }
            $contagem = array_count_values(array_column($equipe['membros'], 'papel'));
            return array(
                'cabecalho' => array('titulo' => $equipe['nome'], 'resumo' => array(), 'selos' => $equipe['ativo'] ? array() : array('Inativa')),
                'secoes' => array(array('titulo' => 'Equipe', 'linhas' => array(
                    array('rotulo' => 'Responsáveis', 'valor' => (string) ($contagem[Equipes::RESPONSAVEL] ?? 0)),
                    array('rotulo' => 'Vendedores', 'valor' => (string) ($contagem[Equipes::VENDEDOR] ?? 0)),
                    array('rotulo' => 'Situação', 'valor' => $equipe['ativo'] ? 'Ativa' : 'Inativa', 'tom' => $equipe['ativo'] ? 'sucesso' : 'perigo'),
                ))),
                'tabelas' => array(array(
                    'id' => 'membros',
                    'titulo' => 'Membros',
                    'colunas' => array(array('rotulo' => 'Id', 'numero' => true), array('rotulo' => 'Nome'), array('rotulo' => 'Papel')),
                    'linhas' => array_map(static fn (array $m): array => array(
                        (string) $m['usuario'],
                        $m['nome'],
                        $m['papel'] === Equipes::RESPONSAVEL ? 'Responsável' : 'Vendedor',
                    ), $equipe['membros']),
                )),
            );
        }
        return null;
    }
}
