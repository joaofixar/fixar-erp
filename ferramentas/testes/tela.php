<?php

// ferramentas/tela: recusa nome ruim e tela que já existe, e o que gera do legado monta a mesma
// grade e os mesmos campos, e passa no próprio teste. Gera em backend/prog/gerado/ e apaga no fim.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

define('FX_TELA_SEM_EXECUTAR', true);
$raiz = dirname(__DIR__, 2);
require $raiz . '/ferramentas/tela';

use Fx\Ferramentas\Legado\Captura;
use Fx\Framework\Contexto;
use Fx\Framework\Grade\Sql;
use function Fx\Ferramentas\Tela\argumentos;
use function Fx\Ferramentas\Tela\extra;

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

function recusa(array $argv): string
{
    try {
        argumentos(array_merge(array('tela'), $argv));
    } catch (InvalidArgumentException $erro) {
        return $erro->getMessage();
    }
    return '';
}

/** Roda o gerador como a pessoa roda; devolve [código de saída, saída]. */
function gerar(string ...$argumentos): array
{
    $comando = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(dirname(__DIR__) . '/tela');
    foreach ($argumentos as $argumento) {
        $comando .= ' ' . escapeshellarg($argumento);
    }
    exec($comando . ' 2>&1', $saida, $codigo);
    return array($codigo, implode("\n", $saida));
}

function apagar(string $caminho): void
{
    if (is_dir($caminho)) {
        foreach (array_diff(scandir($caminho), array('.', '..')) as $item) {
            apagar($caminho . '/' . $item);
        }
        rmdir($caminho);
    } elseif (is_file($caminho)) {
        unlink($caminho);
    }
}

/** O SQL do FROM em diante, sem diferença de espaço nem de caixa. */
function doFrom(string $sql): string
{
    $sql = strtolower(trim((string) preg_replace('/\s+/', ' ', $sql)));
    return substr($sql, (int) strpos($sql, ' from '));
}

// Nomes e opções.
foreach (array('Cad', '1cad', '../x', 'cad-1', 'cad_1') as $ruim) {
    exigir(str_contains(recusa(array($ruim, 'x', '--tabela', 'D073')), 'nome inválido'), "recusa o modulo {$ruim}");
    exigir(str_contains(recusa(array('cad', $ruim, '--tabela', 'D073')), 'nome inválido'), "recusa a tela {$ruim}");
}
exigir(str_starts_with(recusa(array('cad', 'x')), 'uso:'), 'sem --legado nem --tabela mostra o uso');
exigir(str_contains(recusa(array('cad', 'x', '--tabela', 'D073; drop')), 'tabela inválida'), 'recusa tabela que nao e nome');
exigir(str_contains(recusa(array('cad', 'x', '--legado', '../etc')), '--legado'), 'recusa legado fora de prog/');
exigir(str_contains(recusa(array('cad', 'x', '--tabela', 'D073', '--permissao', '0')), '--permissao'), 'recusa C029 zero');
exigir(str_starts_with(recusa(array('cad', 'x', '--tabela', 'D073', '--outra', '1')), 'uso:'), 'recusa opcao desconhecida');
exigir(recusa(array('cad', 'x', '--tabela', 'D073', '--permissao', 'nenhuma')) === '', 'aceita tela sem C029');

// O extra do grid.php.
exigir(
    extra("left join D020 on a=b\n -- JOIN velho\n LEFT JOIN D018 on c=d WHERE x = 'S' GROUP BY y ORDER BY z")
        === array("->juntar('left join D020 on a=b')", "->juntar('LEFT JOIN D018 on c=d')", "->onde('x = \\'S\\'')", "->agrupar('y')", "->ordenar('z')"),
    'o extra se separa em juntar, onde, agrupar e ordenar, sem o comentario'
);
exigir(str_starts_with(extra('D073 x')[0], '// O extra do grid.php não se separou'), 'o que nao se separa vira comentario');

