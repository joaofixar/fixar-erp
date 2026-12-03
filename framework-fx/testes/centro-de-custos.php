<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Banco\Conexao;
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

final class BancoCentro implements Conexao
{
    public array $consultas = array();
    public array $sqls = array();

    public function consultar(string $sql): array|false
    {
        $this->consultas[] = $sql;
        if (str_contains($sql, 'COUNT(*)')) {
            return array(array('n' => 25));
        }
        if (str_contains($sql, 'FROM D073 WHERE D073_Id')) {
            return array(array('D073_Nome' => 'Obra', 'D073_Flag_Ativo' => 'S'));
        }
        return array(array('D073_Id' => '9', 'D073_Nome' => 'Obra'));
    }

    public function executar(string $sql): string|false
    {
        $this->sqls[] = $sql;
        return '9';
    }

    public function erro(): string
    {
        return '';
    }

    public function iniciar(): bool
    {
        return true;
    }

    public function confirmar(): bool
    {
        return true;
    }

    public function desfazer(): bool
    {
        return true;
    }
}

$ausente = Certificado::atender(true, modulo: 'cad', tela: 'cad999');
exigir($ausente['status'] === 404, 'tela fora do registro responde 404');

$banco = new BancoCentro();
$grade = Certificado::atender(true, null, $banco, '', 'D073_Nome=Alpha', modulo: 'cad', tela: 'cad015');
exigir($grade['status'] === 200, 'centro de custos responde 200');
exigir(strpos($grade['corpo'], 'Centro custos') !== false, 'a grade mostra o nome');
exigir(strpos($grade['corpo'], '/fx/cad/cad015/form/') !== false, 'incluir abre o formulario novo');
exigir(strpos($grade['corpo'], '[500,320]') !== false, 'incluir abre em 500 por 320');
exigir(strpos($grade['corpo'], 'id="D073_Id-9"') !== false, 'a linha usa a chave da tela');
exigir(strpos($grade['corpo'], '>Próxima<') !== false, 'a primeira pagina oferece a proxima');
exigir(strpos($grade['corpo'], '>Anterior<') === false, 'a primeira pagina nao oferece a anterior');
exigir($banco->consultas !== array(), 'a grade consulta a base');
foreach ($banco->consultas as $sql) {
    if (!str_contains($sql, 'D073_Nome LIKE')) {
        continue;
    }
    exigir(substr_count($sql, 'WHERE') === 1, 'o filtro nao abre um segundo where: ' . $sql);
    exigir(str_contains($sql, "D073_Flag_Ativo = 'S'"), 'o ativo fixo permanece: ' . $sql);
    exigir(str_contains($sql, 'AND'), 'o filtro entra com and: ' . $sql);
}

$pagina = Certificado::atender(true, null, $banco, '', 'pagina=2', modulo: 'cad', tela: 'cad015');
exigir(strpos($pagina['corpo'], '>Anterior<') !== false, 'a segunda pagina oferece a anterior');

$form = Certificado::atender(true, caminho: 'form', modulo: 'cad', tela: 'cad015');
exigir(strpos($form['corpo'], '<select') !== false, 'ativo vira select');
exigir(strpos($form['corpo'], 'value="S"') !== false, 'sim vale S');
exigir(strpos($form['corpo'], 'value="N"') !== false, 'nao vale N');
exigir(strpos($form['corpo'], '/fx/cad/cad015/form/') !== false, 'o formulario posta na rota da tela');
exigir(strpos($form['corpo'], "dialog('close')") === false, 'abrir o formulario nao fecha a janela');

$grava = new BancoCentro();
$gravado = Certificado::atender(
    true,
    null,
    $grava,
    'form',
    '',
    array('D073_Nome' => 'Obra', 'D073_Flag_Ativo' => 'S'),
    true,
    permissoes: array(9),
    modulo: 'cad',
    tela: 'cad015',
);
exigir(isset($grava->sqls[0]) && str_contains($grava->sqls[0], "INSERT INTO D073"), 'sem gatilho o insert segue: ' . ($grava->sqls[0] ?? ''));
exigir(str_contains($grava->sqls[0], "'S'"), 'o select grava S');
exigir(strpos($gravado['corpo'], "dialog('close')") !== false, 'gravar fecha a janela');

