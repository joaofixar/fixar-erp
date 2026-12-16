<?php

namespace Fx\Dominio\Acesso;

use Fx\Framework\Banco\Conexao;

/**
 * Grava nas tabelas do Hardness o que o legado lê para decidir o acesso (docs/adr/0061), a partir
 * das tabelas próprias. Mão única: o sistema novo manda, o legado só recebe.
 *
 * O legado (reprocessarEmpresaAtual, bibliotecas/funcoesGerais.php) acha o perfil por
 * C007 → C019 → C021, monta as permissões pela C030 com S e carrega a linha inteira da C007. E
 * guarda C007, C019, C021 e C030 no APCu (recuperarCacheTabela): sem limpar o cache, a tela
 * legada seguiria com o acesso antigo. Quem chama abre e fecha a transação.
 */
final class Espelho
{
    /** As tabelas que o legado cacheia e que o espelho muda. */
    public const CACHE = array('C007', 'C019', 'C021', 'C030');

    /**
     * O usuário: as colunas de acesso e comerciais da C007 e as ligações C019. Cria a linha da C007
     * se ela não existir (usuário criado no sistema novo). Os perfis das ligações já têm de existir
     * na C021 (espelhe o perfil antes). false se faltou o usuário ou o banco recusou.
     */
    public static function usuario(Conexao $banco, int $id): bool
    {
        $usuario = $banco->consultar(
            'SELECT u.*, c.tipo, c.supervisor, c.substituto, c.cota_mensal, c.cota_diaria, c.comissao'
            . ' FROM fx_usuario u LEFT JOIN fx_usuario_comercial c ON c.usuario = u.id WHERE u.id = ?',
            array($id)
        );
        if (!is_array($usuario) || !isset($usuario[0])) {
            return false;
        }
        $u = $usuario[0];
        $empresas = $banco->consultar('SELECT empresa, perfil, ordem FROM fx_usuario_empresa WHERE usuario = ? ORDER BY ordem, empresa', array($id));
        if (!is_array($empresas)) {
            return false;
        }
        $anteriores = json_decode((string) ($u['senhas_anteriores'] ?? '[]'), true);
        $anteriores = is_array($anteriores) ? array_values($anteriores) : array();
        $colunas = array(
            'C007_Login' => self::corte($u['login'], 20),
            'C007_Nome' => self::corte($u['nome'], 30),
            'C007_Primeiro_Nome' => self::corte($u['primeiro_nome'], 20),
            'C007_Email' => (string) $u['email'],
            'C007_Cargo' => self::corte($u['cargo'], 30),
            'C007_Senha' => (string) $u['senha'],
            'C007_Senha_Anterior_1' => (string) ($anteriores[0] ?? ''),
            'C007_Senha_Anterior_2' => (string) ($anteriores[1] ?? ''),
            'C007_Senha_Anterior_3' => (string) ($anteriores[2] ?? ''),
            'C007_Data_Alteracao_Senha' => $u['senha_alterada_em'] ?? null,
            'C007_Flag_Senha_Nao_Expira' => (int) $u['senha_nao_expira'] === 1 ? 'S' : 'N',
            'C007_Ativo' => (int) $u['ativo'] === 1 ? 'S' : 'N',
            'C007_Acesso_Hora_Inicio' => $u['hora_inicio'] ?? '00:00:00',
            'C007_Acesso_Hora_Fim' => $u['hora_fim'] ?? '00:00:00',
            'C007_IP_Acesso' => (string) $u['ip_acesso'],
            'C007_Acesso_Dias_Nao_Uteis' => (int) $u['dias_nao_uteis'] === 1 ? 'S' : 'N',
            'C007_D206_Id' => $u['calendario'] ?? null,
            'C007_Flag_Vendedor' => Comercial::letra((string) ($u['tipo'] ?? '')),
            'C007_C007_Id' => $u['supervisor'] ?? null,
            'C007_Id_Vendedor_Substituto' => (int) ($u['substituto'] ?? 0),
            'C007_Cota_Vendas_Mensal' => (string) ($u['cota_mensal'] ?? '0'),
            'C007_Cota_Vendas_Diaria' => (string) ($u['cota_diaria'] ?? '0'),
            'C007_Percentual_Comissao' => (string) ($u['comissao'] ?? '0'),
            'C007_Id_Perfil' => isset($empresas[0]) ? (int) $empresas[0]['perfil'] : null,
        );
        $existe = $banco->consultar('SELECT C007_Id FROM C007 WHERE C007_Id = ?', array($id));
        if (!is_array($existe)) {
            return false;
        }
        if ($existe === array()) {
            // C007_Tema_Layout é NOT NULL sem padrão; o resto da linha fica com os padrões do Hardness.
            $colunas = array('C007_Id' => $id, 'C007_Tema_Layout' => '') + $colunas;
            $ok = $banco->executar(
                'INSERT INTO C007 (' . implode(', ', array_keys($colunas)) . ') VALUES (' . implode(', ', array_fill(0, count($colunas), '?')) . ')',
                array_values($colunas)
            );
        } else {
            $ok = $banco->executar(
                'UPDATE C007 SET ' . implode(', ', array_map(static fn (string $c): string => $c . ' = ?', array_keys($colunas))) . ' WHERE C007_Id = ?',
                array_merge(array_values($colunas), array($id))
            );
        }
        if ($ok === false || $banco->executar('DELETE FROM C019 WHERE C019_C007_Id = ?', array($id)) === false) {
            return false;
        }
        foreach ($empresas as $empresa) {
            $ok = $banco->executar(
                'INSERT INTO C019 (C019_C021_Id, C019_C004_Id, C019_C007_Id, C019_Ordem_Empresa) VALUES (?, ?, ?, ?)',
                array((int) $empresa['perfil'], (int) $empresa['empresa'], $id, (int) $empresa['ordem'])
            );
            if ($ok === false) {
                return false;
            }
        }
        return true;
    }

