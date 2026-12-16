<?php

namespace Fx\Dominio\Acesso;

use Fx\Framework\Banco\Conexao;

/**
 * Traz o acesso do legado para as tabelas próprias (docs/adr/0061): C007 → fx_usuario e
 * fx_usuario_comercial, C019 → fx_usuario_empresa, C021 → fx_perfil, C030 liberada → fx_perfil_permissao.
 *
 * Enquanto a fonte for o legado, pode rodar quantas vezes quiser: cada rodada deixa as tabelas
 * próprias iguais ao legado, numa transação. Depois da virada (fonte = fx) recusa, porque aí quem
 * manda são as tabelas próprias e o legado só recebe o espelho.
 */
final class Importacao
{
    public const FONTE_LEGADO = 'legado';
    public const FONTE_FX = 'fx';
    public const DEPOIS_DA_VIRADA = 'O acesso já é do sistema novo: a importação do legado não roda mais.';

    /** O usuário que o legado trata como root (isRoot em reprocessarEmpresaAtual). */
    public const ROOT = 63;

    /** O que se lê da C007 para montar o usuário (a importação inteira e o Reflexo de um só). */
    public const COLUNAS_C007 = 'C007_Id, C007_Login, C007_Nome, C007_Primeiro_Nome, C007_Email, C007_Cargo, C007_Senha,'
        . ' C007_Senha_Anterior_1, C007_Senha_Anterior_2, C007_Senha_Anterior_3, C007_Data_Alteracao_Senha,'
        . ' C007_Flag_Senha_Nao_Expira, C007_Ativo, C007_D024_Id, C007_Acesso_Hora_Inicio, C007_Acesso_Hora_Fim,'
        . ' C007_IP_Acesso, C007_Acesso_Dias_Nao_Uteis, C007_D206_Id, C007_Ultimo_Acesso, C007_Flag_Vendedor,'
        . ' C007_C007_Id, C007_Id_Vendedor_Substituto, C007_Cota_Vendas_Mensal, C007_Cota_Vendas_Diaria,'
        . ' C007_Percentual_Comissao';

    /** De onde vem o acesso hoje: legado (antes da virada) ou fx. */
    public static function fonte(Conexao $banco): string
    {
        $linhas = $banco->consultar("SELECT valor FROM fx_acesso_estado WHERE chave = 'fonte'");
        $valor = is_array($linhas) && isset($linhas[0]) ? (string) ($linhas[0]['valor'] ?? '') : '';
        return $valor === self::FONTE_FX ? self::FONTE_FX : self::FONTE_LEGADO;
    }

    /**
     * Uma rodada completa. Devolve as contagens, ou o motivo da recusa.
     *
     * @return array{usuarios: int, perfis: int, permissoes: int, empresas: int}|string
     */
    public static function rodar(Conexao $banco): array|string
    {
        if (!Estrutura::garantir($banco)) {
            return 'Não foi possível criar as tabelas do acesso: ' . $banco->erro();
        }
        if (self::fonte($banco) === self::FONTE_FX) {
            return self::DEPOIS_DA_VIRADA;
        }
        if (!$banco->iniciar()) {
            return 'Não foi possível abrir a transação: ' . $banco->erro();
        }
        $contagem = self::copiar($banco);
        if (is_string($contagem)) {
            $banco->desfazer();
            return $contagem;
        }
        $estado = $banco->executar(
            "INSERT INTO fx_acesso_estado (chave, valor) VALUES ('importado_em', NOW())"
            . ' ON DUPLICATE KEY UPDATE valor = VALUES(valor)'
        );
        if ($estado === false || !$banco->confirmar()) {
            $banco->desfazer();
            return 'Não foi possível confirmar a importação: ' . $banco->erro();
        }
        return $contagem;
    }

    /**
     * Como o legado classifica a conta: root e hard_* não entram pela porta nova; a conta ligada a
     * um cliente (C007_D024_Id) é do portal e o legado não lhe dá perfil.
     *
     * @param array<string, mixed> $linha da C007
     */
    public static function conta(array $linha): string
    {
        $login = strtolower(trim((string) ($linha['C007_Login'] ?? '')));
        if ($login === 'root' || str_starts_with($login, 'hard_')) {
            return 'sistema';
        }
        if ((int) ($linha['C007_D024_Id'] ?? 0) > 0) {
            return 'portal';
        }
        return 'pessoa';
    }

