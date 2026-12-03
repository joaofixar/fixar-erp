<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Regra\Certificado as Regra;
use Fx\Framework\Rota\Certificado;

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

final class BancoRoteiro implements Conexao
{
    public array $consultas = array();
    public array $sqls = array();
    public bool $iniciou = false;
    public bool $confirmou = false;
    public bool $desfez = false;

    public function consultar(string $sql): array|false
    {
        $this->consultas[] = $sql;
        if (str_contains($sql, 'COUNT(*)')) {
            return array(array('n' => 0));
        }
        return array();
    }

    public function executar(string $sql): string|false
    {
        $this->sqls[] = $sql;
        return '42';
    }

    public function erro(): string
    {
        return '';
    }

    public function iniciar(): bool
    {
        $this->iniciou = true;
        return true;
    }

    public function confirmar(): bool
    {
        $this->confirmou = true;
        return true;
    }

    public function desfazer(): bool
    {
        $this->desfez = true;
        return true;
    }
}

$banco = new BancoRoteiro();
Certificado::atender(true, null, $banco, '', 'T140_Certificadora=ACME');
$filtrou = false;
foreach ($banco->consultas as $sql) {
    if (str_contains($sql, 'T140_Certificadora LIKE ')) {
        $filtrou = true;
    }
}
exigir($filtrou, 'filtrar por certificadora entra no where');

$campos = array(
    'T140_Tipo_Certificado' => 'ISO',
    'T140_Data_Emissao' => '01/02/2024',
);
$soLink = new BancoRoteiro();
$link = Certificado::atender(
    true,
    null,
    $soLink,
    'form',
    '',
    $campos + array('T140_Link' => 'https://exemplo'),
    true,
    null,
    '',
    array(186),
);
exigir($soLink->confirmou, 'so o link confirma');
exigir(isset($soLink->sqls[0]) && str_contains($soLink->sqls[0], 'T140_Link'), 'so o link grava a coluna');
exigir(strpos($soLink->sqls[0], 'T140_Nome_Arquivo') === false, 'so o link nao grava o nome do arquivo');
exigir(strpos($link['corpo'], "dialog('close')") !== false, 'so o link fecha a janela');

$origem = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-roteiro-' . getmypid() . '.pdf';
$destino = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-roteiro-destino-' . getmypid();
file_put_contents($origem, 'pdf');
if (!is_dir($destino)) {
    mkdir($destino);
}
$soArquivo = new BancoRoteiro();
$arquivo = Certificado::atender(
    true,
    null,
    $soArquivo,
    'form',
    '',
    $campos,
    true,
    array('nome' => 'cert.pdf', 'origem' => $origem),
    $destino,
    array(186),
);
exigir(isset($soArquivo->sqls[0]) && str_contains($soArquivo->sqls[0], 'T140_Nome_Arquivo'), 'so o arquivo grava o nome');
exigir(is_file($destino . DIRECTORY_SEPARATOR . '42.pdf'), 'so o arquivo copia para o diretorio do certificado');
exigir($soArquivo->confirmou, 'so o arquivo confirma');
exigir(strpos($arquivo['corpo'], "dialog('close')") !== false, 'so o arquivo fecha a janela');

$juntos = new BancoRoteiro();
$recusa = Certificado::atender(
    true,
    null,
    $juntos,
    'form',
    '',
    $campos + array('T140_Link' => 'https://exemplo'),
    true,
    array('nome' => 'cert.pdf', 'origem' => $origem),
    $destino,
);
exigir(!$juntos->iniciou, 'arquivo e link juntos nao gravam');
exigir(strpos($recusa['corpo'], Regra::CONFLITO_ARQUIVO) !== false, 'arquivo e link juntos recusam');

@unlink($origem);
@unlink($destino . DIRECTORY_SEPARATOR . '42.pdf');
@rmdir($destino);
