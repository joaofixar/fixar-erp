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

final class BancoMemoria implements Conexao
{
    public array $sqls = array();
    public bool $iniciou = false;
    public bool $confirmou = false;
    public bool $desfez = false;

    public function consultar(string $sql): array|false
    {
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

$campos = array(
    'T140_Tipo_Certificado' => 'ISO',
    'T140_Data_Emissao' => '01/02/2024',
);

$conflito = new BancoMemoria();
$recusa = Certificado::atender(
    true,
    null,
    $conflito,
    'form',
    '',
    $campos + array('T140_Link' => 'https://exemplo'),
    true,
    array('nome' => 'cert.pdf', 'origem' => ''),
    sys_get_temp_dir(),
    array(186),
);
exigir(strpos($recusa['corpo'], Regra::CONFLITO_ARQUIVO) !== false, 'arquivo e link juntos recusam');
exigir($conflito->iniciou === false, 'o conflito nao abre transacao');
exigir($conflito->sqls === array(), 'o conflito nao grava');

foreach (array('shell.php', 'shell.PHTML', 'cert.pdf.php', 'semextensao', '.htaccess') as $perigoso) {
    $script = new BancoMemoria();
    $barrado = Certificado::atender(
        true,
        null,
        $script,
        'form',
        '',
        $campos,
        true,
        array('nome' => $perigoso, 'origem' => __FILE__),
        sys_get_temp_dir(),
        array(186),
    );
    exigir(strpos($barrado['corpo'], Regra::EXTENSAO_RECUSADA) !== false, "extensao recusada: {$perigoso}");
    exigir($script->sqls === array(), "extensao recusada nao grava: {$perigoso}");
}
exigir(Regra::extensaoRecusada('Laudo.PDF') === null, 'pdf em maiusculas passa');
exigir(Regra::extensaoRecusada('foto.jpeg') === null, 'jpeg passa');

$origem = tempnam(sys_get_temp_dir(), 'fxc');
$diretorio = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-cert-' . uniqid();
file_put_contents($origem, 'pdf');
$grava = new BancoMemoria();
$ok = Certificado::atender(
    true,
    null,
    $grava,
    'form',
    '',
    $campos,
    true,
    array('nome' => 'cert.pdf', 'origem' => $origem),
    $diretorio,
    array(186),
    null,
    '',
    'div-pai',
);
$destino = $diretorio . DIRECTORY_SEPARATOR . '42.pdf';
exigir(isset($grava->sqls[0]) && strpos($grava->sqls[0], 'cert.pdf') !== false, 'o insert leva o nome do arquivo');
exigir(isset($grava->sqls[0]) && strpos($grava->sqls[0], 'T140_Nome_Arquivo') !== false, 'o nome vai na coluna do arquivo');
exigir(isset($grava->sqls[0]) && strpos($grava->sqls[0], 'uploadArquivo') === false, 'o campo do upload nao vira coluna');
exigir(is_file($destino) && file_get_contents($destino) === 'pdf', 'a copia vai para o diretorio temporario');
exigir($grava->confirmou === true && $grava->desfez === false, 'a copia confirmada nao desfaz');
exigir(strpos($ok['corpo'], "dialog('close')") !== false, 'gravar fecha a janela');
exigir(strpos($ok['corpo'], "divRefresh('div-pai', true)") !== false, 'gravar atualiza o pai');
unlink($destino);
unlink($origem);
rmdir($diretorio);

$soLink = new BancoMemoria();
$link = Certificado::atender(
    true,
    null,
    $soLink,
    'form',
    '',
    $campos + array('T140_Link' => 'https://exemplo'),
    true,
    null,
    sys_get_temp_dir(),
    array(186),
);
exigir(isset($soLink->sqls[0]) && strpos($soLink->sqls[0], 'T140_Link') !== false, 'so o link grava a coluna');
exigir(strpos($soLink->sqls[0], 'T140_Nome_Arquivo') === false, 'so o link nao grava o nome do arquivo');
exigir($soLink->confirmou === true && $soLink->desfez === false, 'o link confirma a gravacao');

$falha = new BancoMemoria();
$quebrado = Certificado::atender(
    true,
    null,
    $falha,
    'form',
    '',
    $campos,
    true,
    array('nome' => 'cert.pdf', 'origem' => sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'nao-existe-fx.pdf'),
    sys_get_temp_dir(),
    array(186),
);
exigir(strpos($quebrado['corpo'], Regra::FALHA_ARQUIVO) !== false, 'a copia que falha avisa');
exigir($falha->desfez === true && $falha->confirmou === false, 'a copia que falha desfaz a transacao');