// A grade leva as casas decimais e a edição da coluna, e o filtro 'text' do legado vira texto.
$gradeFalsa = Fx\Framework\Definicao::grade(
    array(array('colunaValor' => 'X1_Valor', 'colunaTitulo' => 'Valor', 'colunaCasasDecimais' => 2, 'colunaEditar' => true, 'colunaEditarTodos' => true)),
    'X1',
    '',
    array('X1_Tipo' => array('titulo' => 'Tipo', 'tipo' => 'text')),
);
$linhasDaGrade = implode("\n", Fx\Ferramentas\Tela\grade($gradeFalsa, 'X1', 'X1_Id')['linhas']);
exigir(str_contains($linhasDaGrade, "->coluna('X1_Valor', 'Valor', array('colunaCasasDecimais' => 2, 'colunaEditar' => true, 'colunaEditarTodos' => true))"), 'a coluna leva as casas e a edicao: ' . $linhasDaGrade);
exigir(str_contains($linhasDaGrade, "->filtro('X1_Tipo', 'Tipo')"), "o filtro 'text' vira texto: " . $linhasDaGrade);

// Tela que já existe, e tela sem C029 achada.
[$codigo, $saida] = gerar('cad', 'cad015', '--tabela', 'D073', '--permissao', '9');
exigir($codigo === 1 && str_contains($saida, 'já existe a tela cad/cad015'), 'recusa pasta que ja existe: ' . $saida);
[$codigo, $saida] = gerar('gerado', 'semmenu', '--tabela', 'D073');
exigir($codigo === 1 && str_contains($saida, '--permissao'), 'sem a C029 no menu pede --permissao: ' . $saida);
exigir(!file_exists($raiz . '/backend/prog/gerado'), 'a recusa nao cria nada');

$pasta = $raiz . '/backend/prog/gerado';
$testes = glob($raiz . '/backend/testes/gerado-*.php') ?: array();
exigir(!file_exists($pasta) && $testes === array(), 'backend/prog/gerado ja existe; apague antes de rodar');
register_shutdown_function(static function () use ($pasta, $raiz): void {
    apagar($pasta);
    foreach (glob($raiz . '/backend/testes/gerado-*.php') ?: array() as $teste) {
        apagar($teste);
    }
});

// Do legado: a grade monta o mesmo SQL e o formulário tem os campos do legado, menos os botões.
$contexto = new Contexto();
// A cad004 tem coluna com callback, duas marcadas chavePrimaria e campos da tabela auxiliar D022A.
// A cad003 e a cad004 saíram do menu (as entradas abrem cad/representantes e cad/transportadoras):
// a C029 delas vai informada.
$telas = array(
    'centro' => array('prog/cad/cad015', 9, null, true),
    'representantes' => array('prog/cad/cad003', 3, null, false),
    'transportes' => array('prog/cad/cad004', 2, 'transportadoras', false),
);
foreach ($telas as $tela => [$legado, $c029, $caseDaGrade, $doMenu]) {
    $argumentos = array('gerado', $tela, '--legado', $legado);
    if ($caseDaGrade !== null) {
        array_push($argumentos, '--grade', $caseDaGrade);
    }
    if (!$doMenu) {
        array_push($argumentos, '--permissao', (string) $c029);
    }
    [$codigo, $saida] = gerar(...$argumentos);
    exigir($codigo === 0, "gera {$tela}: {$saida}");
    $classe = 'Fx\\Prog\\Gerado\\' . ucfirst($tela) . '\\';
    exigir((new ($classe . 'Tela')())->permissao() === $c029, "{$tela}: a C029 vem do menu ou do --permissao");
    exigir((new ($classe . 'Tela')())->desenho() === 'react', "{$tela}: desenha em react");

    $nivel = error_reporting(E_ALL & ~E_WARNING);
    $grid = file_get_contents($raiz . '/src/hardness3/' . $legado . '/grid.php');
    preg_match("/case\\s+'([A-Za-z0-9_]+)'/", $grid, $case);
    $gradeLegado = Captura::grade($legado . '/grid.php', $caseDaGrade ?? $case[1]);
    $form = file_get_contents($raiz . '/src/hardness3/' . $legado . '/form.php');
    preg_match("/case\\s+'([A-Za-z0-9_]+)'/", $form, $case);
    $formLegado = Captura::formulario($legado . '/form.php', $case[1]);
    error_reporting($nivel);

    $gradeGerada = (new ($classe . 'Grade')())->definicao($contexto);
    exigir(doFrom(Sql::montar($gradeGerada, '')) === doFrom(Sql::montar($gradeLegado, '')), "{$tela}: a grade gerada monta o SQL do legado");
    exigir(array_keys($gradeGerada->filtros) === array_keys($gradeLegado->filtros), "{$tela}: os filtros sao os do legado");

    $formGerado = (new ($classe . 'Formulario')())->definicao($contexto);
    exigir($formGerado->tabela === $formLegado->tabela && $formGerado->chave === $formLegado->chave, "{$tela}: tabela e chave do form.php");
    $auxiliar = strtoupper($formLegado->tabela) . 'A_';
    $esperados = array_keys(array_filter(
        $formLegado->campos,
        static fn (array $campo, string $id): bool => ($campo['type'] ?? '') !== 'button' && !str_starts_with(strtoupper($id), $auxiliar),
        ARRAY_FILTER_USE_BOTH,
    ));
    exigir(array_keys($formGerado->campos) === $esperados, "{$tela}: os campos sao os do legado, menos os botoes e os da tabela auxiliar");
    $chaves = array_column(array_filter($gradeGerada->colunas, static fn (array $coluna): bool => !empty($coluna['chavePrimaria'])), 'colunaValor');
    exigir($chaves === array($formGerado->chave), "{$tela}: a linha abre a ficha pela chave do formulario");
    $comCallback = array_column(array_filter($gradeLegado->colunas, static fn (array $coluna): bool => isset($coluna['callback']) && ($coluna['colunaTipo'] ?? '') !== 'livre'), 'colunaValor');
    exigir(array_diff($comCallback, array_column($gradeGerada->colunas, 'colunaValor')) === array(), "{$tela}: a coluna com callback fica na lista");

    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("{$raiz}/backend/testes/gerado-{$tela}.php") . ' 2>&1', $saidaDoTeste, $codigoDoTeste);
    exigir($codigoDoTeste === 0, "{$tela}: o teste gerado passa: " . implode("\n", $saidaDoTeste));
}

