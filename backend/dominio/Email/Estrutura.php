<?php

declare(strict_types=1);

namespace Fx\Dominio\Email;

use Fx\Framework\Banco\Conexao;

/**
 * A tabela do histórico de envios (docs/adr/0062). O banco a cria na subida (infra/banco/email.sql,
 * o mesmo texto); aqui fica para o deploy que troca só o web: a primeira leitura ou gravação que
 * falha cria o que falta e tenta de novo. O teste email confere que os dois textos batem.
 */
final class Estrutura
{
    /** @var list<string> */
    public const TABELAS = array(
        'CREATE TABLE IF NOT EXISTS fx_email_envio (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  empresa int unsigned NOT NULL,
  usuario int unsigned NOT NULL,
  modelo varchar(20) NOT NULL,
  documento_id int unsigned NOT NULL,
  documento varchar(20) NOT NULL DEFAULT \'\',
  remetente varchar(120) NOT NULL DEFAULT \'\',
  para varchar(1000) NOT NULL DEFAULT \'\',
  cc varchar(1000) NOT NULL DEFAULT \'\',
  cco varchar(1000) NOT NULL DEFAULT \'\',
  assunto varchar(255) NOT NULL DEFAULT \'\',
  texto text NOT NULL,
  anexos varchar(1000) NOT NULL DEFAULT \'\',
  enviado tinyint(1) NOT NULL DEFAULT 0,
  erro varchar(500) NOT NULL DEFAULT \'\',
  criado_em datetime NOT NULL DEFAULT current_timestamp(),
  lido tinyint(1) NOT NULL DEFAULT 1,
  lixeira tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY documento (modelo, documento_id, id),
  KEY empresa (empresa, criado_em),
  KEY usuario (usuario, lixeira)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        // A tabela que nasceu antes da caixa de e-mails (est/emails).
        'ALTER TABLE fx_email_envio
  ADD COLUMN IF NOT EXISTS lido tinyint(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS lixeira tinyint(1) NOT NULL DEFAULT 0,
  ADD KEY IF NOT EXISTS usuario (usuario, lixeira)',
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
                error_log('[fx email] não criou nem completou a tabela: ' . $banco->erro());
                return false;
            }
        }
        self::$garantida = true;
        return true;
    }

    /**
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

    /** @param list<mixed> $valores */
    public static function executar(Conexao $banco, string $sql, array $valores = array()): string|false
    {
        $feito = $banco->executar($sql, $valores);
        if ($feito === false && !self::$garantida && self::garantir($banco)) {
            $feito = $banco->executar($sql, $valores);
        }
        return $feito;
    }

    /** Para os testes: a próxima falha volta a tentar criar. */
    public static function esquecer(): void
    {
        self::$garantida = false;
    }
}
