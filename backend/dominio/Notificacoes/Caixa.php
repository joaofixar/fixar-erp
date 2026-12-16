<?php

namespace Fx\Dominio\Notificacoes;

use Fx\Framework\Banco\Conexao;

/**
 * A caixa de notificações de cada pessoa, por empresa (fx_notificacao, docs/adr/0060). Quem
 * manda é a Vigia (as marcas dos documentos) e, quando o framework age sem marca, quem agiu.
 *
 * Uma ação é o que o botão da notificação faz:
 *  - abrir: vai ao registro pelo Ir para (`ir`, como "PED 595240"), que respeita o perfil e a carteira;
 *  - comando: chama o comando da tela (`rota`, `nome`, `chave`), o mesmo que o botão da tela chama,
 *    com as mesmas conferências. `principal` pinta o botão com o acento.
 */
final class Caixa
{
    public const POR_PAGINA = 30;
    public const NOVAS = 10;

    /**
     * @param array{empresa: int, usuario: int, tipo: string, titulo: string, detalhe?: string,
     *              documento?: string, numero?: string, acoes?: list<array<string, mixed>>, lida?: bool} $aviso
     */
    public static function enviar(Conexao $banco, array $aviso): bool
    {
        if ($aviso['empresa'] <= 0 || $aviso['usuario'] <= 0 || !Tipos::existe($aviso['tipo'])) {
            return false;
        }
        $acoes = json_encode($aviso['acoes'] ?? array(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $sql = 'INSERT INTO fx_notificacao (empresa, usuario, tipo, titulo, detalhe, documento, numero, acoes, lida_em)'
            . ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ' . (($aviso['lida'] ?? false) ? 'NOW()' : 'NULL') . ')';
        $valores = array(
            (string) $aviso['empresa'],
            (string) $aviso['usuario'],
            $aviso['tipo'],
            self::cabido($aviso['titulo'], 200),
            self::cabido($aviso['detalhe'] ?? '', 500),
            self::cabido($aviso['documento'] ?? '', 20),
            self::cabido($aviso['numero'] ?? '', 20),
            $acoes === false || strlen($acoes) > 1000 ? '[]' : $acoes,
        );
        $gravou = $banco->executar($sql, $valores);
        if ($gravou === false && Estrutura::garantir($banco)) {
            $gravou = $banco->executar($sql, $valores);
        }
        if ($gravou === false) {
            error_log('[fx notificacoes] não gravou: ' . $banco->erro());
        }
        return $gravou !== false;
    }

    /**
     * A página do painel: aba naoLidas ou todas; assunto filtra (Tipos::ASSUNTOS); antes = o menor
     * id já mostrado, para a próxima página.
     *
     * @return list<array<string, mixed>>|false
     */
    public static function listar(Conexao $banco, int $empresa, int $usuario, string $aba, string $assunto = '', int $antes = 0): array|false
    {
        $onde = array('usuario = ?', 'empresa = ?');
        $valores = array((string) $usuario, (string) $empresa);
        if ($aba === 'naoLidas') {
            $onde[] = 'lida_em IS NULL';
        }
        $tipos = $assunto === '' ? array() : Tipos::doAssunto($assunto);
        if ($assunto !== '' && $tipos === array()) {
            return array();
        }
        if ($tipos !== array()) {
            $onde[] = 'tipo IN (' . implode(', ', array_fill(0, count($tipos), '?')) . ')';
            array_push($valores, ...$tipos);
        }
        if ($antes > 0) {
            $onde[] = 'id < ?';
            $valores[] = (string) $antes;
        }
        $linhas = Estrutura::consultar(
            $banco,
            'SELECT id, tipo, titulo, detalhe, documento, numero, acoes, criada_em, lida_em FROM fx_notificacao'
                . ' WHERE ' . implode(' AND ', $onde) . ' ORDER BY id DESC LIMIT ' . self::POR_PAGINA,
            $valores,
        );
        return $linhas === false ? false : array_map(self::item(...), $linhas);
    }

    /**
     * As que chegaram depois de $desde (o maior id que o navegador já viu), ainda não lidas: o aviso
     * na tela e a notificação do Windows.
     *
     * @return list<array<string, mixed>>|false
     */
    public static function novas(Conexao $banco, int $empresa, int $usuario, int $desde): array|false
    {
        $linhas = Estrutura::consultar(
            $banco,
            'SELECT id, tipo, titulo, detalhe, documento, numero, acoes, criada_em, lida_em FROM fx_notificacao'
                . ' WHERE usuario = ? AND empresa = ? AND id > ? AND lida_em IS NULL ORDER BY id DESC LIMIT ' . self::NOVAS,
            array((string) $usuario, (string) $empresa, (string) $desde),
        );
        return $linhas === false ? false : array_map(self::item(...), $linhas);
    }

    /** @return array{naoLidas: int, ultima: int}|false */
    public static function resumo(Conexao $banco, int $empresa, int $usuario): array|false
    {
        $linhas = Estrutura::consultar(
            $banco,
            'SELECT SUM(lida_em IS NULL) AS nao_lidas, MAX(id) AS ultima FROM fx_notificacao WHERE usuario = ? AND empresa = ?',
            array((string) $usuario, (string) $empresa),
        );
        if ($linhas === false) {
            return false;
        }
        return array('naoLidas' => (int) ($linhas[0]['nao_lidas'] ?? 0), 'ultima' => (int) ($linhas[0]['ultima'] ?? 0));
    }

    /** @param list<int> $ids */
    public static function marcarLidas(Conexao $banco, int $empresa, int $usuario, array $ids): bool
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if ($ids === array()) {
            return true;
        }
        return $banco->executar(
            'UPDATE fx_notificacao SET lida_em = NOW() WHERE usuario = ? AND empresa = ? AND lida_em IS NULL AND id IN ('
                . implode(', ', array_fill(0, count($ids), '?')) . ')',
            array_merge(array((string) $usuario, (string) $empresa), array_map('strval', $ids)),
        ) !== false;
    }

    public static function marcarTodas(Conexao $banco, int $empresa, int $usuario): bool
    {
        return $banco->executar(
            'UPDATE fx_notificacao SET lida_em = NOW() WHERE usuario = ? AND empresa = ? AND lida_em IS NULL',
            array((string) $usuario, (string) $empresa),
        ) !== false;
    }

    /** @param array<string, mixed> $linha */
    public static function item(array $linha): array
    {
        $tipo = (string) ($linha['tipo'] ?? '');
        $acoes = json_decode((string) ($linha['acoes'] ?? '[]'), true);
        return array(
            'id' => (int) ($linha['id'] ?? 0),
            'tipo' => $tipo,
            'assunto' => Tipos::assunto($tipo),
            'tom' => Tipos::LISTA[$tipo]['tom'] ?? 'mu',
            'titulo' => (string) ($linha['titulo'] ?? ''),
            'detalhe' => (string) ($linha['detalhe'] ?? ''),
            'documento' => (string) ($linha['documento'] ?? ''),
            'numero' => (string) ($linha['numero'] ?? ''),
            'acoes' => is_array($acoes) ? array_values($acoes) : array(),
            'criada' => str_replace(' ', 'T', (string) ($linha['criada_em'] ?? '')),
            'lida' => ($linha['lida_em'] ?? null) !== null,
        );
    }

    private static function cabido(string $texto, int $maximo): string
    {
        $texto = trim(preg_replace('/\s+/u', ' ', $texto) ?? $texto);
        return mb_strlen($texto) > $maximo ? rtrim(mb_substr($texto, 0, $maximo - 3)) . '...' : $texto;
    }
}
