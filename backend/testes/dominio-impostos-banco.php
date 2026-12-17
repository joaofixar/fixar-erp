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
use Fx\Dominio\Vendas\AlcadaDoDocumento;
use Fx\Framework\Contexto;
use Fx\Prog\Ven\Crm\Liberacao;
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
        'D018 WHERE D018_Id', 'C004 WHERE C004_Id', 'D137 WHERE D137_Id', 'D022 WHERE D022_Id', 'T089 WHERE T089_T003_Id', 'T090 WHERE T090_T005_Id',
        'T005A WHERE T005A_T005_Id', 'T008 WHERE T008_Id', 'T007 WHERE T007_Id', 'D027 WHERE D027_Id', 'T185 WHERE T185_T006_Id', 'T178 WHERE T178_T005_Id', 'C007 WHERE C007_Id', "T178 WHERE T178_Observacao = 'T003:990001' AND 990001") as $alvo) {
        $cru->query('DELETE FROM ' . $alvo . ' = 990001');
    }
}

limpar($cru);
$fixtures = array(
    "INSERT INTO C004 (C004_Id, C004_D018_Id, C004_Percentual_PIS, C004_Percentual_COFINS, C004_Flag_Isento_ICMS, C004_Flag_Isento_IPI) VALUES (990001, 990001, 1.65, 7.6, 0, 0)",
    "INSERT INTO D018 (D018_Id, D018_UF) VALUES (990001, 'ZZ')",
    "INSERT INTO D053 (D053_D018_Id, D053_C004_Id, D053_Aliquota_ICMS_1, D053_Aliquota_ICMS_2, D053_ST_ICMS_Interno, D053_ST_ICMS_Inter_Estadual) VALUES (990001, 990001, 18, 18, 18, 12)",
    "INSERT INTO D024 (D024_Id, D024_D018_Id, D024_Inscricao_Estadual, D024_Flag_Pessoa_Fisica_Juridica, D024_Flag_Contribuinte, D024_D030_Id) VALUES (990001, 990001, '123', 'J', '1', 1)",
    "INSERT INTO D059 (D059_Id, D059_Codigo_ST) VALUES (990001, '00')",
    "INSERT INTO D088 (D088_Id, D088_Codigo_ST) VALUES (990001, '50')",
    "INSERT INTO D006 (D006_Id, D006_D059_Id, D006_D088_Id, D006_Flag_Venda_Compra_Outros, D006_Flag_Isento_ICMS, D006_Flag_Isento_PIS, D006_Flag_Isento_COFINS, D006_Situacao_Tributaria_PIS, D006_Situacao_Tributaria_COFINS, D006_Modalidade_ICMS, D006_Flag_Substituicao_Tributaria, D006_Flag_Gera_Contas) VALUES (990001, 990001, 990001, 'V', 'N', 'N', 'N', '01', '01', 3, 'N', 'R')",
    "INSERT INTO D005 (D005_Id, D005_Classificacao_Fiscal) VALUES (990001, '84818099')",
    "INSERT INTO D001 (D001_Id, D001_D005_Id, D001_Peso_Unitario_Kg, D001_Descricao_Produto) VALUES (990001, 990001, 1.5, 'Produto de teste')",
    "INSERT INTO D049 (D049_Id, D049_D001_Id, D049_Origem_Mercadoria) VALUES (990001, 990001, '0')",
    "INSERT INTO D009 (D009_Id, D009_D049_Id, D009_C004_Id) VALUES (990001, 990001, 990001)",
    "INSERT INTO D149 (D149_Id, D149_D005_Id, D149_C004_Id, D149_Aliquota_IPI, D149_Regras_MVA) VALUES (990001, 990001, 990001, 5, 'ICM ZZ 7')",
    "INSERT INTO D022 (D022_Id, D022_Valor_Frete_Minimo) VALUES (990001, 25)",
    "INSERT INTO T003 (T003_Id, T003_C004_Id, T003_D024_Id, T003_Flag_Acp, T003_D022_Id) VALUES (990001, 990001, 990001, '1', 990001)",
    "INSERT INTO T003A (T003A_T003_Id) VALUES (990001)",
    "INSERT INTO T004 (T004_Id, T004_T003_Id, T004_Item, T004_C004_Id, T004_D009_Id, T004_D006_Id, T004_Quantidade, T004_Quantidade_Confirmada, T004_Valor_Preco_Unitario, T004_Valor_Preco_Original, T004_Valor_Preco_Tabela, T004_Valor_Total_Preco, T004_Descricao_Produto) VALUES (990001, 990001, 1, 990001, 990001, 990001, 2, 2, 100, 100, 100, 200, 'Produto de teste')",
    "INSERT INTO T005 (T005_Id, T005_C004_Id, T005_D024_Id, T005_Flag_ACP, T005_C007_Id_Embalagem, T005_D022_Id, T005_Data_Entrega, T005_Ordem_Compra, T005_Data_Emissao, T005_D006_Id) VALUES (990001, 990001, 990001, '1', 0, 990001, CURDATE(), 'OC1', CURDATE(), 990001)",
    "INSERT INTO C007 (C007_Id, C007_Flag_Vendedor) VALUES (990001, 'V')",
    "INSERT INTO T005A (T005A_T005_Id, T005A_Flag_Ratear_Frete_Custo) VALUES (990001, 'N')",
    "INSERT INTO T089 (T089_T003_Id, T089_Numero_Parcela, T089_Prazos_Dias, T089_Valor_Parcela) VALUES (990001, 1, 28, 105), (990001, 2, 56, 105)",
    "INSERT INTO T090 (T090_T005_Id, T090_Numero_Parcela, T090_Prazos_Dias, T090_Valor_Parcela, T090_D027_Id) VALUES (990001, 1, 30, 157.5, 990001)",
    "INSERT INTO D027 (D027_Id, D027_Portador) VALUES (990001, 'BOLETO')",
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

    // A alçada (Fx\Dominio\Vendas): dentro, fora pelo desconto, aprovar e o aprovado que continua.
    $config = array('usarAlcada' => 'S', 'obrigatorioGerarParcelaOrcamento' => 'S', 'precopadraoVendaProduto' => 'liquido',
        'alcadaVenda_valorInicial01' => '0.01', 'alcadaVenda_valorFinal01' => '5000.00', 'alcadaVenda_qtdeParcelas01' => '4', 'alcadaVenda_prazoMedio01' => '120',
        'alcadaVendaSupervisor_descontoMinimoSupervisor' => '34.00', 'alcadaVendaSupervisor_descontoMaximoSupervisor' => '38.50');
    $r = AlcadaDoDocumento::conferir($banco, 'orcamento', '990001', 990001, $config);
    exigir(is_array($r) && !$r['fora'] && $r['status'] === '0', 'orcamento dentro: ' . json_encode($r));
    $cru->query('UPDATE T003 SET T003_Valor_Desconto_Manual = 80 WHERE T003_Id = 990001');
    $r = AlcadaDoDocumento::conferir($banco, 'orcamento', '990001', 990001, $config);
    exigir(is_array($r) && $r['fora'] && $r['motivos'] === array('O desconto de 40,00% passa de 38,50%.'), 'desconto de 40%: ' . json_encode($r));
    $doc = $banco->consultar('SELECT T003_Flag_Status_Liberacao, T003_Flag_Alcada, T003_Motivo_Pedido_Liberacao FROM T003 WHERE T003_Id = 990001')[0] ?? array();
    exigir($doc['T003_Flag_Status_Liberacao'] === '4' && $doc['T003_Flag_Alcada'] === 'D' && str_contains((string) $doc['T003_Motivo_Pedido_Liberacao'], 'Motivo caiu'), 'gravou o 4: ' . json_encode($doc));
    exigir(AlcadaDoDocumento::aprovar($banco, 'orcamento', '990001', 990001, 'liquido') === null, 'aprovou o orcamento');
    $doc = $banco->consultar('SELECT T003_Flag_Status_Liberacao, T003_Flag_Status_Orcamento, T003_Liberou_Alcada_Desconto, T003_Liberou_Alcada_Prazo_Medio, T003_Liberou_Parcelas_Pagamento FROM T003 WHERE T003_Id = 990001')[0] ?? array();
    exigir($doc['T003_Flag_Status_Liberacao'] === '2' && $doc['T003_Flag_Status_Orcamento'] === 'A' && (float) $doc['T003_Liberou_Alcada_Desconto'] === 40.0 && (float) $doc['T003_Liberou_Alcada_Prazo_Medio'] === 42.0, 'gravou o aprovado: ' . json_encode($doc));
    exigir(count($banco->consultar("SELECT 1 FROM T178 WHERE T178_Observacao = 'T003:990001'")) === 1, 'historico da aprovacao');
    $r = AlcadaDoDocumento::conferir($banco, 'orcamento', '990001', 990001, $config);
    exigir(is_array($r) && !$r['fora'] && $r['status'] === null, 'aprovado continua aprovado: ' . json_encode($r));

    $r = AlcadaDoDocumento::conferir($banco, 'pedido', '990001', 990001, $config);
    exigir(is_array($r) && !$r['fora'] && $r['status'] === '0', 'pedido dentro: ' . json_encode($r));
    exigir(AlcadaDoDocumento::aprovar($banco, 'pedido', '990001', 990001, 'liquido') === null, 'aprovou o pedido');
    $doc = $banco->consultar('SELECT T005_Flag_Status, T005_Nome_Status, T005_Flag_Status_Liberacao, T005_Liberou_Portador_Pagamento FROM T005 WHERE T005_Id = 990001')[0] ?? array();
    exigir($doc['T005_Flag_Status'] === '14' && $doc['T005_Flag_Status_Liberacao'] === '2', 'pedido aprovado: ' . json_encode($doc));

    // Liberar para Expedição (Fx\Prog\Ven\Crm\Liberacao): pergunta, e com restrição de crédito vai ao Financeiro.
    $cru->query("UPDATE T006 SET T006_Flag_Origem_Produto = '0', T006_D005_Id = 990001 WHERE T006_Id = 990001");
    $configLiberar = $config + array('usarControleCredito' => 'S', 'usarOrdemCompra' => 'S', 'usarTransportadoraPedido' => 'S',
        'obrigatorioDataEntregaPedido' => 'S', 'permissaoFaturarSemPreco' => 'N', 'permitirFaturarSemEstoque' => 'S');
    $contexto = new Contexto(banco: $banco, empresa: 990001, usuario: 990001, configuracoes: $configLiberar, permissoes: array(14));
    $r = Liberacao::liberar($contexto, array('chave' => '990001'));
    exigir(($r['confirmar'] ?? '') === 'Liberar o pedido 990001 para a expedição?', 'pergunta antes: ' . json_encode($r));
    $r = Liberacao::liberar($contexto, array('chave' => '990001', 'confirmado' => 'S'));
    $doc = $banco->consultar('SELECT T005_Flag_Status, T005_Motivo_Pedido_Liberacao FROM T005 WHERE T005_Id = 990001')[0] ?? array();
    exigir(($r['ok'] ?? false) === true && $doc['T005_Flag_Status'] === '6' && str_contains((string) $doc['T005_Motivo_Pedido_Liberacao'], 'limite de crédito insuficiente'), 'sem limite vai ao financeiro: ' . json_encode($r) . json_encode($doc));
    $hist = array_column($banco->consultar('SELECT T178_Descricao FROM T178 WHERE T178_T005_Id = 990001 ORDER BY T178_Id'), 'T178_Descricao');
    exigir(in_array('Liberou para expedição', $hist, true) && count(array_filter($hist, static fn ($h) => str_starts_with($h, 'Enviado para análise de crédito: cliente possui limite'))) === 1, 'historico: ' . json_encode($hist));

    // Sem controle de crédito: direto à Separação, com a T185 quando há locação.
    $cru->query("UPDATE T005 SET T005_Flag_Status = '0' WHERE T005_Id = 990001");
    $contexto = new Contexto(banco: $banco, empresa: 990001, usuario: 990001, configuracoes: array('usarControleCredito' => 'N') + $configLiberar, permissoes: array(14));
    $r = Liberacao::liberar($contexto, array('chave' => '990001', 'confirmado' => 'S'));
    $doc = $banco->consultar('SELECT T005_Flag_Status, T005_Nome_Status FROM T005 WHERE T005_Id = 990001')[0] ?? array();
    exigir(($r['ok'] ?? false) === true && $doc['T005_Flag_Status'] === '2', 'liberado vai a separacao: ' . json_encode($r) . json_encode($doc));
    $r = Liberacao::liberar($contexto, array('chave' => '990001', 'confirmado' => 'S'));
    exigir(($r['geral'] ?? '') === Liberacao::NAO_LIBERAVEL, 'nao libera de novo');

    // Faltou a ordem de compra: recusa sem gravar.
    $cru->query("UPDATE T005 SET T005_Flag_Status = '0', T005_Ordem_Compra = '' WHERE T005_Id = 990001");
    $r = Liberacao::liberar($contexto, array('chave' => '990001', 'confirmado' => 'S'));
    exigir(($r['geral'] ?? '') === 'Preencha a ordem de compra no cabeçalho do pedido.', 'ordem de compra: ' . json_encode($r));
    // Simulador fiscal (fase 0 do motor, ADR 0068): o mesmo cálculo, sem gravar, com a trilha.
    $antes = $banco->consultar('SELECT COUNT(*) AS n FROM T004')[0]['n'] ?? '';
    $r = \Fx\Prog\Fis\Simulador\Simulacao::simular($contexto, array('cliente' => '990001', 'produto' => '990001', 'cfop' => '990001', 'documento' => '6', 'valor' => '1000,00'));
    exigir(!isset($r['erro']), 'simular: ' . json_encode($r));
    $porImposto = array_column($r['linhas'], null, 'imposto');
    exigir(($porImposto['ICMS']['aliquota'] ?? '') === '7,00%' && ($porImposto['ICMS']['valor'] ?? '') === '70,00', 'icms simulado: ' . json_encode($porImposto['ICMS'] ?? null));
    exigir(str_contains(implode(' | ', $porImposto['ICMS']['porque']), 'D149_Regras_MVA'), 'trilha do icms explica a troca pela regra da NCM: ' . json_encode($porImposto['ICMS']['porque']));
    exigir(str_contains(implode(' | ', $porImposto['CFOP']['porque']), 'escolhido na simulação'), 'trilha da cfop: ' . json_encode($porImposto['CFOP']['porque']));
    exigir(($porImposto['IPI']['aliquota'] ?? '') === '5,00%', 'ipi simulado da D149: ' . json_encode($porImposto['IPI'] ?? null));
    exigir(($banco->consultar('SELECT COUNT(*) AS n FROM T004')[0]['n'] ?? '') === $antes, 'simular não grava');
    // Consumidor final: a CFOP manda somar o IPI na base do ICMS (1000 + 5% de IPI, a 7%).
    $cru->query("UPDATE D006 SET D006_Flag_Somar_IPI_Base_ICMS = 'S' WHERE D006_Id = 990001");
    $r = \Fx\Prog\Fis\Simulador\Simulacao::simular($contexto, array('cliente' => '990001', 'produto' => '990001', 'cfop' => '990001', 'valor' => '1000,00'));
    $icms = array_column($r['linhas'], null, 'imposto')['ICMS'];
    exigir($icms['base'] === '1.050,00' && $icms['valor'] === '73,50' && str_contains(implode(' | ', $icms['porque']), 'D006_Flag_Somar_IPI_Base_ICMS'), 'ipi na base: ' . json_encode($icms));
    $cru->query("UPDATE D006 SET D006_Flag_Somar_IPI_Base_ICMS = 'N' WHERE D006_Id = 990001");
    $cru->query("UPDATE D024 SET D024_Flag_Revenda_Consumidor = 'C' WHERE D024_Id = 990001");
    $r = \Fx\Prog\Fis\Simulador\Simulacao::simular($contexto, array('cliente' => '990001', 'produto' => '990001', 'cfop' => '990001', 'valor' => '1000,00'));
    $icms = array_column($r['linhas'], null, 'imposto')['ICMS'];
    exigir($icms['valor'] === '73,50' && str_contains(implode(' | ', $icms['porque']), 'consumo'), 'ipi na base pelo cliente de consumo: ' . json_encode($icms));
    $cru->query("UPDATE D024 SET D024_Flag_Revenda_Consumidor = NULL WHERE D024_Id = 990001");
    // Cenário de ouro no formato do modelo.json: bate quando a nota diz o mesmo, e aponta a diferença.
    $cenario = array('entrada' => array('cliente' => 990001, 'produto' => 990001, 'cfop' => 990001, 'valor' => '1000,00'),
        'esperado' => array('ICMS' => array('cst' => '000', 'aliquota' => '7', 'valor' => '70,00'), 'IPI' => array('aliquota' => '5,00%')));
    exigir(\Fx\Prog\Fis\Simulador\Simulacao::conferir($contexto, $cenario) === array(), 'cenario de ouro bate');
    $cenario['esperado']['ICMS']['aliquota'] = '18,00%';
    $dif = \Fx\Prog\Fis\Simulador\Simulacao::conferir($contexto, $cenario);
    exigir(count($dif) === 1 && str_starts_with((string) $dif[0], 'ICMS aliquota: nota 18,00%, cálculo 7,00%'), 'diferenca apontada: ' . json_encode($dif));
    // Cenário tirado do XML: empresa, cliente e produto vêm pelo documento e pelo cProd.
    $cru->query("UPDATE C004 SET C004_Cnpj = '99.000.111/0001-91' WHERE C004_Id = 990001");
    $cru->query("UPDATE D024 SET D024_Cnpj = '99.000.222/0001-72', D024_Flag_Cliente = 'S', D024_Flag_Ativo = 'S' WHERE D024_Id = 990001");
    $cru->query("UPDATE D001 SET D001_Codigo_Produto = 'ZZ990001' WHERE D001_Id = 990001");
    $resolvida = \Fx\Prog\Fis\Simulador\Simulacao::resolver($banco, array('emitente' => '99000111000191', 'documento_cliente' => '99000222000172', 'codigo_produto' => 'ZZ990001'));
    exigir(is_array($resolvida) && $resolvida['empresa'] === '990001' && $resolvida['cliente'] === '990001' && $resolvida['produto'] === '990001', 'resolver pelos documentos: ' . json_encode($resolvida));
    $cru->query("UPDATE D024 SET D024_Cpf = '123.456.789-09' WHERE D024_Id = 990001");
    $porCpf = \Fx\Prog\Fis\Simulador\Simulacao::resolver($banco, array('emitente' => '99000111000191', 'documento_cliente' => 'sha256:' . hash('sha256', '12345678909')));
    exigir(is_array($porCpf) && $porCpf['cliente'] === '990001', 'cpf pelo hash: ' . json_encode($porCpf));
    // Com --cfop-da-nota: o D006 que o item gravou na T008, pela chave de acesso e pelo cProd.
    $cru->query("SET SESSION sql_mode = ''");
    $cru->query("INSERT INTO T007 (T007_Id, T007_Chave_Acesso_Nfe) VALUES (990001, '41990001')");
    $cru->query("INSERT INTO T008 (T008_Id, T008_T007_Id, T008_D009_Id, T008_D006_Id, T008_Flag_Destino_Produto) VALUES (990001, 990001, 990001, 990001, '3')");
    $cru->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    $daNota = \Fx\Prog\Fis\Simulador\Simulacao::resolver($banco, array('empresa' => '990001', 'cliente' => '990001', 'produto' => '990001', 'chave' => '41990001', 'codigo_produto' => 'ZZ990001'), true);
    exigir(is_array($daNota) && $daNota['cfop'] === '990001', 'cfop da nota: ' . json_encode($daNota));
    exigir(is_string(\Fx\Prog\Fis\Simulador\Simulacao::resolver($banco, array('chave' => '41000000', 'codigo_produto' => 'ZZ990001'), true)), 'nota fora da base');
    $semOpcao = \Fx\Prog\Fis\Simulador\Simulacao::resolver($banco, array('empresa' => '990001', 'cliente' => '990001', 'produto' => '990001', 'chave' => '41990001', 'codigo_produto' => 'ZZ990001'));
    exigir(is_array($semOpcao) && ($semOpcao['destino'] ?? '') === '3' && !isset($semOpcao['cfop']), 'destino do item da nota, cfop pelas regras: ' . json_encode($semOpcao));
    exigir(is_string(\Fx\Prog\Fis\Simulador\Simulacao::resolver($banco, array('chave' => '41000000', 'codigo_produto' => 'ZZ990001'))), 'nota fora da base: sem o destino do vendedor, pula');
    exigir(\Fx\Prog\Fis\Simulador\Simulacao::resolver($banco, array('emitente' => '99000111000191', 'documento_cliente' => '11111111000111')) === 'cliente 11111111000111 não está na D024', 'cliente fora da base');
    // IPI do produto nacional comprado: a D009_IPI_3 do repositório dá o IPI da NCM mesmo com
    // zerarIPIProdutoNaoProduzido = 'S', como o Hardness em produção (decisão do Jhon, 17/12/2026).
    $rotina = (string) file_get_contents(dirname(__DIR__, 2) . '/src/hardness3/scripts/sql/D009_IPI_3.sql');
    $rotina = (string) preg_replace('/^\s*CREATE\s+FUNCTION/', 'CREATE OR REPLACE FUNCTION', $rotina, 1);
    exigir($cru->query(rtrim(trim($rotina), ';')) === true, 'recriar D009_IPI_3: ' . $cru->error);
    $cru->query("DELETE FROM C031 WHERE C031_C004_Id = 990001");
    exigir($cru->query("INSERT INTO C031 (C031_C004_Id, C031_Campo, C031_Valor_Padrao, C031_Valor) VALUES (990001, 'zerarIPIProdutoNaoProduzido', 'N', 'S')") === true, 'C031: ' . $cru->error);
    exigir($cru->query("UPDATE D001 SET D001_Flag_Tipo = 'COMPRADO' WHERE D001_Id = 990001") === true, 'D001: ' . $cru->error);
    $ipi = $cru->query('SELECT D009_IPI_3(990001, 990001, 990001, 990001, 1, 1) AS a')->fetch_assoc();
    $cru->query("DELETE FROM C031 WHERE C031_C004_Id = 990001");
    exigir((float) ($ipi['a'] ?? 0) === 5.0, 'IPI do nacional comprado: ' . json_encode($ipi));
    // Sem CFOP, as regras (D137) recebem o destino padrão do cliente, como no orçamento.
    exigir($cru->query("INSERT INTO D137 (D137_Id, D137_D006_Id, D137_C004_Id, D137_Empresas, D137_Flag_Revenda_Consumidor, D137_Flag_Destino_Produto, D137_Flag_Inativar) VALUES (990001, 990001, 990001, '', '', '2', 'N')") === true, 'D137: ' . $cru->error);
    $cru->query("UPDATE D006 SET D006_Flag_Inativo = 'N' WHERE D006_Id = 990001");
    $cru->query("UPDATE D024 SET D024_Flag_Destino_Produto = '2' WHERE D024_Id = 990001");
    $r = \Fx\Prog\Fis\Simulador\Simulacao::simular($contexto, array('cliente' => '990001', 'produto' => '990001', 'valor' => '1000,00'));
    exigir(($r['cfop'] ?? '') === '990001' && str_contains((string) json_encode($r, JSON_UNESCAPED_UNICODE), 'padrão do cliente'), 'regra pelo destino do cliente: ' . json_encode($r['erro'] ?? $r['cfop'] ?? null));
    $r = \Fx\Prog\Fis\Simulador\Simulacao::simular($contexto, array('cliente' => '990001', 'produto' => '990001', 'destino' => '3'));
    exigir(isset($r['erro']), 'destino escolhido que nenhuma regra aceita: ' . json_encode($r['cfop'] ?? null));
    $r = \Fx\Prog\Fis\Simulador\Simulacao::simular($contexto, array('cliente' => '990001'));
    exigir(($r['erro'] ?? '') === 'Escolha o cliente e o produto.', 'sem produto: ' . json_encode($r));
} finally {
    $cru->query("SET SESSION sql_mode = ''");
    limpar($cru);
}
echo "ok\n";
