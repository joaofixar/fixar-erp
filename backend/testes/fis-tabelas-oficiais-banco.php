<?php

// O modelo fiscal novo contra um MariaDB de verdade: importação com vigência (nova, mudança,
// correção, saída), o registro em fx_fis_importacao e a conferência do cadastro do Hardness
// (D005/D053/D149) contra as tabelas oficiais. Só roda com FX_BANCO_TESTE (base descartável:
// as tabelas fx_fis_* são esvaziadas).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$socket = (string) getenv('FX_BANCO_TESTE');
if ($socket === '') {
    echo "pulado (sem FX_BANCO_TESTE)\n";
    exit(0);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Fiscal\Oficial\Conferencia;
use Fx\Dominio\Fiscal\Oficial\Estrutura;
use Fx\Dominio\Fiscal\Oficial\Fontes;
use Fx\Dominio\Fiscal\Oficial\Importador;
use Fx\Framework\Banco\Mysqli;

$cru = new \mysqli('localhost', (string) (getenv('FX_BANCO_USUARIO') ?: 'root'), (string) getenv('FX_BANCO_SENHA'), (string) (getenv('FX_BANCO_NOME') ?: 'fixar'), 0, $socket);
$cru->set_charset('utf8mb4');
$cru->query("SET SESSION sql_mode = ''");
$banco = new Mysqli($cru);

function limpar(\mysqli $cru): void
{
    foreach (array('fx_fis_importacao', 'fx_fis_ncm', 'fx_fis_tipi', 'fx_fis_cest', 'fx_fis_icms_uf') as $tabela) {
        $cru->query('DROP TABLE IF EXISTS ' . $tabela);
    }
    foreach (array('D149 WHERE D149_Id', 'D001 WHERE D001_Id', 'D005 WHERE D005_Id', 'D053 WHERE D053_C004_Id', 'D018 WHERE D018_Id', 'C004 WHERE C004_Id') as $alvo) {
        $cru->query('DELETE FROM ' . $alvo . ' = 990001');
    }
}

limpar($cru);
try {
    // --- Vigência: a primeira carga entra inteira; a segunda muda uma, corrige outra e tira uma.
    $ncm = static fn (string $codigo, string $descricao, string $inicio = ''): array => array('codigo' => $codigo, 'descricao' => $descricao, 'ato' => 'Res Gecex 1/2026', 'inicio' => $inicio);
    $previa = Importador::importar($banco, 'ncm', array($ncm('73181500', 'Parafusos'), $ncm('73181600', 'Porcas'), $ncm('84818099', 'Outros')), '2026-01-01');
    exigir(is_array($previa) && $previa['novas'] === 3 && !isset($previa['importacao']), 'sem gravar só conta: ' . json_encode($previa));
    exigir(((int) ($cru->query('SELECT COUNT(*) AS n FROM fx_fis_ncm')->fetch_assoc()['n'] ?? -1)) === 0, 'a prévia não grava');
    $r = Importador::importar($banco, 'ncm', array($ncm('73181500', 'Parafusos'), $ncm('73181600', 'Porcas'), $ncm('84818099', 'Outros')), '2026-01-01', 'v1', 'abc', 0, true);
    exigir(is_array($r) && $r['novas'] === 3 && ($r['importacao'] ?? 0) > 0, 'primeira carga: ' . json_encode($r));
    $r = Importador::importar($banco, 'ncm', array($ncm('73181500', 'Parafusos de aço'), $ncm('73181600', 'Porcas', '2025-06-01'), $ncm('73182100', 'Arruelas de pressão')), '2026-11-05', 'v2', 'def', 0, true);
    exigir(is_array($r) && $r['novas'] === 1 && $r['mudadas'] === 1 && $r['encerradas'] === 1 && $r['iguais'] === 1, 'segunda carga: ' . json_encode($r));
    $historico = $cru->query("SELECT descricao, inicio, fim FROM fx_fis_ncm WHERE codigo = '73181500' ORDER BY inicio")->fetch_all(MYSQLI_ASSOC);
    exigir($historico === array(
        array('descricao' => 'Parafusos', 'inicio' => '2026-01-01', 'fim' => '2026-11-04'),
        array('descricao' => 'Parafusos de aço', 'inicio' => '2026-11-05', 'fim' => null),
    ), 'mudança encerra a anterior e abre outra: ' . json_encode($historico));
    $saiu = $cru->query("SELECT fim FROM fx_fis_ncm WHERE codigo = '84818099'")->fetch_assoc();
    exigir(($saiu['fim'] ?? '') === '2026-11-04', 'a que sumiu do arquivo vale até a véspera');
    $r = Importador::importar($banco, 'ncm', array($ncm('73181500', 'Parafusos de aço inox', '2026-11-05'), $ncm('73181600', 'Porcas'), $ncm('73182100', 'Arruelas de pressão')), '2026-11-05', 'v3', 'ghi', 0, true);
    exigir(is_array($r) && $r['mudadas'] === 1 && ((int) $cru->query("SELECT COUNT(*) AS n FROM fx_fis_ncm WHERE codigo = '73181500'")->fetch_assoc()['n']) === 2,
        'mesma vigência é correção no lugar: ' . json_encode($r));
    $r = Importador::importar($banco, 'ncm', array($ncm('73181500', 'Parafusos de aço inox'), $ncm('73181600', 'Porcas'), $ncm('73182100', 'Arruelas de pressão')), '2026-12-01', 'v4', 'jkl', 0, true);
    exigir(is_array($r) && !isset($r['importacao']) && $r['iguais'] === 3, 'nada mudou, nada registrado: ' . json_encode($r));
    exigir(((int) $cru->query('SELECT COUNT(*) AS n FROM fx_fis_importacao')->fetch_assoc()['n']) === 3, 'três importações registradas');

    // --- Matriz: interestaduais (empresa 0) e internas da D053 (empresa) não se misturam.
    $cru->query("INSERT INTO C004 (C004_Id, C004_Uf) VALUES (990001, 'PR')");
    $cru->query("INSERT INTO D018 (D018_Id, D018_UF) VALUES (990001, 'BA')");
    $cru->query("INSERT INTO D053 (D053_D018_Id, D053_C004_Id, D053_UF, D053_Aliquota_ICMS_1, D053_Aliquota_ICMS_2, D053_ST_ICMS_Interno, D053_Percentual_FCP, D053_Aliquota_ICMS_Importado_2) VALUES (990001, 990001, 'BA', 12, 12, 20.5, 2, 4)");
    $r = Importador::importar($banco, 'interestaduais', Fontes::interestaduais(), '2013-01-01', '', '', 0, true);
    exigir(is_array($r) && $r['novas'] === 702, 'interestaduais: ' . json_encode($r));
    $internas = Fontes::internasDaBase($banco, 990001);
    exigir(is_array($internas) && $internas === array(array('uf_origem' => 'BA', 'uf_destino' => 'BA', 'aliquota' => '20.50', 'aliquota_importado' => '', 'fcp' => '2.00', 'fonte' => 'base')),
        'interna da BA pela D053: ' . json_encode($internas));
    $r = Importador::importar($banco, 'internas', $internas, '2026-12-17', '', '', 990001, true);
    exigir(is_array($r) && $r['novas'] === 1, 'internas: ' . json_encode($r));
    $r = Importador::importar($banco, 'interestaduais', Fontes::interestaduais(), '2013-01-01');
    exigir(is_array($r) && $r['iguais'] === 702 && $r['encerradas'] === 0, 'as internas da empresa não contam nas interestaduais: ' . json_encode($r));

    // --- Conferência do cadastro.
    $cru->query("INSERT INTO D005 (D005_Id, D005_Classificacao_Fiscal) VALUES (990001, '84818099')");
    $cru->query("INSERT INTO D001 (D001_Id, D001_D005_Id, D001_Flag_Ativo, D001_Descricao_Produto) VALUES (990001, 990001, 'S', 'Produto de teste')");
    $cru->query("INSERT INTO D149 (D149_Id, D149_D005_Id, D149_C004_Id, D149_Aliquota_IPI, D149_Codigo_CEST) VALUES (990001, 990001, 990001, 5, '01.001.00')");
    $secoes = Conferencia::tudo($banco, 990001);
    $texto = json_encode($secoes, JSON_UNESCAPED_UNICODE);
    exigir($secoes[0]['total'] === 1 && str_contains((string) $texto, '8481.80.99 em 1 produto'), 'NCM encerrada no produto ativo: ' . $texto);
    exigir($secoes[1]['total'] === 1 && str_contains((string) $texto, 'PR→BA: D053 12,00% (importado 4,00%), Senado 7,00%'), 'interestadual errada na D053: ' . $texto);
    exigir(str_contains($secoes[2]['linhas'][0] ?? '', 'importe antes'), 'sem TIPI, não confere o IPI');
    Importador::importar($banco, 'tipi', array(array('ncm' => '84818099', 'ex' => '', 'aliquota' => '0.00')), '2026-12-17', '', '', 0, true);
    Importador::importar($banco, 'cest', array(array('cest' => '0100100', 'ncm' => '3815', 'segmento' => 'Autopeças', 'descricao' => 'Catalisadores')), '2026-12-17', '', '', 0, true);
    $secoes = Conferencia::tudo($banco, 990001);
    exigir($secoes[2]['total'] === 1 && str_contains($secoes[2]['linhas'][0], 'D149 5,00%, TIPI 0,00%'), 'IPI contra a TIPI: ' . json_encode($secoes[2], JSON_UNESCAPED_UNICODE));
    exigir($secoes[3]['total'] === 1 && str_contains($secoes[3]['linhas'][0], 'CEST 0100100'), 'CEST de outra posição: ' . json_encode($secoes[3], JSON_UNESCAPED_UNICODE));
    Importador::importar($banco, 'cest', array(array('cest' => '0100100', 'ncm' => '8481', 'segmento' => 'Autopeças', 'descricao' => 'Válvulas')), '2026-12-18', '', '', 0, true);
    exigir(Conferencia::cest($banco, 990001)['total'] === 0, 'CEST pela posição da NCM');
    exigir(Estrutura::garantir($banco), 'garantir de novo não falha');
} finally {
    limpar($cru);
}
echo "ok\n";
