<?php

namespace Fx\Prog\Cad\Perfis;

use Fx\Dominio\Acesso\Historico;
use Fx\Dominio\Acesso\Leitura;
use Fx\Dominio\Acesso\Visibilidade;
use Fx\Framework\Contexto;
use Fx\Framework\Seguranca\Acesso;

/**
 * O perfil no inspetor da bancada (modelo F): PERFIL (quantos usam, permissões, o que vê das
 * vendas, alçada) e, no painel, quem usa, as permissões por módulo e o histórico do acesso.
 */
final class Inspecao
{
    /** @return array<string, mixed>|null */
    public static function doPerfil(Contexto $contexto, string $id): ?array
    {
        $banco = $contexto->banco;
        if ($banco === null || !ctype_digit($id)) {
            return null;
        }
        $perfil = $banco->consultar('SELECT C021_Id, C021_Nome_Perfil FROM C021 WHERE C021_Id = ?', array($id));
        if (!is_array($perfil) || !isset($perfil[0])) {
            return null;
        }
        $usuarios = $banco->consultar(
            "SELECT DISTINCT C007_Id, C007_Primeiro_Nome, C007_Nome, C007_Ativo, C007_Flag_Vendedor, CONVERT(IFNULL(C004_Nome_Abreviado, C004_Nome_Empresa) USING utf8mb4) AS empresa"
            . ' FROM C019 JOIN C007 ON C007_Id = C019_C007_Id LEFT JOIN C004 ON C004_Id = C019_C004_Id'
            . " WHERE C019_C021_Id = ? AND C007_Id <> 63 ORDER BY C007_Ativo = 'N', C007_Primeiro_Nome",
            array($id)
        );
        $usuarios = is_array($usuarios) ? $usuarios : array();
        $permissoes = $banco->consultar(
            "SELECT C029_Id, CONVERT(IFNULL(C029_Grupo, '') USING utf8mb4) AS grupo, CONVERT(IFNULL(C029_Descricao_Acesso, '') USING utf8mb4) AS descricao, C029_Flag_Tipo"
            . " FROM C029 WHERE C029_Id IN (SELECT C030_C029_Id FROM C030 WHERE C030_C021_Id = ? AND C030_Acesso_Liberado = 'S') ORDER BY C029_Grupo, C029_Descricao_Acesso",
            array($id)
        );
        $permissoes = is_array($permissoes) ? $permissoes : array();
        $acoes = count(array_filter($permissoes, static fn (array $l): bool => (string) ($l['C029_Flag_Tipo'] ?? '') === 'A'));
        $ativos = count(array_filter($usuarios, static fn (array $l): bool => (string) $l['C007_Ativo'] === 'S'));
        $novo = Acesso::fonte($banco) !== null;
        $linhas = array(
            array('rotulo' => 'Usuários ativos', 'valor' => (string) $ativos) + ($ativos === 0 ? array('tom' => 'neutro') : array()),
            array('rotulo' => 'Menus', 'valor' => (string) (count($permissoes) - $acoes)),
            array('rotulo' => 'Ações', 'valor' => (string) $acoes),
        );
        if ($novo) {
            $linhas[] = array('rotulo' => 'Clientes que vê', 'valor' => Visibilidade::OPCOES[Visibilidade::doPerfil($banco, (int) $id)]);
            $linhas[] = array('rotulo' => 'Aprova qualquer alçada', 'valor' => in_array(Visibilidade::SEM_LIMITE, Leitura::chaves($banco, (int) $id), true) ? 'Sim' : 'Não');
        }
        $tipos = \Fx\Prog\Cad\Usuarios\Inspecao::TIPOS;
        return array(
            'cabecalho' => array('titulo' => trim((string) $perfil[0]['C021_Nome_Perfil']), 'resumo' => array(), 'selos' => array()),
            'secoes' => array(array('titulo' => 'Perfil', 'linhas' => $linhas)),
            'tabelas' => array(
                array(
                    'id' => 'usuarios',
                    'titulo' => 'Quem usa',
                    'colunas' => array(array('rotulo' => 'Id', 'numero' => true), array('rotulo' => 'Usuário'), array('rotulo' => 'Nome'), array('rotulo' => 'Empresa'), array('rotulo' => 'Tipo'), array('rotulo' => 'Situação')),
                    'linhas' => array_map(static fn (array $l): array => array(
                        (string) $l['C007_Id'],
                        trim((string) $l['C007_Primeiro_Nome']),
                        trim((string) $l['C007_Nome']),
                        trim((string) $l['empresa']),
                        $tipos[(string) $l['C007_Flag_Vendedor']] ?? (string) $l['C007_Flag_Vendedor'],
                        (string) $l['C007_Ativo'] === 'S' ? 'Ativo' : 'Inativo',
                    ), $usuarios),
                    'tons' => array('coluna' => 5, 'valores' => array('Inativo' => 'neutro')),
                ),
                array(
                    'id' => 'permissoes',
                    'titulo' => 'Permissões',
                    'colunas' => array(array('rotulo' => 'Módulo'), array('rotulo' => 'Permissão'), array('rotulo' => 'Tipo'), array('rotulo' => 'Nº', 'numero' => true)),
                    'linhas' => array_map(static fn (array $l): array => array(
                        trim((string) $l['grupo']),
                        trim((string) $l['descricao']),
                        (string) ($l['C029_Flag_Tipo'] ?? '') === 'A' ? 'Ação' : 'Menu',
                        (string) $l['C029_Id'],
                    ), $permissoes),
                ),
                array(
                    'id' => 'historico',
                    'titulo' => 'Histórico do acesso',
                    'colunas' => array(array('rotulo' => 'Quando'), array('rotulo' => 'Quem'), array('rotulo' => 'O quê'), array('rotulo' => 'Detalhe')),
                    'linhas' => $novo ? array_map(static fn (array $l): array => array($l['quando'], $l['autor'], $l['acao'], $l['detalhe']), Historico::de($banco, Historico::PERFIL, (int) $id)) : array(),
                ),
            ),
        );
    }
}
