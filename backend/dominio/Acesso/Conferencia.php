<?php

namespace Fx\Dominio\Acesso;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Seguranca\Permissoes;

/**
 * Compara, usuário por usuário e empresa por empresa, o acesso que o legado dá (C007, C019, C021,
 * C030, do jeito de reprocessarEmpresaAtual) com o que as tabelas próprias dão (Leitura). A virada
 * só acontece com a lista vazia (docs/adr/0061). Só lê.
 */
final class Conferencia
{
    /**
     * As diferenças, uma por linha legível. Lista vazia = os dois lados dão o mesmo acesso.
     *
     * @return list<string>|string a lista, ou o motivo de não ter conseguido ler
     */
    public static function rodar(Conexao $banco): array|string
    {
        $legado = $banco->consultar(
            'SELECT C007_Id, C007_Login, C007_Ativo, C007_Senha, C007_D024_Id, C007_Flag_Vendedor, C007_C007_Id,'
            . ' C007_Acesso_Hora_Inicio, C007_Acesso_Hora_Fim, C007_IP_Acesso FROM C007 ORDER BY C007_Id'
        );
        $novo = $banco->consultar(
            'SELECT u.id, u.login, u.ativo, u.senha, u.hora_inicio, u.hora_fim, u.ip_acesso, c.tipo, c.supervisor'
            . ' FROM fx_usuario u LEFT JOIN fx_usuario_comercial c ON c.usuario = u.id'
        );
        if ($legado === false || $novo === false) {
            return 'Não foi possível ler os usuários: ' . $banco->erro();
        }
        $porId = array();
        foreach ($novo as $linha) {
            $porId[(int) $linha['id']] = $linha;
        }
        $diferencas = array();
        foreach ($legado as $linha) {
            $id = (int) $linha['C007_Id'];
            $nome = '#' . $id . ' ' . trim((string) $linha['C007_Login']);
            if (!isset($porId[$id])) {
                $diferencas[] = $nome . ': não está nas tabelas novas';
                continue;
            }
            $n = $porId[$id];
            unset($porId[$id]);
            $campos = array(
                'login' => array(trim((string) $linha['C007_Login']), (string) $n['login']),
                'ativo' => array((string) $linha['C007_Ativo'] === 'S' ? '1' : '0', (string) (int) $n['ativo']),
                'senha' => array((string) $linha['C007_Senha'], (string) $n['senha']),
                'tipo comercial' => array(Comercial::tipo((string) $linha['C007_Flag_Vendedor']), (string) ($n['tipo'] ?? '')),
                'supervisor' => array((string) (int) $linha['C007_C007_Id'], (string) (int) ($n['supervisor'] ?? 0)),
                'hora de início' => array((string) Importacao::hora($linha['C007_Acesso_Hora_Inicio']), (string) ($n['hora_inicio'] ?? '')),
                'hora de fim' => array((string) Importacao::hora($linha['C007_Acesso_Hora_Fim']), (string) ($n['hora_fim'] ?? '')),
                'IP' => array(trim((string) $linha['C007_IP_Acesso']), (string) $n['ip_acesso']),
            );
            foreach ($campos as $campo => $par) {
                if ($par[0] !== $par[1]) {
                    $diferencas[] = $nome . ': ' . $campo . ' difere' . ($campo === 'senha' ? '' : ' (legado "' . $par[0] . '", novo "' . $par[1] . '")');
                }
            }
            // O legado não dá perfil à conta do portal (C007_D024_Id preenchido).
            if ((int) ($linha['C007_D024_Id'] ?? 0) > 0) {
                continue;
            }
            $empresas = $banco->consultar('SELECT DISTINCT C019_C004_Id FROM C019 WHERE C019_C007_Id = ?', array($id));
            $empresasNovas = $banco->consultar('SELECT empresa FROM fx_usuario_empresa WHERE usuario = ?', array($id));
            if ($empresas === false || $empresasNovas === false) {
                return 'Não foi possível ler as empresas do usuário ' . $id . ': ' . $banco->erro();
            }
            $todas = array();
            foreach ($empresas as $e) {
                $todas[(int) $e['C019_C004_Id']] = true;
            }
            foreach ($empresasNovas as $e) {
                $todas[(int) $e['empresa']] = true;
            }
            foreach (array_keys($todas) as $empresa) {
                $perfilLegado = self::perfilDoLegado($banco, $id, $empresa);
                $perfilNovo = Leitura::perfil($banco, $id, $empresa);
                if ($perfilLegado !== $perfilNovo) {
                    $diferencas[] = $nome . ' na empresa ' . $empresa . ': perfil difere (legado ' . $perfilLegado . ', novo ' . $perfilNovo . ')';
                    continue;
                }
                $doLegado = Permissoes::doPerfil($banco, $perfilLegado, $id);
                sort($doLegado);
                $doNovo = Leitura::c029($banco, $id, $empresa);
                $faltam = array_diff($doLegado, $doNovo);
                $sobram = array_diff($doNovo, $doLegado);
                if ($faltam !== array()) {
                    $diferencas[] = $nome . ' na empresa ' . $empresa . ': o novo não dá ' . implode(', ', $faltam);
                }
                if ($sobram !== array()) {
                    $diferencas[] = $nome . ' na empresa ' . $empresa . ': o novo dá a mais ' . implode(', ', $sobram);
                }
            }
        }
        foreach ($porId as $id => $linha) {
            $diferencas[] = '#' . $id . ' ' . (string) $linha['login'] . ': está nas tabelas novas e não na C007';
        }
        return $diferencas;
    }

    /** O perfil que o legado acha: a primeira C019 do usuário na empresa (reprocessarEmpresaAtual). */
    private static function perfilDoLegado(Conexao $banco, int $usuario, int $empresa): int
    {
        $linhas = $banco->consultar(
            'SELECT C021_Id FROM C019 JOIN C021 ON C021_Id = C019_C021_Id WHERE C019_C007_Id = ? AND C019_C004_Id = ? ORDER BY C019_Id LIMIT 1',
            array($usuario, $empresa)
        );
        return is_array($linhas) && isset($linhas[0]) ? (int) $linhas[0]['C021_Id'] : 0;
    }
}
