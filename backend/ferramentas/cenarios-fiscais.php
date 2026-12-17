<?php

// Cenários de ouro do fiscal (fase 0 do motor, docs/adr/0068-motor-fiscal-hibrido.md).
// Cada cenário é uma nota real conferida pelo contador: a entrada do item (empresa, cliente,
// produto, CFOP, documento, data, valor) e o que a nota TEM de dizer para cada imposto. O
// conferidor roda o cálculo atual pelo Simulador fiscal e lista cada diferença. Só lê: a sessão
// fica em transação somente leitura. Roda no contêiner web (variáveis FX_DB_*) ou contra a Base local:
//
//   php backend/ferramentas/cenarios-fiscais.php [pasta ou arquivo .json, padrão backend/ferramentas/cenarios-fiscais] [--todos] [--cfop-da-nota]
//
// Sem --todos, só os cenários com diferença aparecem. Com --cfop-da-nota, o CFOP é o que o item
// da nota gravou (T008_D006_Id), não o das regras: separa erro de regra de CFOP de erro de imposto. Cliente e produto podem vir pelo documento
// (CNPJ/CPF e cProd), como nos cenários tirados dos XMLs por ferramentas/cenarios-do-xml.php.
//
// Sai com 1 quando algum cenário diverge. O mesmo conjunto vai conferir o motor novo na fase 3.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Banco\Configuracao;
use Fx\Framework\Contexto;
use Fx\Prog\Fis\Simulador\Simulacao;

$detalhe = in_array('--todos', $argv, true);
$cfopDaNota = in_array('--cfop-da-nota', $argv, true);
$argumentos = array_values(array_filter(array_slice($argv, 1), static fn (string $a): bool => !str_starts_with($a, '--')));
$alvo = $argumentos[0] ?? __DIR__ . '/cenarios-fiscais';
$arquivos = is_dir($alvo) ? (glob(rtrim($alvo, '/') . '/*.json') ?: array()) : array($alvo);
$arquivos = array_values(array_filter($arquivos, static fn (string $a): bool => basename($a) !== 'modelo.json'));
$c031 = array();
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
$total = 0;
$semBase = array();
foreach ($arquivos as $arquivo) {
    $conteudo = json_decode((string) file_get_contents($arquivo), true);
    // Um arquivo traz um cenário (como o modelo.json) ou uma lista em "cenarios" (os tirados dos XMLs).
    $lista = is_array($conteudo['cenarios'] ?? null) ? $conteudo['cenarios'] : array($conteudo);
    foreach ($lista as $n => $cenario) {
        $total++;
        $nome = basename($arquivo, '.json') . (count($lista) > 1 ? '#' . ($cenario['nome'] ?? $n) : '');
        if (!is_array($cenario) || !is_array($cenario['entrada'] ?? null) || !is_array($cenario['esperado'] ?? null)) {
            echo "{$nome}: fora do formato (veja modelo.json)\n";
            $divergentes++;
            continue;
        }
        $entrada = Simulacao::resolver($banco, array_map(static fn ($v): string => is_scalar($v) ? (string) $v : '', $cenario['entrada']), $cfopDaNota);
        if (is_string($entrada)) {
            // Cliente ou produto que não está nesta base: não é divergência do cálculo.
            $semBase[] = $nome . ': ' . $entrada;
            continue;
        }
        $empresa = (int) ($entrada['empresa'] ?? 0);
        if (!isset($c031[$empresa])) {
            $c031[$empresa] = array();
            foreach ($banco->consultar('SELECT C031_Campo, C031_Valor FROM C031 WHERE C031_C004_Id = ' . $empresa) ?: array() as $linha) {
                $c031[$empresa][(string) $linha['C031_Campo']] = (string) $linha['C031_Valor'];
            }
        }
        $contexto = new Contexto(banco: $banco, empresa: $empresa, configuracoes: $c031[$empresa]);
        $diferencas = Simulacao::conferir($contexto, array('entrada' => $entrada, 'esperado' => $cenario['esperado']));
        if (isset($diferencas['erro'])) {
            echo "{$nome}: não simulou: {$diferencas['erro']}\n";
            $divergentes++;
            continue;
        }
        if ($diferencas === array()) {
            if ($detalhe) {
                echo "{$nome}: ok\n";
            }
            continue;
        }
        $divergentes++;
        $titulo = $nome . (isset($cenario['nota']) ? ' (nota ' . $cenario['nota'] . ')' : '');
        echo "{$titulo}: " . count($diferencas) . " diferença(s)\n  " . implode("\n  ", $diferencas) . "\n";
    }
}
$banco->desfazer();
if ($semBase !== array()) {
    echo count($semBase) . " cenário(s) sem cliente/produto nesta base (pulados):\n  " . implode("\n  ", array_slice($semBase, 0, 20)) . (count($semBase) > 20 ? "\n  ..." : '') . "\n";
}
echo $total . ' cenário(s), ' . ($total - count($semBase)) . " conferido(s), {$divergentes} com diferença.\n";
exit($divergentes > 0 ? 1 : 0);