    /** @return array{usuarios: int, perfis: int, permissoes: int, empresas: int}|string */
    private static function copiar(Conexao $banco): array|string
    {
        $usuarios = $banco->consultar('SELECT ' . self::COLUNAS_C007 . ' FROM C007 ORDER BY C007_Id');
        if ($usuarios === false) {
            return 'Não foi possível ler a C007: ' . $banco->erro();
        }
        foreach ($usuarios as $linha) {
            if (!self::usuario($banco, $linha) || !self::comercial($banco, $linha)) {
                return 'Não foi possível gravar o usuário ' . (int) $linha['C007_Id'] . ': ' . $banco->erro();
            }
        }
        foreach (array('fx_usuario WHERE id', 'fx_usuario_comercial WHERE usuario') as $alvo) {
            if ($banco->executar('DELETE FROM ' . $alvo . ' NOT IN (SELECT C007_Id FROM C007)') === false) {
                return 'Não foi possível tirar os usuários que saíram da C007: ' . $banco->erro();
            }
        }

        $perfis = $banco->consultar('SELECT C021_Id, C021_Nome_Perfil FROM C021 ORDER BY C021_Id');
        if ($perfis === false) {
            return 'Não foi possível ler a C021: ' . $banco->erro();
        }
        foreach ($perfis as $linha) {
            if (!self::perfil($banco, $linha)) {
                return 'Não foi possível gravar o perfil ' . (int) $linha['C021_Id'] . ': ' . $banco->erro();
            }
        }
        if ($banco->executar('DELETE FROM fx_perfil WHERE id NOT IN (SELECT C021_Id FROM C021)') === false) {
            return 'Não foi possível tirar os perfis que saíram da C021: ' . $banco->erro();
        }

        // As liberadas (o legado só lê S). A mesma C029 repetida no perfil vira uma linha só.
        $liberadas = $banco->consultar(
            "SELECT DISTINCT C030_C021_Id, C030_C029_Id FROM C030 WHERE C030_Acesso_Liberado = 'S'"
            . ' AND C030_C021_Id IN (SELECT C021_Id FROM C021) ORDER BY C030_C021_Id, C030_C029_Id'
        );
        if ($liberadas === false || $banco->executar('DELETE FROM fx_perfil_permissao') === false) {
            return 'Não foi possível ler a C030: ' . $banco->erro();
        }
        $permissoes = 0;
        foreach ($liberadas as $linha) {
            $gravou = self::permissao($banco, $linha);
            if ($gravou === false) {
                return 'Não foi possível gravar a permissão ' . (int) $linha['C030_C029_Id'] . ': ' . $banco->erro();
            }
            $permissoes += $gravou ? 1 : 0;
        }

        // O legado acha o perfil da empresa pela primeira C019 que casa; aqui vale a de menor id.
        $ligacoes = $banco->consultar(
            'SELECT C019_C007_Id, C019_C004_Id, C019_C021_Id, C019_Ordem_Empresa FROM C019 ORDER BY C019_Id'
        );
        if ($ligacoes === false || $banco->executar('DELETE FROM fx_usuario_empresa') === false) {
            return 'Não foi possível ler a C019: ' . $banco->erro();
        }
        $empresas = 0;
        foreach ($ligacoes as $linha) {
            if (!self::empresa($banco, $linha)) {
                return 'Não foi possível gravar a empresa do usuário ' . (int) $linha['C019_C007_Id'] . ': ' . $banco->erro();
            }
            $empresas++;
        }
        return array('usuarios' => count($usuarios), 'perfis' => count($perfis), 'permissoes' => $permissoes, 'empresas' => $empresas);
    }

    /** @param array<string, mixed> $linha C021_Id e C021_Nome_Perfil */
    public static function perfil(Conexao $banco, array $linha): bool
    {
        return $banco->executar(
            'INSERT INTO fx_perfil (id, nome) VALUES (?, ?) ON DUPLICATE KEY UPDATE nome = VALUES(nome)',
            array((int) $linha['C021_Id'], self::texto($linha['C021_Nome_Perfil'] ?? '', 60))
        ) !== false;
    }

    /**
     * Uma C030 liberada vira a chave do catálogo. null = linha sem C029 (pulada); false = falha.
     *
     * @param array<string, mixed> $linha C030_C021_Id e C030_C029_Id
     */
    public static function permissao(Conexao $banco, array $linha): ?bool
    {
        $c029 = (int) ($linha['C030_C029_Id'] ?? 0);
        if ($c029 <= 0) {
            return null;
        }
        return $banco->executar(
            'INSERT IGNORE INTO fx_perfil_permissao (perfil, permissao) VALUES (?, ?)',
            array((int) $linha['C030_C021_Id'], Catalogo::chaveDaC029($c029))
        ) !== false;
    }

    /**
     * Uma C019. Quem chama lê em ordem de C019_Id: a primeira da empresa vale (INSERT IGNORE).
     *
     * @param array<string, mixed> $linha
     */
    public static function empresa(Conexao $banco, array $linha): bool
    {
        return $banco->executar(
            'INSERT IGNORE INTO fx_usuario_empresa (usuario, empresa, perfil, ordem) VALUES (?, ?, ?, ?)',
            array((int) $linha['C019_C007_Id'], (int) $linha['C019_C004_Id'], (int) $linha['C019_C021_Id'], (int) ($linha['C019_Ordem_Empresa'] ?? 0))
        ) !== false;
    }

