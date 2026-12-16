<?php

namespace Fx\Dominio\Acesso;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Seguranca\FonteDeAcesso;

/**
 * As tabelas próprias como fonte do acesso, depois da virada (docs/adr/0061). Registrada pelo
 * backend/autoload.php; só responde quando fx_acesso_estado diz fonte = fx.
 */
final class Fonte implements FonteDeAcesso
{
    /** @var array<string, bool> por conexão, para não consultar o estado a cada pergunta */
    private array $ativaEm = array();

    public function ativa(Conexao $conexao): bool
    {
        $chave = spl_object_hash($conexao);
        if (!isset($this->ativaEm[$chave])) {
            $linhas = $conexao->consultar("SELECT valor FROM fx_acesso_estado WHERE chave = 'fonte'");
            $this->ativaEm[$chave] = is_array($linhas) && (string) ($linhas[0]['valor'] ?? '') === Importacao::FONTE_FX;
        }
        return $this->ativaEm[$chave];
    }

    /** Para os testes e para virar/voltar na mesma requisição. */
    public function esquecer(): void
    {
        $this->ativaEm = array();
    }

    public function conta(Conexao $conexao, string $login): ?array
    {
        $linhas = $conexao->consultar(
            'SELECT u.id, u.senha, u.ativo, u.ip_acesso, u.hora_inicio, u.hora_fim, u.dias_nao_uteis, u.calendario,'
            . " u.nome, u.primeiro_nome, u.cargo, u.administrador, u.conta, COALESCE(c.tipo, '') AS tipo"
            . ' FROM fx_usuario u LEFT JOIN fx_usuario_comercial c ON c.usuario = u.id WHERE u.login = ? LIMIT 1',
            array($login)
        );
        if (!is_array($linhas) || !isset($linhas[0]) || (string) $linhas[0]['conta'] === 'sistema') {
            return null;
        }
        $u = $linhas[0];
        return array(
            'C007_Id' => (int) $u['id'],
            'C007_Senha' => (string) $u['senha'],
            'C007_Ativo' => (int) $u['ativo'] === 1 ? 'S' : 'N',
            'C007_IP_Acesso' => (string) $u['ip_acesso'],
            'C007_Acesso_Hora_Inicio' => (string) ($u['hora_inicio'] ?? '00:00:00'),
            'C007_Acesso_Hora_Fim' => (string) ($u['hora_fim'] ?? '00:00:00'),
            'C007_Acesso_Dias_Nao_Uteis' => (int) $u['dias_nao_uteis'] === 1 ? 'S' : 'N',
            'C007_D206_Id' => (string) ($u['calendario'] ?? ''),
            'C007_Nome' => (string) $u['nome'],
            'C007_Primeiro_Nome' => (string) $u['primeiro_nome'],
            'C007_Flag_Vendedor' => Comercial::letra((string) $u['tipo']),
            'C007_Cargo' => (string) $u['cargo'],
            'C007_Usuario_Suporte' => 'N',
        );
    }

    public function ligacoes(Conexao $conexao, int $usuario): array
    {
        $linhas = $conexao->consultar(
            'SELECT e.empresa AS C019_C004_Id, e.perfil AS C019_C021_Id, e.perfil AS C021_Id, e.ordem AS C019_Ordem_Empresa,'
            . ' C004_Id, C004_Ordem_Empresa, C004_Flag_Ativo, C004_Nome_Empresa, C004_Caminho_Sistema, C004_Banco_Configuracao'
            . ' FROM fx_usuario_empresa e LEFT JOIN C004 ON C004_Id = e.empresa WHERE e.usuario = ?',
            array($usuario)
        );
        return is_array($linhas) ? array_values($linhas) : array();
    }

    public function permissoes(Conexao $conexao, int $perfil, int $usuario): array
    {
        if ($this->administrador($conexao, $usuario)) {
            $todas = $conexao->consultar('SELECT C029_Id FROM C029');
            return is_array($todas) ? array_values(array_map(static fn (array $l): int => (int) $l['C029_Id'], $todas)) : array();
        }
        $c029 = array();
        foreach (Leitura::chaves($conexao, $perfil) as $chave) {
            $numero = Catalogo::c029DaChave($chave);
            if ($numero !== null) {
                $c029[] = $numero;
            }
        }
        return array_values(array_unique($c029));
    }

    public function administrador(Conexao $conexao, int $usuario): bool
    {
        $linhas = $conexao->consultar('SELECT administrador FROM fx_usuario WHERE id = ?', array($usuario));
        return is_array($linhas) && (int) ($linhas[0]['administrador'] ?? 0) === 1;
    }

    public function entrou(Conexao $conexao, int $usuario, ?string $novoHash): void
    {
        $conexao->executar('UPDATE fx_usuario SET ultimo_acesso = NOW() WHERE id = ?', array($usuario));
        if ($novoHash !== null && $conexao->executar('UPDATE fx_usuario SET senha = ? WHERE id = ?', array($novoHash, $usuario)) !== false) {
            $conexao->executar('UPDATE C007 SET C007_Senha = ? WHERE C007_Id = ?', array($novoHash, $usuario));
        }
    }

    public function refletir(Conexao $conexao, string $tabela, array $registro): void
    {
        $base = $conexao->consultar('SELECT DATABASE() AS base');
        Espelho::limparCache(is_array($base) ? (string) ($base[0]['base'] ?? '') : '');
        if (!$this->ativa($conexao)) {
            return;
        }
        if (!Reflexo::tabela($conexao, $tabela, $registro)) {
            error_log('[fx acesso] não foi possível refletir ' . $tabela . ' nas tabelas próprias: ' . $conexao->erro());
        }
    }
}
