<?php

// Cenários de ouro do fiscal (fase 0 do motor, docs/adr/0068-motor-fiscal-hibrido.md).
// Cada cenário é uma nota real conferida pelo contador: a entrada do item (empresa, cliente,
// produto, CFOP, documento, data, valor) e o que a nota TEM de dizer para cada imposto. O
// conferidor roda o cálculo atual pelo Simulador fiscal e lista cada diferença. Só lê: a sessão
// fica em transação somente leitura. Roda no contêiner web (variáveis FX_DB_*) ou contra a Base local:
//
//   php backend/ferramentas/cenarios-fiscais.php [pasta ou arquivo .json, padrão backend/testes/cenarios-fiscais]
//
// Sai com 1 quando algum cenário diverge. O mesmo conjunto vai conferir o motor novo na fase 3.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Banco\Configuracao;
use Fx\Framework\Contexto;
use Fx\Prog\Fis\Simulador\Simulacao;

$alvo = $argv[1] ?? dirname(__DIR__) . '/testes/cenarios-fiscais';
$arquivos = is_dir($alvo) ? (glob(rtrim($alvo, '/') . '/*.json') ?: array()) : array($alvo);
$arquivos = array_values(array_filter($arquivos, static fn (string $a): bool => basename($a) !== 'modelo.json'));
if ($arquivos === array()) {
    fwrite(STDERR, "Nenhum cenário em {$alvo} (o modelo.json é só o formato).\n");
    exit(0);
}

$config = Configuracao::doAmbiente(getenv());
$banco = $config?->conectar();
if ($banco === null) {
    fwrite(STDERR, "Sem conexão: confira as variáveis FX_DB_*.\n");
    exit(1);
}
$banco->executar('SET SESSION TRANSACTION READ ONLY');
$banco->iniciar();

$divergentes = 0;
foreach ($arquivos as $arquivo) {
    $cenario = json_decode((string) file_get_contents($arquivo), true);
    $nome = basename($arquivo, '.json');
    if (!is_array($cenario) || !is_array($cenario['entrada'] ?? null) || !is_array($cenario['esperado'] ?? null)) {
        echo "{$nome}: arquivo fora do formato (veja modelo.json)\n";
        $divergentes++;
        continue;
    }
    $empresa = (int) ($cenario['entrada']['empresa'] ?? 0);
    $c031 = array();
    foreach ($banco->consultar('SELECT C031_Campo, C031_Valor FROM C031 WHERE C031_C004_Id = ' . $empresa) ?: array() as $linha) {
        $c031[(string) $linha['C031_Campo']] = (string) $linha['C031_Valor'];
    }
    $contexto = new Contexto(banco: $banco, empresa: $empresa, configuracoes: $c031);
    $diferencas = Simulacao::conferir($contexto, $cenario);
    if (isset($diferencas['erro'])) {
        echo "{$nome}: não simulou: {$diferencas['erro']}\n";
        $divergentes++;
        continue;
    }
    $titulo = $nome . (isset($cenario['nota']) ? ' (nota ' . $cenario['nota'] . ')' : '');
    if ($diferencas === array()) {
        echo "{$titulo}: ok\n";
        continue;
    }
    $divergentes++;
    echo "{$titulo}: " . count($diferencas) . " diferença(s)\n  " . implode("\n  ", $diferencas) . "\n";
}
$banco->desfazer();
echo count($arquivos) . " cenário(s), {$divergentes} com diferença.\n";
exit($divergentes > 0 ? 1 : 0);
