<?php

namespace Fx\Prog\Cad\Perfis;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Tela\Base;
use Fx\Framework\Seguranca\Acesso;

/**
 * Perfis (C021). Gerada por ferramentas/tela a partir de prog/cad/cad032 (grid.php: cad032GridPerfis;
 * form.php: cad032FormCadastroPerfil). Exclui como o gExcluirLinha do legado: o perfil ligado a um
 * usuário (C019), às opções (C030) ou a outra tabela é recusado pela conferência de referências
 * (Servico\Exclusao). O comando Copiar cria um perfil com os acessos de outro. As abas Acessos e Resumos/Relatórios são
 * listas filhas com a caixa de marcação (tab.php:37-41).
 */
final class Tela extends Base
{
    public const ORIGEM = 'Escolha o perfil de origem.';
    public const NOME = 'Informe o nome do perfil novo.';
    private const FALHA = 'Não foi possível copiar o perfil. Tente de novo.';

    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Configuração > Usuários/Perfis [84].
        return 84;
    }

    public function titulo(): string
    {
        return 'Perfis';
    }

    public function exclui(): bool
    {
        return true;
    }

    public function filhas(): array
    {
        return array(
            'menu' => array('rotulo' => 'Acessos: Menu', 'tela' => 'cad/perfilacessos', 'coluna' => 'C030_C021_Id'),
            'acoes' => array('rotulo' => 'Acessos: Ações', 'tela' => 'cad/perfilacoes', 'coluna' => 'C030_C021_Id'),
            'relatorios' => array('rotulo' => 'Resumos/Relatórios', 'tela' => 'cad/perfilrelatorios', 'coluna' => 'C028_C021_Id'),
        );
    }

    /** O botão Copia da lista (grid.php:30, cad032OutroCopiaPerfil). */
    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return $aba !== '' ? array() : array(array(
            'nome' => 'copiar',
            'rotulo' => 'Copiar',
            'onde' => 'lista',
            'permissao' => 84,
            'descricao' => 'Cria um perfil novo com os acessos do menu do perfil de origem.',
            'campos' => array(
                array('id' => 'origem', 'rotulo' => 'Perfil de origem', 'tipo' => 'busca', 'busca' => 'cad/perfis', 'obrigatorio' => true),
                array('id' => 'nome', 'rotulo' => 'Nome do perfil novo', 'tipo' => 'texto', 'obrigatorio' => true),
            ),
        ));
    }

    /**
     * Copia o perfil (outro.php:141-161): inclui o C021 e repete as linhas da C030 do perfil de
     * origem, com a opção (C030_C029_Id), o C030_C007_Id e o C030_Acesso_Liberado delas. Difere do
     * legado em três pontos:
     * - o nome vem do comando, não o do perfil de origem (outro.php:148);
     * - C030_Id_Perfil é o perfil novo, não o de origem (outro.php:156). Quem lê essa coluna
     *   procura o perfil do usuário (EST001.php:215, VEN012.php:9684), e o perfil copiado ficaria
     *   sem essas liberações;
     * - grava numa transação e audita a inclusão do perfil na T162.
     * Como no legado, a C028 (Resumos/Relatórios) não é copiada.
     */
    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'copiar') {
            return null;
        }
        $banco = $contexto->banco;
        $origem = is_string($dados['origem'] ?? null) ? trim($dados['origem']) : '';
        $novo = is_string($dados['nome'] ?? null) ? mb_strtoupper(trim($dados['nome']), 'UTF-8') : '';
        $erros = array();
        $achada = ctype_digit($origem) ? $banco?->consultar('SELECT C021_Id FROM C021 WHERE C021_Id = ?', array($origem)) : array();
        if (!is_array($achada) || $achada === array()) {
            $erros['origem'] = self::ORIGEM;
        }
        if ($novo === '') {
            $erros['nome'] = self::NOME;
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $perfil = 'INSERT INTO C021 (C021_Nome_Perfil) VALUES (?)';
        $id = $banco->executar($perfil, array($novo));
        $acessos = 'INSERT INTO C030 (C030_C021_Id, C030_C029_Id, C030_Id_Perfil, C030_C007_Id, C030_Acesso_Liberado)'
            . ' SELECT ?, C030_C029_Id, ?, C030_C007_Id, C030_Acesso_Liberado FROM C030 WHERE C030_C021_Id = ? ORDER BY C030_Id';
        if ($id === false || $id === '' || $id === '0'
            || $banco->executar($acessos, array($id, $id, $origem)) === false || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        Acesso::refletir($banco, 'C021', array('C021_Id' => $id));
        // A T162 é MyISAM e fica fora da transação, como na ficha.
        $auditoria = Auditoria::sql('I', 'C021', (string) $id, array('C021_Nome_Perfil' => array(null, $novo)), $perfil . '; ' . $acessos, $contexto->usuario, $contexto->ip);
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return array('ok' => true, 'chave' => (string) $id);
    }
}
