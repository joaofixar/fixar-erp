<?php

namespace Fx\Prog\Cad\Perfis;

use Fx\Dominio\Acesso\Catalogo;
use Fx\Dominio\Acesso\Historico;
use Fx\Dominio\Acesso\Leitura;
use Fx\Dominio\Acesso\Visibilidade;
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
    public const ANTES_DA_VIRADA = 'Vale depois da virada do acesso (acessos.php virar).';
    private const FALHA_VENDAS = 'Não foi possível gravar. Tente de novo.';

    /** A ficha é a janela livre do perfil (livres/cad/perfil.tsx), em aba própria. */
    public function edicao(): string
    {
        return 'livre';
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'perfil') {
            return null;
        }
        return Ficha::ler($contexto, trim((string) ($dados['id'] ?? ''))) ?? array('erro' => Ficha::NAO_ACHADO);
    }

    public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
    {
        return $aba === '' ? Inspecao::doPerfil($contexto, $chave) : null;
    }

    public function indicadores(Contexto $contexto, string $aba): array
    {
        if ($aba !== '' || $contexto->banco === null) {
            return array();
        }
        $linhas = $contexto->banco->consultar(
            'SELECT COUNT(*) AS perfis, SUM(NOT EXISTS (SELECT 1 FROM C019 JOIN C007 ON C007_Id = C019_C007_Id AND C007_Ativo = \'S\' WHERE C019_C021_Id = C021_Id)) AS vazios FROM C021'
        );
        $l = is_array($linhas) && isset($linhas[0]) ? $linhas[0] : array();
        return array(
            array('rotulo' => 'Perfis', 'quantidade' => (int) ($l['perfis'] ?? 0)),
            array('rotulo' => 'Sem usuário ativo', 'quantidade' => (int) ($l['vazios'] ?? 0)) + ((int) ($l['vazios'] ?? 0) > 0 ? array('tom' => 'atencao') : array()),
        );
    }

    /** Depois da virada: o que o perfil vê das vendas e se aprova qualquer alçada (só no sistema novo). */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        $banco = $contexto->banco;
        if ($banco === null || Acesso::fonte($banco) === null || $acaoId === null || !ctype_digit($acaoId)) {
            return array();
        }
        return array(array(
            'nome' => 'compras',
            'rotulo' => 'Compras',
            'permissao' => 84,
            'descricao' => 'Se quem tem este perfil aprova ordem de compra e Purchase Order de qualquer valor. Sem isso, cada um aprova até os limites do próprio usuário.',
            'campos' => array(
                array('id' => 'semLimite', 'rotulo' => 'Aprova OC de qualquer valor', 'tipo' => 'escolha', 'opcoes' => array('S' => 'Sim', 'N' => 'Não'), 'valor' => in_array(Catalogo::COMPRAS_SEM_LIMITE, Leitura::chaves($banco, (int) $acaoId), true) ? 'S' : 'N', 'obrigatorio' => true),
                array('id' => 'semLimitePo', 'rotulo' => 'Aprova PO de qualquer valor', 'tipo' => 'escolha', 'opcoes' => array('S' => 'Sim', 'N' => 'Não'), 'valor' => in_array(Catalogo::PO_SEM_LIMITE, Leitura::chaves($banco, (int) $acaoId), true) ? 'S' : 'N', 'obrigatorio' => true),
            ),
        ), array(
            'nome' => 'vendas',
            'rotulo' => 'Vendas',
            'permissao' => 84,
            'descricao' => 'Quais clientes (e os orçamentos, pedidos e títulos deles) quem tem este perfil vê, e se aprova orçamento e pedido de qualquer alçada. O vendedor vê só os dele, seja qual for o perfil.',
            'campos' => array(
                array('id' => 'visibilidade', 'rotulo' => 'Clientes que vê', 'tipo' => 'escolha', 'opcoes' => Visibilidade::OPCOES, 'valor' => Visibilidade::doPerfil($banco, (int) $acaoId), 'obrigatorio' => true),
                array('id' => 'semLimite', 'rotulo' => 'Aprova qualquer alçada', 'tipo' => 'escolha', 'opcoes' => array('S' => 'Sim', 'N' => 'Não'), 'valor' => in_array(Visibilidade::SEM_LIMITE, Leitura::chaves($banco, (int) $acaoId), true) ? 'S' : 'N', 'obrigatorio' => true),
            ),
        ));
    }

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
        if ($nome === 'vendas') {
            return $this->vendas($contexto, $dados);
        }
        if ($nome === 'compras') {
            return $this->compras($contexto, $dados);
        }
        if ($nome === 'gravarPerfil') {
            return $contexto->pode(84) ? Ficha::gravar($contexto, $dados) : array('ok' => false, 'geral' => self::SEM_PERMISSAO);
        }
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

    /** Liga ou desliga compras.oc.sem_limite e comex.po.sem_limite no perfil (depois da virada). O que não veio no envio fica como está. */
    private function compras(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        $id = (string) ($dados['chave'] ?? '');
        if ($banco === null || !$contexto->pode(84)) {
            return array('ok' => false, 'geral' => self::SEM_PERMISSAO);
        }
        if (Acesso::fonte($banco) === null) {
            return array('ok' => false, 'geral' => self::ANTES_DA_VIRADA);
        }
        $existe = ctype_digit($id) ? $banco->consultar('SELECT id FROM fx_perfil WHERE id = ?', array($id)) : array();
        if (!is_array($existe) || $existe === array()) {
            return array('ok' => false, 'geral' => 'Perfil não encontrado.');
        }
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA_VENDAS);
        }
        $ok = true;
        $mudou = array();
        foreach (array('semLimite' => array(Catalogo::COMPRAS_SEM_LIMITE, 'OC'), 'semLimitePo' => array(Catalogo::PO_SEM_LIMITE, 'PO')) as $campo => [$permissao, $documento]) {
            if (!isset($dados[$campo])) {
                continue;
            }
            $liga = $dados[$campo] === 'S';
            $ok = $ok && $banco->executar(
                $liga ? 'INSERT IGNORE INTO fx_perfil_permissao (perfil, permissao) VALUES (?, ?)' : 'DELETE FROM fx_perfil_permissao WHERE perfil = ? AND permissao = ?',
                array($id, $permissao)
            ) !== false;
            $mudou[] = $documento . ' de qualquer valor: ' . ($liga ? 'sim' : 'não');
        }
        $ok = $ok && Historico::registrar($banco, $contexto->usuario, Historico::PERFIL, (int) $id, 'Alterou as compras do perfil', implode('; ', $mudou));
        if (!$ok || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA_VENDAS);
        }
        return array('ok' => true, 'chave' => $id);
    }

    private function vendas(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        $id = (string) ($dados['chave'] ?? '');
        if ($banco === null || !$contexto->pode(84)) {
            return array('ok' => false, 'geral' => self::SEM_PERMISSAO);
        }
        if (Acesso::fonte($banco) === null) {
            return array('ok' => false, 'geral' => self::ANTES_DA_VIRADA);
        }
        $existe = ctype_digit($id) ? $banco->consultar('SELECT id FROM fx_perfil WHERE id = ?', array($id)) : array();
        $visibilidade = (string) ($dados['visibilidade'] ?? '');
        if (!is_array($existe) || $existe === array()) {
            return array('ok' => false, 'geral' => 'Perfil não encontrado.');
        }
        if (!isset(Visibilidade::OPCOES[$visibilidade])) {
            return array('ok' => false, 'erros' => array('visibilidade' => 'Escolha quais clientes o perfil vê.'));
        }
        $semLimite = ($dados['semLimite'] ?? '') === 'S';
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA_VENDAS);
        }
        $ok = $banco->executar('UPDATE fx_perfil SET visibilidade = ? WHERE id = ?', array($visibilidade, $id)) !== false
            && $banco->executar(
                $semLimite ? 'INSERT IGNORE INTO fx_perfil_permissao (perfil, permissao) VALUES (?, ?)' : 'DELETE FROM fx_perfil_permissao WHERE perfil = ? AND permissao = ?',
                array($id, Visibilidade::SEM_LIMITE)
            ) !== false
            && Historico::registrar($banco, $contexto->usuario, Historico::PERFIL, (int) $id, 'Alterou as vendas do perfil', 'Clientes: ' . Visibilidade::OPCOES[$visibilidade] . '; qualquer alçada: ' . ($semLimite ? 'sim' : 'não'));
        if (!$ok || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA_VENDAS);
        }
        return array('ok' => true, 'chave' => $id);
    }
}
