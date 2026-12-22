<?php

// Configuração > P.C.P. (cad053tabEngenharia): Máquinas (D079) na lista própria e Funções (D078) na
// aba. Tudo pela C029 120.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

const PCP = array(120);
$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);

[, $lista] = pedirJson('cad', 'pcpconfig', permissoes: PCP);
exigir(array_column($lista['abas'] ?? array(), 'rotulo') === array('Máquinas', 'Funções'), 'as abas: ' . $texto($lista['abas'] ?? null));
exigir(array_column($lista['abas'], 'rota') === array('/fx/cad/funcoespcp/'), 'a aba Funções abre a tela dela');

foreach (array('pcpconfig' => 'D079', 'funcoespcp' => 'D078') as $tela => $tabela) {
    [$status] = pedirJson('cad', $tela, permissoes: array());
    exigir($status === 403, "sem a C029 120 cad/{$tela} recusa");

    [$status, , $banco] = pedirJson('cad', $tela, permissoes: PCP);
    exigir($status === 200 && str_contains($banco->ultima("Custo_Minuto FROM {$tabela}"), "{$tabela}_Nome"), "cad/{$tela} lista a {$tabela} com o custo por minuto");

    [, $lista] = pedirJson('cad', $tela, permissoes: PCP, banco: (new BancoFalso())->quando("Custo_Minuto FROM {$tabela}", array(array("{$tabela}_Id" => '2', "{$tabela}_Nome" => 'TORNO', "{$tabela}_Custo_Minuto" => '1.255'))));
    exigir(str_contains($texto($lista['linhas'] ?? null), '1,255'), "cad/{$tela} mostra o custo com vírgula e três casas: " . $texto($lista));

    [, , $banco] = pedirJson('cad', $tela, query: "{$tabela}_Nome=TOR", permissoes: PCP);
    exigir(str_contains($banco->ultima("Custo_Minuto FROM {$tabela}"), 'TOR'), "cad/{$tela} filtra pelo nome: " . $banco->ultima("Custo_Minuto FROM {$tabela}"));

    // O custo tem três casas na base (decimal(10,3)).
    [, $r, $banco] = pedirJson('cad', $tela, 'form', post: array("{$tabela}_Nome" => 'TORNO', "{$tabela}_Custo_Minuto" => '1,255'), envio: true, permissoes: PCP);
    exigir(($r['ok'] ?? null) === true && str_contains($texto($banco->passos), "INSERT INTO {$tabela}") && str_contains($texto($banco->passos), '1.255'), "cad/{$tela} inclui com as três casas do custo: " . $texto(array($r, $banco->passos)));

    // Registro em uso (no processo do produto, D075) não se exclui; o livre, sim.
    $base = static fn (array $uso): BancoFalso => (new BancoFalso())
        ->quando('INFORMATION_SCHEMA', array(array('TABLE_NAME' => 'D075', 'COLUMN_NAME' => "D075_{$tabela}_Id", 'TABLE_COMMENT' => '')))
        ->quando('SELECT * FROM ', array(array('existe' => '1')))
        ->quando('SELECT 1 FROM ', $uso);
    $excluir = "DELETE FROM {$tabela} WHERE {$tabela}_Id = 2";
    [, $r, $banco] = pedirJson('cad', $tela, 'comando/excluir', post: array('chave' => '2', 'confirmado' => 'S'), envio: true, permissoes: PCP, banco: $base(array(array('1' => '1'))));
    exigir(str_contains($texto($r), 'usado em D075') && !in_array($excluir, $banco->passos, true), "cad/{$tela} em uso não se exclui: " . $texto($r));
    [, $r, $banco] = pedirJson('cad', $tela, 'comando/excluir', post: array('chave' => '2', 'confirmado' => 'S'), envio: true, permissoes: PCP, banco: $base(array()));
    exigir(in_array($excluir, $banco->passos, true), "cad/{$tela} sem uso se exclui: " . $texto($r));
}

echo "ok\n";
