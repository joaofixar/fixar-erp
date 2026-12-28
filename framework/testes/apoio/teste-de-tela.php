<?php

// Apoio dos testes de tela: as asserções, uma conexão de mentira que responde por trecho de SQL
// e o pedido em JSON pela rota da tela. Quem usa já carregou o autoload do backend.

use Fx\Framework\Arquivo\Armazenador;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Rota\Tela as Rota;

function falhar($mensagem)
{
    fwrite(STDERR, "FALHOU: {$mensagem}\n");
    exit(1);
}

function exigir($ok, $mensagem)
{
    if (!$ok) {
        falhar($mensagem);
    }
}

/**
 * Guarda tudo o que recebe e responde a consulta pela primeira regra que casa, na ordem em que
 * foram dadas; nenhuma casando, devolve o padrão. executar devolve $id como chave gerada.
 */
final class BancoFalso implements Conexao
{
    /** @var list<string> */
    public array $consultas = array();
    /** @var list<string> executar, COMMIT e ROLLBACK, na ordem */
    public array $passos = array();
    /** @var list<string> executar falha (devolve false) no SQL que contém um destes trechos */
    public array $recusar = array();
    /** @var list<array{0: string|Closure, 1: array|Closure}> */
    private array $regras = array();

    public function __construct(private array $padrao = array(), public string $id = '1')
    {
    }

    /**
     * $padrao: trecho que o SQL contém, ou função que recebe o SQL e diz se casa.
     * $resposta: as linhas, ou função que recebe o SQL e devolve as linhas.
     */
    public function quando(string|Closure $padrao, array|Closure $resposta): self
    {
        $this->regras[] = array($padrao, $resposta);
        return $this;
    }

    /** A última consulta que contém o trecho, ou ''. */
    public function ultima(string $trecho): string
    {
        foreach (array_reverse($this->consultas) as $sql) {
            if (str_contains($sql, $trecho)) {
                return $sql;
            }
        }
        return '';
    }

    public function consultar(string $sql, array $valores = array()): array|false
    {
        $sql = self::comValores($sql, $valores);
        self::capturar($sql);
        $this->consultas[] = $sql;
        foreach ($this->regras as [$padrao, $resposta]) {
            if (is_string($padrao) ? str_contains($sql, $padrao) : $padrao($sql)) {
                return is_array($resposta) ? $resposta : $resposta($sql);
            }
        }
        return $this->padrao;
    }

    public function executar(string $sql, array $valores = array()): string|false
    {
        $sql = self::comValores($sql, $valores);
        self::capturar($sql);
        foreach ($this->recusar as $trecho) {
            if (str_contains($sql, $trecho)) {
                return false;
            }
        }
        $this->passos[] = $sql;
        return $this->id;
    }

    /** Com FX_SQL_CAPTURA, guarda o SQL dos testes para ferramentas/testes/sql-no-banco.php conferir no MariaDB. */
    private static function capturar(string $sql): void
    {
        $arquivo = (string) getenv('FX_SQL_CAPTURA');
        if ($arquivo !== '') {
            file_put_contents($arquivo, json_encode(array(basename((string) ($_SERVER['argv'][0] ?? '')), $sql), JSON_INVALID_UTF8_SUBSTITUTE) . "\n", FILE_APPEND | LOCK_EX);
        }
    }

    /**
     * O SQL com cada ? trocado pelo valor como literal: as regras e os exigir leem o comando final.
     * shortcut: troca todo ?, também um dentro de aspas no SQL; o SQL com valores não deve ter ? literal.
     */
    public static function comValores(string $sql, array $valores): string
    {
        if ($valores === array()) {
            return $sql;
        }
        $valores = array_values($valores);
        $partes = explode('?', $sql);
        if (count($partes) - 1 !== count($valores)) {
            throw new \LogicException('SQL com ' . (count($partes) - 1) . ' ? e ' . count($valores) . ' valor(es): ' . $sql);
        }
        $montado = array_shift($partes);
        foreach ($partes as $i => $resto) {
            $montado .= ($valores[$i] === null ? 'NULL' : \Fx\Framework\Literal::texto((string) $valores[$i])) . $resto;
        }
        return $montado;
    }

    public function erro(): string
    {
        return 'recusado';
    }

    public function iniciar(): bool
    {
        return true;
    }

    public function confirmar(): bool
    {
        $this->passos[] = 'COMMIT';
        return true;
    }

    public function desfazer(): bool
    {
        $this->passos[] = 'ROLLBACK';
        return true;
    }
}

/**
 * O bucket do ERP na memória, como o R2 responde: guardar substitui, apagar o que não existe é
 * true, e o endereço muda com a validade. Com $falhar, guardar e apagar recusam sem mexer em nada.
 */
final class ArmazenadorFalso implements Armazenador
{
    /** @var array<string, array{conteudo: string, tipo: string}> */
    public array $objetos = array();
    /** @var list<string> as chaves que apagar recebeu, na ordem */
    public array $removidos = array();
    public bool $falhar = false;

    public function guardar(string $chave, string $conteudo, string $tipo): bool
    {
        if ($this->falhar) {
            return false;
        }
        $this->objetos[$chave] = array('conteudo' => $conteudo, 'tipo' => $tipo);
        return true;
    }

    public function apagar(string $chave): bool
    {
        if ($this->falhar) {
            return false;
        }
        $this->removidos[] = $chave;
        unset($this->objetos[$chave]);
        return true;
    }

    public function existe(string $chave): bool
    {
        return isset($this->objetos[$chave]);
    }

    public function endereco(string $chave, int $segundos): string
    {
        return 'https://armazem.falso/' . $chave . '?validade=' . $segundos;
    }
}

/**
 * Pede à tela em JSON, com sessão, e devolve [status, dados, banco]. O caminho diz o quê:
 * '' a lista, 'form' o formulário (com $envio, grava), 'form/opcoes', 'consulta/{nome}' e
 * 'comando/{nome}' (com $envio). $hardness completa a sessão (C031, empresaAtual...).
 *
 * @return array{0: int, 1: mixed, 2: Conexao}
 */
function pedirJson(
    string $modulo,
    string $tela,
    string $caminho = '',
    string $query = '',
    array $post = array(),
    bool $envio = false,
    array $permissoes = array(),
    ?Conexao $banco = null,
    array $hardness = array(),
    int $usuario = 7,
    array $arquivos = array(),
    string $entregas = '',
    string $dados = '',
    ?Armazenador $armazenador = null,
): array {
    $banco ??= new BancoFalso();
    $resposta = Rota::atender(
        true,
        $banco,
        $caminho,
        $query,
        $post,
        permissoes: $permissoes,
        modulo: $modulo,
        tela: $tela,
        usuario: $usuario,
        hardness: $hardness + array('empresaAtual' => 3, 'ip' => '10.0.0.1'),
        formato: 'json',
        envio: $envio,
        arquivos: $arquivos,
        diretorioEntregas: $entregas,
        diretorioDados: $dados,
        armazenador: $armazenador,
    );
    exigir(($resposta['tipo'] ?? '') === Rota::TIPO_JSON, 'a resposta se diz json');
    return array($resposta['status'], json_decode($resposta['corpo'], true), $banco);
}