// Sem o legado: o esqueleto com a tabela e a C029 informadas.
[$codigo, $saida] = gerar('gerado', 'vazia', '--tabela', 'D073', '--permissao', 'nenhuma', '--titulo', 'Vazia');
exigir($codigo === 0, 'gera sem o legado: ' . $saida);
exigir((new Fx\Prog\Gerado\Vazia\Tela())->permissao() === null && (new Fx\Prog\Gerado\Vazia\Tela())->titulo() === 'Vazia', 'sem o legado: C029 e titulo informados');
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("{$raiz}/backend/testes/gerado-vazia.php") . ' 2>&1', $saidaVazia, $codigoVazia);
exigir($codigoVazia === 0, 'o teste do esqueleto passa: ' . implode("\n", $saidaVazia));

// A configuracoes/<T>.php (ticket 28): o que o construtor diz vai no formulário, o código vai
// comentado na Regras.php, com arquivo:linha.
$hardnessFalso = sys_get_temp_dir() . '/fx-tela-conf-' . getmypid();
@mkdir($hardnessFalso . '/configuracoes', 0777, true);
file_put_contents($hardnessFalso . '/configuracoes/X028.php', <<<'PHP'
<?php
$conf['camposLabelForm']['X028_Nome'] = 'Razão social';
$conf['camposValorPadrao']['X028_Tipo'] = 'J';
$conf['camposValorPadrao']['X028_Pais'] = $D030_Id;
$conf['camposNaoUsar'] = array_merge($conf['camposNaoUsar'], array(
    'X028_Foto'
));
$conf['camposTipo']['X028_Peso'] = array('numero', 3);
//$conf['camposValorPadrao']['X028_Nome'] = 'COMENTADO';
$conf['restricaoIncluirUpdate']['X028_Nome'] = <<<'EOT'
	$retorno = rRegx('naoVazio', $valor);
EOT;
$conf['restricaoIncluirUpdate']['X028_Grupo'] = <<<'EOT'
	$retorno = rVerificaFK('D003_Id', $valor);
EOT;
$conf['restricaoIncluirUpdate']['X028_Peso'] = <<<'EOT'
	$retorno = rNumeroMaiorQueZero($valor);
EOT;
$conf['restricaoIncluirUpdate']['X028_Cnpj'] = <<<'EOT'
	if($valores['X028_Cnpj'] == ''){
		$retorno = true;
	}else{
		$retorno = rValidarCnpj($valor);
	}
EOT;
$conf['restricaoIncluirUpdate']['X028_Codigo'] = <<<'EOT'
	$retorno = rDuplicidade($campo, $valor, $acaoId, 'Código'); ?>
EOT;
$conf['triggers']['X028']['insertAfter'] = <<<'EOT'
	mysql_query("UPDATE X028 SET X028_Novo = 'S' WHERE X028_Id = '{$chaveValor}'");
EOT;
$conf['trocarEmpresa']['tabelaFilho'] = 'X029';
$conf['ignorarRelacionamentoExcluir'] = array_merge($conf['ignorarRelacionamentoExcluir'], array('X030_X028_Id'));
$conf['ini'] = true;
PHP);
$conf = Fx\Ferramentas\Tela\configuracoes($hardnessFalso, 'X028');
exigir($conf['rotulos'] === array('X028_Nome' => 'Razão social'), 'camposLabelForm vira o rotulo');
exigir($conf['padroes'] === array('X028_Tipo' => 'J'), 'camposValorPadrao literal vira o valor inicial; a expressao e a linha comentada nao');
exigir($conf['fora'] === array('X028_Foto') && $conf['casas'] === array('X028_Peso' => 3), 'camposNaoUsar e camposTipo');
exigir(
    $conf['regras'] === array('X028_Nome' => array('naoVazio'), 'X028_Grupo' => array('naoVazio', 'existe:D003_Id'), 'X028_Peso' => array('maiorQueZero'), 'X028_Cnpj' => array('cnpj')),
    'as restricoes simples viram regras: ' . json_encode($conf['regras'])
);
$comentado = implode("\n", $conf['comentarios']);
foreach (array('X028.php:4 camposValorPadrao', 'X028.php:26 restricaoIncluirUpdate', 'X028.php:29 triggers', 'X028.php:32 trocarEmpresa', 'X028.php:33 ignorarRelacionamentoExcluir') as $trecho) {
    exigir(str_contains($comentado, $trecho), "o que e codigo vai comentado com arquivo:linha ({$trecho}): " . $comentado);
}
exigir(!str_contains($comentado, '?>') && !str_contains($comentado, 'ini'), 'o ?> nao fecha o PHP e o ini fica de fora');

