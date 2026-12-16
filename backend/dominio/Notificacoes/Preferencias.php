<?php

namespace Fx\Dominio\Notificacoes;

use Fx\Framework\Banco\Conexao;

/**
 * O que cada pessoa quer além do sino (fx_notificacao_preferencia): o aviso na tela e a
 * notificação do Windows, por tipo. O sino recebe sempre; o que não foi gravado vale o de fábrica
 * (Tipos::LISTA).
 */
final class Preferencias
{
    /** @return array<string, array{tela: bool, windows: bool}>|false */
    public static function ler(Conexao $banco, int $usuario): array|false
    {
        $linhas = Estrutura::consultar($banco, 'SELECT tipo, tela, windows FROM fx_notificacao_preferencia WHERE usuario = ?', array((string) $usuario));
        if ($linhas === false) {
            return false;
        }
        $gravadas = array();
        foreach ($linhas as $linha) {
            $gravadas[(string) $linha['tipo']] = $linha;
        }
        $lidas = array();
        foreach (Tipos::LISTA as $tipo => $fabrica) {
            $linha = $gravadas[$tipo] ?? null;
            $lidas[$tipo] = array(
                'tela' => $linha === null ? $fabrica['tela'] : (int) $linha['tela'] === 1,
                'windows' => $linha === null ? $fabrica['windows'] : (int) $linha['windows'] === 1,
            );
        }
        return $lidas;
    }

    /** @param array<string, mixed> $escolhas tipo => {tela: '1'|'0', windows: '1'|'0'}; o tipo que não vier fica como está */
    public static function gravar(Conexao $banco, int $usuario, array $escolhas): bool
    {
        if (!Estrutura::garantir($banco)) {
            return false;
        }
        $banco->iniciar();
        foreach ($escolhas as $tipo => $escolha) {
            if (!is_string($tipo) || !Tipos::existe($tipo) || !is_array($escolha)) {
                continue;
            }
            $tela = ($escolha['tela'] ?? '0') === '1' ? '1' : '0';
            $windows = ($escolha['windows'] ?? '0') === '1' ? '1' : '0';
            $gravou = $banco->executar(
                'INSERT INTO fx_notificacao_preferencia (usuario, tipo, tela, windows) VALUES (?, ?, ?, ?)'
                    . ' ON DUPLICATE KEY UPDATE tela = VALUES(tela), windows = VALUES(windows)',
                array((string) $usuario, $tipo, $tela, $windows),
            );
            if ($gravou === false) {
                error_log('[fx notificacoes] não gravou a preferência: ' . $banco->erro());
                $banco->desfazer();
                return false;
            }
        }
        $banco->confirmar();
        return true;
    }
}
