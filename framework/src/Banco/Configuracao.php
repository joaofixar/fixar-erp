<?php

namespace Fx\Framework\Banco;

/**
 * A conexão da base pelas variáveis FX_DB_* do serviço web, no lugar do confUsuario.php do Hardness
 * (ADR 0023). O nome da base também nomeia a pasta de dados dela (dados_usuarios/{base}).
 */
final readonly class Configuracao
{
    private function __construct(
        public string $host,
        public string $nome,
        public string $usuario,
        public string $senha,
    ) {
    }

    /**
     * Faltando uma variável, ou com o nome fora do padrão, não há conexão.
     *
     * @param array<string, string> $ambiente o getenv()
     */
    public static function doAmbiente(array $ambiente): ?self
    {
        $host = (string) ($ambiente['FX_DB_HOST'] ?? '');
        $nome = (string) ($ambiente['FX_DB_NOME'] ?? '');
        $usuario = (string) ($ambiente['FX_DB_USUARIO'] ?? '');
        if ($host === '' || $usuario === '' || !isset($ambiente['FX_DB_SENHA'])
            || preg_match('/^[A-Za-z0-9_]+$/', $nome) !== 1) {
            return null;
        }
        return new self($host, $nome, $usuario, (string) $ambiente['FX_DB_SENHA']);
    }

    /** Null quando a base não responde: a tela trata como sem banco. */
    public function conectar(): ?Mysqli
    {
        if (!class_exists('mysqli')) {
            return null;
        }
        \mysqli_report(MYSQLI_REPORT_OFF);
        $conexao = @new \mysqli($this->host, $this->usuario, $this->senha, $this->nome);
        if ($conexao->connect_errno !== 0) {
            return null;
        }
        $conexao->set_charset('utf8mb4');
        return new Mysqli($conexao);
    }
}
