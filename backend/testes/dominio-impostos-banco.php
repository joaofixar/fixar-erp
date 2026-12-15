<?php

// O recálculo dos impostos contra um MariaDB de verdade, com as rotinas de totalização do Hardness:
// pega coluna errada, valor que o modo estrito recusa e CALL que não roda, o que o BancoFalso não vê.
// Só roda com FX_BANCO_TESTE apontando para o socket de uma base de teste (descartável: os dados
// de teste são gravados e apagados). Ex.: FX_BANCO_TESTE=/tmp/mdb/s.sock FX_BANCO_NOME=fixar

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

use Fx\Dominio\Fiscal\ImpostosDosItens;
use Fx\Framework\Banco\Mysqli;

$cru = new \mysqli('localhost', (string) (getenv('FX_BANCO_USUARIO') ?: 'root'), (string) getenv('FX_BANCO_SENHA'), (string) (getenv('FX_BANCO_NOME') ?: 'fixar'), 0, $socket);
$cru->set_charset('latin1');
$cru->query("SET SESSION sql_mode = ''");
$ids = array('C004' => 990001, 'D018' => 990001, 'D024' => 990001, 'D006' => 990001, 'D059' => 990001, 'D088' => 990001, 'D001' => 990001,
    'D049' => 990001, 'D009' => 990001, 'D005' => 990001, 'D149' => 990001, 'D022' => 990001, 'T003' => 990001, 'T004' => 990001,
    'T005' => 990001, 'T006' => 990001);

function limpar(\mysqli $cru): void
{
    foreach (array('T004A WHERE T004A_T004_Id', 'T004 WHERE T004_Id', 'T003A WHERE T003A_T003_Id', 'T003 WHERE T003_Id', 'T006A WHERE T006A_T006_Id',
        'T006 WHERE T006_Id', 'T005 WHERE T005_Id', 'D149 WHERE D149_Id', 'D009 WHERE D009_Id', 'D049 WHERE D049_Id', 'D001 WHERE D001_Id',
        'D005 WHERE D005_Id', 'D006 WHERE D006_Id', 'D059 WHERE D059_Id', 'D088 WHERE D088_Id', 'D024 WHERE D024_Id', 'D053 WHERE D053_C004_Id',
        'D018 WHERE D018_Id', 'C004 WHERE C004_Id', 'D022 WHERE D022_Id') as $alvo) {
        $cru->query('DELETE FROM ' . $alvo . ' = 990001');
    }
}

limpar($cru);
$fixtures = array(
    "INSERT INTO C004 (C004_Id, C004_D018_Id, C004_Percentual_PIS, C004_Percentual_COFINS, C004_Flag_Isento_ICMS, C004_Flag_Isento_IPI) VALUES (990001, 990001, 1.65, 7.6, 0, 0)",
    "INSERT INTO D018 (D018_Id, D018_UF) VALUES (990001, 'ZZ')",
    "INSERT INTO D053 (D053_D018_Id, D053_C004_Id, D053_Aliquota_ICMS_1, D053_Aliquota_ICMS_2, D053_ST_ICMS_Interno, D053_ST_ICMS_Inter_Estadual) VALUES (990001, 990001, 18, 18, 18, 12)",
    "INSERT INTO D024 (D024_Id, D024_D018_Id, D024_Inscricao_Estadual, D024_Flag_Pessoa_Fisica_Juridica, D024_Flag_Contribuinte) VALUES (990001, 990001, '123', 'J', '1')",
    "INSERT INTO D059 (D059_Id, D059_Codigo_ST) VALUES (990001, '00')",
    "INSERT INTO D088 (D088_Id, D088_Codigo_ST) VALUES (990001, '50')",
    "INSERT INTO D006 (D006_Id, D006_D059_Id, D006_D088_Id, D006_Flag_Venda_Compra_Outros, D006_Flag_Isento_ICMS, D006_Flag_Isento_PIS, D006_Flag_Isento_COFINS, D006_Situacao_Tributaria_PIS, D006_Situacao_Tributaria_COFINS, D006_Modalidade_ICMS, D006_Flag_Substituicao_Tributaria) VALUES (990001, 990001, 990001, 'V', 'N', 'N', 'N', '01', '01', 3, 'N')",
    "INSERT INTO D005 (D005_Id, D005_Classificacao_Fiscal) VALUES (990001, '84818099')",
    "INSERT INTO D001 (D001_Id, D001_D005_Id, D001_Peso_Unitario_Kg, D001_Descricao_Produto) VALUES (990001, 990001, 1.5, 'Produto de teste')",
    "INSERT INTO D049 (D049_Id, D049_D001_Id, D049_Origem_Mercadoria) VALUES (990001, 990001, '0')",
    "INSERT INTO D009 (D009_Id, D009_D049_Id, D009_C004_Id) VALUES (990001, 990001, 990001)",
    "INSERT INTO D149 (D149_Id, D149_D005_Id, D149_C004_Id, D149_Aliquota_IPI, D149_Regras_MVA) VALUES (990001, 990001, 990001, 5, 'ICM ZZ 7')",
    "INSERT INTO D022 (D022_Id, D022_Valor_Frete_Minimo) VALUES (990001, 25)",
    "INSERT INTO T003 (T003_Id, T003_C004_Id, T003_D024_Id, T003_Flag_Acp, T003_D022_Id) VALUES (990001, 990001, 990001, '1', 990001)",
    "INSERT INTO T003A (T003A_T003_Id) VALUES (990001)",
    "INSERT INTO T004 (T004_Id, T004_T003_Id, T004_Item, T004_C004_Id, T004_D009_Id, T004_D006_Id, T004_Quantidade, T004_Quantidade_Confirmada, T004_Valor_Preco_Unitario, T004_Valor_Preco_Original, T004_Valor_Preco_Tabela, T004_Valor_Total_Preco, T004_Descricao_Produto) VALUES (990001, 990001, 1, 990001, 990001, 990001, 2, 2, 100, 100, 100, 200, 'Produto de teste')",
    "INSERT INTO T005 (T005_Id, T005_C004_Id, T005_D024_Id, T005_Flag_ACP, T005_C007_Id_Embalagem) VALUES (990001, 990001, 990001, '1', 0)",
    "INSERT INTO T006 (T006_Id, T006_T005_Id, T006_Item, T006_C004_Id, T006_D009_Id, T006_D006_Id, T006_Quantidade, T006_Valor_Preco_Unitario, T006_Valor_Preco_Sem_Desconto_Unitario, T006_Valor_Preco_Original, T006_Valor_Preco_Tabela, T006_Valor_Total_Preco, T006_Descricao_Produto) VALUES (990001, 990001, 1, 990001, 990001, 990001, 3, 50, 50, 50, 50, 150, 'Produto de teste')",
);
foreach ($fixtures as $sql) {
    if ($cru->query($sql) === false) {
        limpar($cru);
        exigir(false, 'fixture: ' . $cru->error . ' | ' . $sql);
    }
}

