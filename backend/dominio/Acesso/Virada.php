<?php

namespace Fx\Dominio\Acesso;

use Fx\Framework\Banco\Conexao;

/**
 * A troca de quem manda no acesso (docs/adr/0061). virar importa do legado, confere e só passa a
 * fonte para as tabelas próprias se não houver diferença nenhuma. voltar devolve ao legado: o
 * espelho manteve C007, C019, C021 e C030 em dia, então o legado segue com o acesso de agora.
 */
final class Virada
{
    public const JA_VIROU = 'O acesso já é do sistema novo.';
    public const ANTES_DA_VIRADA = 'O acesso ainda é do legado: rode "virar" primeiro.';
    public const SEM_USUARIO = 'Usuário não encontrado: ';

    /**
     * @return true|list<string>|string true se virou; a lista de diferenças que impediu; ou o erro
     */
    public static function virar(Conexao $banco): bool|array|string
    {
        if (!Estrutura::garantir($banco)) {
            return 'Não foi possível criar as tabelas do acesso: ' . $banco->erro();
        }
        if (Importacao::fonte($banco) === Importacao::FONTE_FX) {
            return self::JA_VIROU;
        }
        $importado = Importacao::rodar($banco);
        if (is_string($importado)) {
            return $importado;
        }
        $diferencas = Conferencia::rodar($banco);
        if (!is_array($diferencas) || $diferencas !== array()) {
            return $diferencas;
        }
        return self::fonte($banco, Importacao::FONTE_FX) ? true : 'Não foi possível gravar a virada: ' . $banco->erro();
    }

    public static function voltar(Conexao $banco): bool
    {
        return self::fonte($banco, Importacao::FONTE_LEGADO);
    }

    /** Liga ou desliga a chave de administrador de um usuário, pelo login. Só depois da virada. */
    public static function administrador(Conexao $banco, string $login, bool $ligado): true|string
    {
        if (Importacao::fonte($banco) !== Importacao::FONTE_FX) {
            return self::ANTES_DA_VIRADA;
        }
        $linhas = $banco->consultar('SELECT id FROM fx_usuario WHERE login = ?', array($login));
        if (!is_array($linhas) || !isset($linhas[0])) {
            return self::SEM_USUARIO . $login;
        }
        $ok = $banco->executar('UPDATE fx_usuario SET administrador = ? WHERE id = ?', array($ligado ? 1 : 0, (int) $linhas[0]['id']));
        return $ok === false ? 'Não foi possível gravar: ' . $banco->erro() : true;
    }

    private static function fonte(Conexao $banco, string $fonte): bool
    {
        return $banco->executar(
            "INSERT INTO fx_acesso_estado (chave, valor) VALUES ('fonte', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)",
            array($fonte)
        ) !== false;
    }
}