$semPermissao = new BancoCentro();
$barrado = Certificado::atender(
    true,
    null,
    $semPermissao,
    'form',
    '',
    array('D073_Nome' => 'Obra', 'D073_Flag_Ativo' => 'S'),
    true,
    permissoes: array(186, 187),
    modulo: 'cad',
    tela: 'cad015',
);
exigir($semPermissao->sqls === array(), 'sem a permissao 9 nao grava');
exigir(strpos($barrado['corpo'], Certificado::SEM_PERMISSAO) !== false, 'sem a permissao 9 avisa');

$diretorio = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-centro-' . getmypid();
$arquivo = $diretorio . DIRECTORY_SEPARATOR . 'cad-cad015.json';
if (!is_dir($diretorio)) {
    mkdir($diretorio);
}
file_put_contents($arquivo, 'a:1:{s:9:"D073_Nome";s:5:"Velho";}');
$serial = Certificado::atender(true, modulo: 'cad', tela: 'cad015', arquivoFiltro: $arquivo);
exigir(strpos($serial['corpo'], 'value="Velho"') === false, 'arquivo serializado do hardness nao e lido');

Certificado::atender(true, null, null, '', 'D073_Nome=Alpha', modulo: 'cad', tela: 'cad015', arquivoFiltro: $arquivo);
$texto = file_get_contents($arquivo);
exigir(is_string($texto) && str_starts_with(ltrim($texto), '{'), 'filtrar grava json');
$lembrado = Certificado::atender(true, modulo: 'cad', tela: 'cad015', arquivoFiltro: $arquivo);
exigir(strpos($lembrado['corpo'], 'value="Alpha"') !== false, 'sem query a grade reabre o ultimo filtro');
$antes = file_get_contents($arquivo);
Certificado::atender(true, null, null, '', 'pagina=2', modulo: 'cad', tela: 'cad015', arquivoFiltro: $arquivo);
exigir(file_get_contents($arquivo) === $antes, 'paginar nao regrava o filtro');
Certificado::atender(true, null, null, '', 'limpar=1', modulo: 'cad', tela: 'cad015', arquivoFiltro: $arquivo);
exigir(!is_file($arquivo), 'limpar apaga o json');

$pilha = $diretorio . DIRECTORY_SEPARATOR . 'pilha';
if (!is_dir($pilha)) {
    mkdir($pilha);
}
if (!is_dir($pilha . DIRECTORY_SEPARATOR . 'usuario')) {
    mkdir($pilha . DIRECTORY_SEPARATOR . 'usuario');
}
$camadaUsuario = $pilha . DIRECTORY_SEPARATOR . 'usuario' . DIRECTORY_SEPARATOR . '5.php';
file_put_contents($camadaUsuario, "<?php\nreturn array('ocultar' => array('D073_Id'));\n");
$outro = Certificado::atender(true, modulo: 'cad', tela: 'cad015', diretorioPilha: $pilha, usuario: 6);
exigir(strpos($outro['corpo'], '>Id<') !== false, 'a camada de um usuario nao vale para outro');
$oculto = Certificado::atender(true, modulo: 'cad', tela: 'cad015', diretorioPilha: $pilha, usuario: 5);
exigir(strpos($oculto['corpo'], 'Centro custos') !== false, 'a pilha conserva a coluna de nome');
exigir(strpos($oculto['corpo'], '>Id<') === false, 'a pilha oculta a coluna pedida');
file_put_contents($camadaUsuario, "<?php\nreturn array('ocultar' => array('D073_Nome'));\n");
$campoOculto = Certificado::atender(true, caminho: 'form', modulo: 'cad', tela: 'cad015', diretorioPilha: $pilha, usuario: 5);
exigir(strpos($campoOculto['corpo'], '<label>Nome') === false, 'a pilha oculta o campo do formulario');
exigir(strpos($campoOculto['corpo'], '<label>Ativo') !== false, 'a pilha conserva o campo ativo');

$menu = file_get_contents(dirname(__DIR__, 2) . '/src/hardness3/bibliotecas/menu.php');
exigir(
    is_string($menu) && preg_match('/\$menu\[\'Cadastros\'\]\[\'Centro de Custos\'\]\[9\].*\'\\/fx\\/cad\\/cad015\\//', $menu) === 1,
    'o menu abre centro de custos com a permissao 9'
);

@unlink($camadaUsuario);
@rmdir($pilha . DIRECTORY_SEPARATOR . 'usuario');
@rmdir($pilha);
@unlink($arquivo);
@rmdir($diretorio);