// O código roda em modo estrito, como a produção.
$cru->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
$banco = new Mysqli($cru);
try {
    $falha = ImpostosDosItens::recalcular($banco, 'orcamento', '990001', array('precopadraoVendaProduto' => 'liquido'));
    exigir($falha === null, 'orçamento recalculado: ' . (string) $falha);
    $item = $banco->consultar('SELECT * FROM T004 LEFT JOIN T004A ON T004A_T004_Id = T004_Id WHERE T004_Id = 990001')[0] ?? array();
    exigir((float) $item['T004_Aliquota_ICMS'] === 7.0, 'ICMS pela regra da NCM: ' . $item['T004_Aliquota_ICMS']);
    exigir((float) $item['T004_Aliquota_IPI'] === 5.0 && $item['T004_Classificacao_Fiscal'] === '84818099', 'IPI e NCM gravados');
    exigir($item['T004_Flag_Situacao_Tributaria'] === '000' && (float) $item['T004_Aliquota_PIS'] === 1.65, 'CST e PIS');
    exigir(isset($item['T004A_Id']) && $item['T004A_Id'] !== null, 'linha T004A criada');
    exigir((float) $item['T004_Valor_IPI'] === 10.0, 'a rotina do banco totalizou o IPI: ' . $item['T004_Valor_IPI']);
    $doc = $banco->consultar('SELECT T003_Valor_Total, T003_D006_Id, T003_Valor_Frete_Calculado FROM T003 WHERE T003_Id = 990001')[0] ?? array();
    exigir((float) $doc['T003_Valor_Total'] === 210.0, 'total do orçamento com IPI: ' . $doc['T003_Valor_Total']);
    exigir((int) $doc['T003_D006_Id'] === 990001 && (float) $doc['T003_Valor_Frete_Calculado'] === 25.0, 'CFOP e frete calculado no cabeçalho');

    $falha = ImpostosDosItens::recalcular($banco, 'pedido', '990001', array('calcularVolumePedido' => 'S'));
    exigir($falha === null, 'pedido recalculado: ' . (string) $falha);
    $item = $banco->consultar('SELECT * FROM T006 LEFT JOIN T006A ON T006A_T006_Id = T006_Id WHERE T006_Id = 990001')[0] ?? array();
    exigir((float) $item['T006_Aliquota_ICMS'] === 7.0 && (float) $item['T006_Valor_IPI'] === 7.5, 'pedido: ICMS e IPI');
    $doc = $banco->consultar('SELECT T005_Valor_Total, T005_Aliquota_ICMS FROM T005 WHERE T005_Id = 990001')[0] ?? array();
    exigir((float) $doc['T005_Valor_Total'] === 157.5 && (float) $doc['T005_Aliquota_ICMS'] === 7.0, 'pedido totalizado: ' . $doc['T005_Valor_Total']);

    exigir(ImpostosDosItens::recalcular($banco, 'orcamento', '999999999') === ImpostosDosItens::SEM_DOCUMENTO, 'documento que não existe');
} finally {
    $cru->query("SET SESSION sql_mode = ''");
    limpar($cru);
}
echo "ok\n";
