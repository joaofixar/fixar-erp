<?php

// ferramentas/tela: recusa nome ruim e tela que já existe, e o que gera do legado monta a mesma
// grade e os mesmos campos, e passa no próprio teste. Gera em backend/prog/gerado/ e apaga no fim.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

define('FX_TELA_SEM_EXECUTAR', true);
$raiz = dirname(__DIR__, 2);
require $raiz . '/ferramentas/tela';

use Fx\Framework\Construtor\Formulario;
use Fx\Framework\Construtor\Grade;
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
$telas = array(
    'centro' => array('prog/cad/cad015', 9, null),
    'representantes' => array('prog/cad/cad003', 3, null),
    'transportes' => array('prog/cad/cad004', 2, 'transportadoras'),
);
foreach ($telas as $tela => [$legado, $c029, $caseDaGrade]) {
    [$codigo, $saida] = $caseDaGrade === null
        ? gerar('gerado', $tela, '--legado', $legado)
        // A cad004 saiu do menu (a entrada abre cad/transportadoras): a C029 vai informada.
        : gerar('gerado', $tela, '--legado', $legado, '--grade', $caseDaGrade, '--permissao', (string) $c029);
    exigir($codigo === 0, "gera {$tela}: {$saida}");
    $classe = 'Fx\\Prog\\Gerado\\' . ucfirst($tela) . '\\';
    exigir((new ($classe . 'Tela')())->permissao() === $c029, "{$tela}: a C029 vem do menu ou do --permissao");
    exigir((new ($classe . 'Tela')())->desenho() === 'react', "{$tela}: desenha em react");

    $nivel = error_reporting(E_ALL & ~E_WARNING);
    $grid = file_get_contents($raiz . '/src/hardness3/' . $legado . '/grid.php');
    preg_match("/case\\s+'([A-Za-z0-9_]+)'/", $grid, $case);
    $gradeLegado = Grade::doLegado($legado . '/grid.php', $caseDaGrade ?? $case[1], $contexto)->definicao();
    $form = file_get_contents($raiz . '/src/hardness3/' . $legado . '/form.php');
    preg_match("/case\\s+'([A-Za-z0-9_]+)'/", $form, $case);
    $formLegado = Formulario::doLegado($legado . '/form.php', $case[1], $contexto)->definicao();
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

echo "ok\n";