    /**
     * O perfil: o nome na C021 (cria a linha com o mesmo id se faltar) e a C030. Cada C029 fica S
     * se o perfil tem a chave dela e N se não tem; a C029 sem linha no perfil só ganha linha quando
     * vira S, porque o legado lê só as S. false se faltou o perfil ou o banco recusou.
     */
    public static function perfil(Conexao $banco, int $id): bool
    {
        $perfil = $banco->consultar('SELECT id, nome FROM fx_perfil WHERE id = ?', array($id));
        if (!is_array($perfil) || !isset($perfil[0])) {
            return false;
        }
        $nome = self::corte($perfil[0]['nome'], 50);
        $ok = $banco->executar(
            'INSERT INTO C021 (C021_Id, C021_Nome_Perfil) VALUES (?, ?) ON DUPLICATE KEY UPDATE C021_Nome_Perfil = VALUES(C021_Nome_Perfil)',
            array($id, $nome)
        );
        if ($ok === false) {
            return false;
        }
        $liberadas = array();
        foreach (Leitura::chaves($banco, $id) as $chave) {
            $c029 = Catalogo::c029DaChave($chave);
            if ($c029 !== null) {
                $liberadas[$c029] = true;
            }
        }
        $lista = $liberadas === array() ? '0' : implode(', ', array_map('intval', array_keys($liberadas)));
        $ok = $banco->executar(
            "UPDATE C030 SET C030_Acesso_Liberado = IF(C030_C029_Id IN (" . $lista . "), 'S', 'N') WHERE C030_C021_Id = ?",
            array($id)
        );
        if ($ok === false) {
            return false;
        }
        $tem = $banco->consultar('SELECT DISTINCT C030_C029_Id FROM C030 WHERE C030_C021_Id = ?', array($id));
        if (!is_array($tem)) {
            return false;
        }
        foreach ($tem as $linha) {
            unset($liberadas[(int) $linha['C030_C029_Id']]);
        }
        foreach (array_keys($liberadas) as $c029) {
            $ok = $banco->executar(
                "INSERT INTO C030 (C030_C021_Id, c030_C029_Id, C030_Id_Perfil, C030_Acesso_Liberado) VALUES (?, ?, ?, 'S')",
                array($id, $c029, $id)
            );
            if ($ok === false) {
                return false;
            }
        }
        return true;
    }

    /**
     * Limpa o cache das tabelas de acesso que o legado guarda no APCu, para a próxima tela legada
     * reler do banco. A chave é a de processarCacheTabela: "cache{TABELA}-{banco}". Só alcança o
     * APCu do próprio processo PHP-FPM: rodar pelo terminal não limpa o cache do servidor web.
     */
    public static function limparCache(string $nomeDoBanco): void
    {
        if ($nomeDoBanco === '' || !function_exists('apcu_delete')) {
            return;
        }
        foreach (self::CACHE as $tabela) {
            apcu_delete('cache' . $tabela . '-' . $nomeDoBanco);
        }
    }

    private static function corte(mixed $valor, int $tamanho): string
    {
        return mb_substr((string) $valor, 0, $tamanho);
    }
}