$legadoFalso = Fx\Framework\Definicao::formulario('X028', 'X028_Id', array(
    'X028_Nome' => array('type' => 'text', 'label' => 'Nome', 'uppercase' => false),
    'X028_Tipo' => array('type' => 'select', 'label' => 'Tipo', 'select' => array(array('title' => 'Jurídica', 'value' => 'J'))),
    'X028_Foto' => array('type' => 'text', 'label' => 'Foto'),
    'X028_Peso' => array('type' => 'text', 'label' => 'Peso'),
    'X028_Grupo' => array('type' => 'text', 'label' => 'Grupo'),
    'X028_Cnpj' => array('type' => 'cnpj', 'label' => 'CNPJ'),
));
$gerado = Fx\Ferramentas\Tela\formulario($legadoFalso, 'X028', $conf);
$codigo = implode("\n", $gerado['linhas']);
exigir(str_contains($codigo, "->texto('X028_Nome', 'Razão social', array('uppercase' => false))") && str_contains($codigo, "array('value' => 'J')"), 'o formulario leva o rotulo e o valor inicial');
exigir(str_contains($codigo, "// Fica de fora X028_Foto: camposNaoUsar") && !in_array('X028_Foto', $gerado['campos'], true), 'o campo do camposNaoUsar sai');
exigir(str_contains($codigo, "->valor('X028_Peso', 'Peso', 3)") && str_contains($codigo, "->validar('X028_Peso', 'maiorQueZero')"), 'camposTipo vira valor com as casas, e a regra vai junto');
exigir(str_contains($codigo, "->obrigatorio('X028_Grupo')\n->existe('X028_Grupo', 'D003_Id')"), 'o rVerificaFK vira obrigatorio e existe');
$definicao = eval('return Fx\Framework\Construtor\Formulario::de(\'X028\', \'X028_Id\')' . implode('', array_filter($gerado['linhas'], static fn (string $linha): bool => !str_starts_with($linha, '//'))) . '->definicao();');
exigir(($definicao->campos['X028_Cnpj']['validacao'] ?? null) === array('cnpj'), 'o cnpj confere os digitos sem ficar obrigatorio');
exigir(($definicao->campos['X028_Grupo']['validacao'] ?? null) === array('naoVazio', 'existe:D003_Id'), 'o codigo gerado monta as regras');
exigir($gerado['exemplos']['X028_Grupo'] === '1' && $gerado['exemplos']['X028_Nome'] === 'A', 'o teste gerado manda valores que passam nas regras');
array_map('unlink', glob($hardnessFalso . '/configuracoes/*'));
rmdir($hardnessFalso . '/configuracoes');
rmdir($hardnessFalso);

echo "ok\n";
