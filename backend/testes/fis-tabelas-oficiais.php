<?php

// Tabelas oficiais do modelo fiscal novo (fase 1, docs/adr/0068): o DDL igual no código e na
// subida do banco, a leitura das fontes (JSON da NCM, CSV da TIPI e do CEST) e as interestaduais.
// A gravação com vigência e a conferência contra o cadastro estão em fis-tabelas-oficiais-banco.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Fiscal\Oficial\Estrutura;
use Fx\Dominio\Fiscal\Oficial\Fontes;

$raiz = dirname(__DIR__, 2);

// --- Estrutura: o mesmo DDL no arquivo da subida do banco e no código.
$arquivo = (string) file_get_contents($raiz . '/infra/banco/tabelas-fiscais.sql');
$normal = static fn (string $sql): string => trim((string) preg_replace('/\s+/', ' ', $sql));
foreach (Estrutura::TABELAS as $ddl) {
    exigir(str_contains($normal($arquivo), $normal($ddl) . ';'), 'tabelas-fiscais.sql tem o mesmo DDL: ' . substr($ddl, 0, 60));
}
exigir(substr_count($arquivo, 'CREATE TABLE') === count(Estrutura::TABELAS), 'nenhuma tabela a mais no arquivo');
foreach (array('docker-compose.yml', 'infra/docker/db/Dockerfile', 'infra/docker/db/subir.sh', 'infra/banco/subir-com-rotinas.sh') as $subida) {
    exigir(str_contains((string) file_get_contents($raiz . '/' . $subida), 'tabelas-fiscais'), $subida . ' aplica as tabelas fiscais');
}

// --- NCM do Siscomex.
$json = json_encode(array(
    'Data_Ultima_Atualizacao_NCM' => 'Vigente em 05/11/2026',
    'Ato' => 'Resolução Gecex nº 926/2026',
    'Nomenclaturas' => array(
        array('Codigo' => '73.18', 'Descricao' => 'Parafusos, pinos ou pernos', 'Data_Inicio' => '01/04/2022', 'Data_Fim' => '31/12/9999', 'Tipo_Ato_Ini' => 'Res Camex', 'Numero_Ato_Ini' => '272', 'Ano_Ato_Ini' => '2021'),
        array('Codigo' => '7318.15.00', 'Descricao' => '-- Outros parafusos e pinos ou pernos, <i>mesmo</i> com as porcas', 'Data_Inicio' => '01/04/2022', 'Data_Fim' => '31/12/9999', 'Tipo_Ato_Ini' => 'Res Gecex', 'Numero_Ato_Ini' => '272', 'Ano_Ato_Ini' => '2021'),
        array('Codigo' => '9999.99.99', 'Descricao' => 'Extinta', 'Data_Inicio' => '01/04/2022', 'Data_Fim' => '31/12/2025'),
    ),
));
$ncm = Fontes::ncm((string) $json);
exigir(is_array($ncm) && $ncm['vigencia'] === '2026-11-05' && count($ncm['linhas']) === 2, 'NCM: vigência do arquivo e a extinta fora: ' . json_encode($ncm));
exigir(is_array($ncm) && $ncm['linhas'][1] === array('codigo' => '73181500', 'descricao' => '-- Outros parafusos e pinos ou pernos, mesmo com as porcas',
    'ato' => 'Res Gecex 272/2021', 'inicio' => '2022-04-01'), 'NCM sem pontos, descrição sem marcação: ' . json_encode($ncm['linhas'][1] ?? null));
exigir(is_array($ncm) && str_contains($ncm['versao'], 'Gecex'), 'versão com o ato');
exigir(is_string(Fontes::ncm('{"x":1}')), 'JSON que não é da NCM');

// --- TIPI em CSV: ex, NT e vírgula decimal; latin1 também.
$tipi = Fontes::tipi(mb_convert_encoding("NCM;EX;ALÍQUOTA (%)\n7318.15.00;;6,5\n7318.15.00;01;0\n0101.21.00;;NT\nCapítulo 73;;\n", 'ISO-8859-1', 'UTF-8'));
exigir($tipi === array(
    array('ncm' => '73181500', 'ex' => '', 'aliquota' => '6.50'),
    array('ncm' => '73181500', 'ex' => '01', 'aliquota' => '0.00'),
    array('ncm' => '01012100', 'ex' => '', 'aliquota' => 'NT'),
), 'TIPI lida: ' . json_encode($tipi));
exigir(str_contains((string) json_encode(Fontes::tipi("nome,valor\n1,2\n")), 'coluna ncm'), 'TIPI sem a coluna ncm');

// --- CEST: um CEST com várias NCMs (ou posição).
$cest = Fontes::cest("CEST,NCM/SH,Segmento,Descrição\n01.001.00,3815.12.10 3815.12.90,Autopeças,Catalisadores\n10.019.00,7318,Materiais de construção,Parafusos\n");
exigir(is_array($cest) && count($cest) === 3 && $cest[0]['cest'] === '0100100' && $cest[1]['ncm'] === '38151290' && $cest[2]['ncm'] === '7318'
    && $cest[2]['segmento'] === 'Materiais de construção', 'CEST lido: ' . json_encode($cest));

// --- Interestaduais (Res. Senado 22/1989 e 13/2012).
$inter = array();
foreach (Fontes::interestaduais() as $l) {
    $inter[$l['uf_origem'] . $l['uf_destino']] = $l['aliquota'];
}
exigir(count($inter) === 27 * 26, '702 operações entre UFs');
foreach (array('PRBA' => '7.00', 'PRSP' => '12.00', 'BAPR' => '12.00', 'SPES' => '7.00', 'ESSP' => '12.00', 'RSDF' => '7.00', 'GOMT' => '12.00') as $par => $esperada) {
    exigir(($inter[$par] ?? '') === $esperada, 'interestadual ' . $par . ' = ' . $esperada . ' (veio ' . ($inter[$par] ?? '') . ')');
}
exigir(Fontes::interestaduais()[0]['aliquota_importado'] === '4.00', 'importado 4%');

echo "ok\n";