    /**
     * Grava o usuário da linha da C007. Com $manterAdministrador (o Reflexo, depois da virada), o
     * administrador de quem já existe fica como está: ele não mora na C007.
     *
     * @param array<string, mixed> $linha
     */
    public static function usuario(Conexao $banco, array $linha, bool $manterAdministrador = false): bool
    {
        $anteriores = array();
        foreach (array('C007_Senha_Anterior_1', 'C007_Senha_Anterior_2', 'C007_Senha_Anterior_3') as $coluna) {
            $anteriores[] = (string) ($linha[$coluna] ?? '');
        }
        $valores = array(
            'id' => (int) $linha['C007_Id'],
            'login' => self::texto($linha['C007_Login'] ?? '', 40),
            'nome' => self::texto($linha['C007_Nome'] ?? '', 60),
            'primeiro_nome' => self::texto($linha['C007_Primeiro_Nome'] ?? '', 30),
            'email' => self::texto($linha['C007_Email'] ?? '', 200),
            'cargo' => self::texto($linha['C007_Cargo'] ?? '', 40),
            'senha' => (string) ($linha['C007_Senha'] ?? ''),
            'senhas_anteriores' => (string) json_encode($anteriores),
            'senha_alterada_em' => self::data($linha['C007_Data_Alteracao_Senha'] ?? null),
            'senha_nao_expira' => (string) ($linha['C007_Flag_Senha_Nao_Expira'] ?? '') === 'S' ? 1 : 0,
            'ativo' => (string) ($linha['C007_Ativo'] ?? '') === 'S' ? 1 : 0,
            'administrador' => (int) $linha['C007_Id'] === self::ROOT ? 1 : 0,
            'conta' => self::conta($linha),
            'hora_inicio' => self::hora($linha['C007_Acesso_Hora_Inicio'] ?? null),
            'hora_fim' => self::hora($linha['C007_Acesso_Hora_Fim'] ?? null),
            'ip_acesso' => self::texto($linha['C007_IP_Acesso'] ?? '', 200),
            'dias_nao_uteis' => (string) ($linha['C007_Acesso_Dias_Nao_Uteis'] ?? '') === 'N' ? 0 : 1,
            'calendario' => (int) ($linha['C007_D206_Id'] ?? 0) > 0 ? (int) $linha['C007_D206_Id'] : null,
            'ultimo_acesso' => self::dataHora($linha['C007_Ultimo_Acesso'] ?? null),
        );
        $colunas = array_keys($valores);
        $atualizar = array_map(
            static fn (string $c): string => $c . ' = VALUES(' . $c . ')',
            array_values(array_filter(array_slice($colunas, 1), static fn (string $c): bool => !$manterAdministrador || $c !== 'administrador'))
        );
        return $banco->executar(
            'INSERT INTO fx_usuario (' . implode(', ', $colunas) . ') VALUES (' . implode(', ', array_fill(0, count($colunas), '?')) . ')'
            . ' ON DUPLICATE KEY UPDATE ' . implode(', ', $atualizar),
            array_values($valores)
        ) !== false;
    }

    /** @param array<string, mixed> $linha */
    public static function comercial(Conexao $banco, array $linha): bool
    {
        $supervisor = (int) ($linha['C007_C007_Id'] ?? 0);
        $substituto = (int) ($linha['C007_Id_Vendedor_Substituto'] ?? 0);
        return $banco->executar(
            'INSERT INTO fx_usuario_comercial (usuario, tipo, supervisor, substituto, cota_mensal, cota_diaria, comissao)'
            . ' VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE tipo = VALUES(tipo), supervisor = VALUES(supervisor),'
            . ' substituto = VALUES(substituto), cota_mensal = VALUES(cota_mensal), cota_diaria = VALUES(cota_diaria), comissao = VALUES(comissao)',
            array(
                (int) $linha['C007_Id'],
                Comercial::tipo((string) ($linha['C007_Flag_Vendedor'] ?? '')),
                $supervisor > 0 ? $supervisor : null,
                $substituto > 0 ? $substituto : null,
                (string) (float) ($linha['C007_Cota_Vendas_Mensal'] ?? 0),
                (string) (float) ($linha['C007_Cota_Vendas_Diaria'] ?? 0),
                (string) (float) ($linha['C007_Percentual_Comissao'] ?? 0),
            )
        ) !== false;
    }

    private static function texto(mixed $valor, int $tamanho): string
    {
        return mb_substr(trim((string) $valor), 0, $tamanho);
    }

    /** Hora vazia, nula ou zerada: sem restrição (null). */
    public static function hora(mixed $valor): ?string
    {
        $texto = trim((string) $valor);
        return preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $texto) === 1 && $texto !== '00:00:00' && $texto !== '00:00' ? $texto : null;
    }

    private static function data(mixed $valor): ?string
    {
        $texto = substr(trim((string) $valor), 0, 10);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $texto) === 1 && $texto !== '0000-00-00' ? $texto : null;
    }

    private static function dataHora(mixed $valor): ?string
    {
        $texto = trim((string) $valor);
        return preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $texto) === 1 && !str_starts_with($texto, '0000') ? $texto : null;
    }
}
