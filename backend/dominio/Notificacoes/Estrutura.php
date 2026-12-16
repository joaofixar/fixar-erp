<?php

namespace Fx\Dominio\Notificacoes;

use Fx\Framework\Banco\Conexao;

/**
 * As tabelas das notificações (docs/adr/0060). O banco as cria na subida (infra/banco/notificacoes.sql,
 * o mesmo texto); aqui ficam para o caso de o deploy trocar só o web: a primeira leitura que falha
 * cria o que falta e tenta de novo. O teste notificacoes-estrutura confere que os dois textos batem.
 */
final class Estrutura
{
    /** @var list<string> */
    public const TABELAS = array(
        'CREATE TABLE IF NOT EXISTS fx_notificacao (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  empresa int unsigned NOT NULL,
  usuario int unsigned NOT NULL,
  tipo varchar(40) NOT NULL,
  titulo varchar(200) NOT NULL DEFAULT \'\',
  detalhe varchar(500) NOT NULL DEFAULT \'\',
  documento varchar(20) NOT NULL DEFAULT \'\',
  numero varchar(20) NOT NULL DEFAULT \'\',
  acoes varchar(1000) NOT NULL DEFAULT \'[]\',
  criada_em datetime NOT NULL DEFAULT current_timestamp(),
  lida_em datetime DEFAULT NULL,
  PRIMARY KEY (id),
  KEY caixa (usuario, empresa, id),
  KEY nao_lidas (usuario, empresa, lida_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS fx_notificacao_preferencia (
  usuario int unsigned NOT NULL,
  tipo varchar(40) NOT NULL,
  tela tinyint(1) NOT NULL DEFAULT 1,
  windows tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (usuario, tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS fx_notificacao_vigia (
  nome varchar(40) NOT NULL,
  rodou_em datetime NOT NULL,
  PRIMARY KEY (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
    );

    private static bool $garantida = false;

    /** Cria o que falta. Uma vez por requisição; false se o banco recusou. */
    public static function garantir(Conexao $banco): bool
    {
        if (self::$garantida) {
            return true;
        }
        foreach (self::TABELAS as $sql) {
            if ($banco->executar($sql) === false) {
                error_log('[fx notificacoes] não criou a tabela: ' . $banco->erro());
                return false;
            }
        }
        self::$garantida = true;
        return true;
    }

    /**
     * A consulta; se falhar, cria as tabelas e tenta mais uma vez.
     *
     * @param list<mixed> $valores
     * @return list<array<string, mixed>>|false
     */
    public static function consultar(Conexao $banco, string $sql, array $valores = array()): array|false
    {
        $linhas = $banco->consultar($sql, $valores);
        if ($linhas === false && !self::$garantida && self::garantir($banco)) {
            $linhas = $banco->consultar($sql, $valores);
        }
        return $linhas === false ? false : array_values($linhas);
    }

    /** Para os testes: a próxima falha volta a tentar criar. */
    public static function esquecer(): void
    {
        self::$garantida = false;
    }
}
