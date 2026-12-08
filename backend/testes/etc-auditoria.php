<?php

// A Auditoria (etc/auditoria), a tela livre que toma o lugar da etc007: a lista da T162 e o
// detalhe de uma alteração, por consulta().

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Tela as Rota;
use Fx\Prog\Etc\Auditoria\Registros;

$html = Rota::atender(true, new BancoFalso(), permissoes: array(272), modulo: 'etc', tela: 'auditoria');
exigir(str_contains($html['corpo'], 'data-fx-livre'), 'a auditoria e tela livre');

[$status] = pedirJson('etc', 'auditoria', 'consulta/registros', permissoes: array());
exigir($status === 403, 'sem a C029 272 nao le');

$linha = array(
    'T162_Id' => '9', 'T162_Acao' => 'U', 'T162_DataHora' => '2026-12-04 10:20:30', 'T162_Tabela' => 'D022',
    'T162_Registro_Id' => '10', 'T162_IP' => '10.0.0.1', 'C007_Nome' => 'ANA', 'C007_Login' => 'ana', 'detalhe' => '1',
);
$banco = (new BancoFalso())
    ->quando('COUNT(*)', array(array('total' => '41')))
    ->quando('FROM T162', array($linha));
[$status, $lista] = pedirJson('etc', 'auditoria', 'consulta/registros', 'tabela=d022&registro=10&acao=U&quem=an%27a&de=01/12/2026&ate=04/12/2026&pagina=3', permissoes: array(272), banco: $banco);
exigir($status === 200 && $lista['total'] === 41 && $lista['porPagina'] === Registros::POR_PAGINA, 'a lista leva o total e a pagina');
exigir($lista['linhas'][0] === array('id' => '9', 'acao' => 'Alteração', 'quem' => 'ANA', 'login' => 'ana', 'tabela' => 'D022', 'registro' => '10', 'quando' => '04/12/2026 10:20:30', 'ip' => '10.0.0.1', 'detalhe' => true), 'a linha vem pronta para a tela: ' . json_encode($lista['linhas'][0]));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T162_Acao != 'S'"), 'a acao S nao aparece (grid.php:145)');
exigir(str_contains($sql, "T162_Tabela = 'D022'") && str_contains($sql, 'T162_Registro_Id = 10') && str_contains($sql, "T162_Acao = 'U'"), 'tabela, registro e acao filtram');
exigir(str_contains($sql, "C007_Login LIKE '%an\\'a%'"), 'quem filtra escapado');
exigir(str_contains($sql, "T162_DataHora >= '2026-12-01 00:00:00'") && str_contains($sql, "T162_DataHora <= '2026-12-04 23:59:59'"), 'o periodo vira datas da base');

$bancoIso = (new BancoFalso())
    ->quando('COUNT(*)', array(array('total' => '1')))
    ->quando('FROM T162', array($linha));
pedirJson('etc', 'auditoria', 'consulta/registros', 'de=2026-12-01&ate=2026-12-04', permissoes: array(272), banco: $bancoIso);
$sqlIso = $bancoIso->ultima('LIMIT');
exigir(str_contains($sqlIso, "T162_DataHora >= '2026-12-01 00:00:00'") && str_contains($sqlIso, "T162_DataHora <= '2026-12-04 23:59:59'"), 'o calendario manda aaaa-mm-dd');
exigir(str_contains($sql, 'ORDER BY T162_DataHora DESC') && str_contains($sql, 'LIMIT 40, 20'), 'a mais nova primeiro, pagina 3');

$banco = new BancoFalso();
pedirJson('etc', 'auditoria', 'consulta/registros', "tabela=D022'--&registro=1 OR 1&acao=S&de=31/02/2026", permissoes: array(272), banco: $banco);
$sql = $banco->ultima('LIMIT');
exigir(!str_contains($sql, 'T162_Tabela =') && !str_contains($sql, 'T162_Registro_Id =') && !str_contains($sql, 'T162_Acao =') && !str_contains($sql, '>='), 'filtro invalido nao chega ao SQL: ' . $sql);

$detalhe = static function (string $acao, array $registro): array {
    $banco = (new BancoFalso())->quando('UNCOMPRESS', array(array(
        'T162_Id' => '9', 'T162_Acao' => $acao, 'T162_DataHora' => '2026-12-04 10:20:30', 'T162_Tabela' => 'D022',
        'T162_Registro_Id' => '10', 'T162_IP' => '', 'C007_Nome' => 'ANA', 'C007_Login' => 'ana',
        'T162_Registro' => serialize($registro),
    )));
    [$status, $resposta] = pedirJson('etc', 'auditoria', 'consulta/registro', 'id=9', permissoes: array(272), banco: $banco);
    exigir($status === 200, 'o detalhe abre');
    return $resposta;
};
$alteracao = $detalhe('U', array('D022_Nome_Empresa' => array('VELHA', 'NOVA'), 'D022_Observacao' => array('', str_repeat('x', 501))));
exigir($alteracao['acao'] === 'Alteração' && $alteracao['campos'][0] === array('campo' => 'Nome_Empresa', 'de' => 'VELHA', 'para' => 'NOVA', 'longo' => false), 'alteracao mostra de e para, sem o prefixo da tabela (outro.php:95)');
exigir($alteracao['campos'][1]['longo'] === true, 'valor acima de 500 vem marcado (outro.php:92)');
$inclusao = $detalhe('I', array('D022_Nome_Empresa' => 'NOVA'));
exigir($inclusao['acao'] === 'Inclusão' && $inclusao['campos'] === array(array('campo' => 'Nome_Empresa', 'para' => 'NOVA', 'longo' => false)), 'inclusao do legado mostra o valor (outro.php:84)');

$banco = new BancoFalso();
[$status] = pedirJson('etc', 'auditoria', 'consulta/registro', 'id=9%20OR%201', permissoes: array(272), banco: $banco);
exigir($status === 404 && $banco->consultas === array(), 'id que nao e numero nao chega ao SQL');
[$status] = pedirJson('etc', 'auditoria', 'consulta/registro', 'id=9', permissoes: array(272), banco: new BancoFalso());
exigir($status === 404, 'registro que nao existe');
$falha = (new BancoFalso())->quando('T162', static fn (): bool => false);
[$status, $erro] = pedirJson('etc', 'auditoria', 'consulta/registros', permissoes: array(272), banco: $falha);
exigir($status === 500 && $erro['erro'] === Registros::FALHA, 'a base que falha diz que falhou');

// O menu sai de backend/menu/entradas.php (docs/adr/0024).
$menu = array_column(array_map(static fn ($e) => array($e['grupo'] . '|' . $e['nome'], $e), require dirname(__DIR__) . '/menu/entradas.php'), 1, 0);
$entrada = $menu['Outros|Auditoria'] ?? array();
exigir(($entrada['c029'] ?? null) === 272 && ($entrada['tela'] ?? '') === 'etc/auditoria', 'o menu abre a auditoria nova');

echo "ok\n";
