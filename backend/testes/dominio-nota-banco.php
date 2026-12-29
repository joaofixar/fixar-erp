<?php

// A NF-e gerada no framework (Fx\Dominio\Fiscal\GeracaoDaNota, ADR 0044) contra um MariaDB de
// verdade, com as rotinas de totalização do Hardness: cabeçalho e itens da nota, parcelas,
// histórico de estoque, títulos a receber, número na C004 e o pedido em Aguardando coleta.
// Só roda com FX_BANCO_TESTE apontando para o socket de uma base de teste (descartável).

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

use Fx\Dominio\Fiscal\GeracaoDaNota;
use Fx\Dominio\Fiscal\ImpostosDosItens;
use Fx\Dominio\Fiscal\Nfe\Autorizacao;
use Fx\Dominio\Fiscal\Nfe\PortaDaSefaz;
use Fx\Dominio\Fiscal\Nfe\ResponsavelTecnico;
use Fx\Dominio\Fiscal\Nfe\Sefaz;
use Fx\Dominio\Fiscal\Nfe\XmlDaNota;
use Fx\Dominio\Vendas\CodigoDoCliente;
use Fx\Dominio\Vendas\Pdf;
use Fx\Framework\Banco\Mysqli;

$cru = new \mysqli('localhost', (string) (getenv('FX_BANCO_USUARIO') ?: 'root'), (string) getenv('FX_BANCO_SENHA'), (string) (getenv('FX_BANCO_NOME') ?: 'fixar'), 0, $socket);
$cru->set_charset('latin1');
$cru->query("SET SESSION sql_mode = ''");

function limparNota(\mysqli $cru): void
{
    $notas = $cru->query('SELECT T007_Id FROM T007 WHERE T007_C004_Id = 990002');
    foreach ($notas ? $notas->fetch_all(MYSQLI_ASSOC) : array() as $n) {
        $id = (int) $n['T007_Id'];
        foreach (array('T008A WHERE T008A_T008_Id IN (SELECT T008_Id FROM T008 WHERE T008_T007_Id = %d)', 'T290 WHERE T290_T008_Id IN (SELECT T008_Id FROM T008 WHERE T008_T007_Id = %d)',
            'T020 WHERE T020_T002_Id IN (SELECT T002_Id FROM T002 WHERE T002_T007_Id = %d)', 'T002 WHERE T002_T007_Id = %d', 'T015 WHERE T015_T007_Id = %d', 'T001 WHERE T001_T007_Id = %d',
            'T008 WHERE T008_T007_Id = %d', 'T118 WHERE T118_T007_Id = %d', 'T007A WHERE T007A_T007_Id = %d', 'T007 WHERE T007_Id = %d') as $alvo) {
            $cru->query('DELETE FROM ' . sprintf($alvo, $id));
        }
    }
    foreach (array('T001 WHERE T001_D009_Id', 'T238 WHERE T238_T005_Id', 'T066 WHERE T066_Id', 'D004 WHERE D004_Id', 'T006A WHERE T006A_T006_Id', 'T006 WHERE T006_Id', 'T005A WHERE T005A_T005_Id',
        'T090 WHERE T090_T005_Id', 'T178 WHERE T178_T005_Id', 'D085 WHERE D085_T005_Id', 'T005 WHERE T005_Id', 'D149 WHERE D149_Id', 'D009A WHERE D009A_D009_Id', 'D009 WHERE D009_Id',
        'D049 WHERE D049_Id', 'D001 WHERE D001_Id', 'D005 WHERE D005_Id', 'D037 WHERE D037_Id', 'D006 WHERE D006_Id', 'D059 WHERE D059_Id', 'D088 WHERE D088_Id', 'D014 WHERE D014_Id',
        'D083 WHERE D083_D024_Id', 'D024 WHERE D024_Id', 'D053 WHERE D053_C004_Id', 'D020 WHERE D020_Id', 'D030 WHERE D030_Id', 'D018 WHERE D018_Id', 'C020 WHERE C020_C004_Id',
        'C004 WHERE C004_Id', 'D022 WHERE D022_Id', 'D027 WHERE D027_Id', 'C007 WHERE C007_Id') as $alvo) {
        $cru->query('DELETE FROM ' . $alvo . ' = 990002');
    }
}

limparNota($cru);
$base = (string) ($cru->query('SELECT DATABASE() AS b')->fetch_assoc()['b'] ?? '');
$fixtures = array(
    "INSERT INTO C004 (C004_Id, C004_D018_Id, C004_D020_Id, C004_Nome_Empresa, C004_Logradouro, C004_Numero, C004_Bairro, C004_Cep, C004_Inscricao_Estadual, C004_Codigo_Regime_Tributario, C004_Flag_Tipo_Preenchimento_Reforma_Tributaria, C004_Cnpj, C004_Banco_Dados, C004_Ambiente_NFe, C004_Ultimo_Numero_Nota_Fiscal_Eletronica, C004_Ultimo_Numero_Serie_NFE, C004_Percentual_PIS, C004_Percentual_COFINS) VALUES (990002, 990002, 990002, 'EMPRESA TESTE LTDA', 'RUA B', '20', 'CENTRO', '01001-000', '123.456.789.110', 3, '1', '11.222.333/0001-81', '" . $base . "', 2, '0', '1', 1.65, 7.6)",
    "INSERT INTO C020 (C020_C004_Id, C020_NFe_Habilitada, C020_Pre_Pedido_Vendedor_Obrigatorio, C020_Casas_Decimais_Quantidade) VALUES (990002, 'S', 'N', 2)",
    "INSERT INTO D018 (D018_Id, D018_UF, D018_Codigo_IBGE) VALUES (990002, 'SP', 35)",
    "INSERT INTO D030 (D030_Id, D030_Nome_Pais, D030_Codigo_Pais) VALUES (990002, 'BRASIL', '1058')",
    "INSERT INTO D020 (D020_Id, D020_D018_Id, D020_Nome_Cidade, D020_UF, D020_Codigo_IBGE) VALUES (990002, 990002, 'SAO PAULO', 'SP', '3550308')",
    "INSERT INTO D053 (D053_D018_Id, D053_C004_Id, D053_Aliquota_ICMS_1, D053_Aliquota_ICMS_2, D053_ST_ICMS_Interno, D053_ST_ICMS_Inter_Estadual) VALUES (990002, 990002, 18, 18, 18, 12)",
    "INSERT INTO D024 (D024_Id, D024_D018_Id, D024_D020_Id, D024_D030_Id, D024_Nome_Empresa, D024_Cnpj, D024_Cep, D024_Endereco, D024_Numero, D024_Bairro, D024_Inscricao_Estadual, D024_Flag_Pessoa_Fisica_Juridica, D024_Flag_Contribuinte) VALUES (990002, 990002, 990002, 990002, 'CLIENTE TESTE', '44.555.666/0001-00', '01000-000', 'RUA A', '10', 'CENTRO', '123456789', 'J', '2')",
    "INSERT INTO D014 (D014_Id, D014_Conta) VALUES (990002, 'VENDAS')",
    "INSERT INTO D059 (D059_Id, D059_Codigo_ST) VALUES (990002, '00')",
    // O XML escolhe o grupo do ICMS pelo D059_Id padrão do Hardness (1 = 00).
    "INSERT IGNORE INTO D059 (D059_Id, D059_Codigo_ST) VALUES (1, '00')",
    "INSERT INTO D088 (D088_Id, D088_Codigo_ST) VALUES (990002, '50')",
    "INSERT INTO D006 (D006_Id, D006_D059_Id, D006_D088_Id, D006_D014_Id, D006_Codigo_CFOP, D006_Flag_Entrada_Saida, D006_Flag_Venda_Compra_Outros, D006_Flag_Estoque, D006_Flag_Gera_Contas, D006_Flag_MMF, D006_Flag_Atualiza_Custo, D006_Flag_Isento_ICMS, D006_Flag_Isento_PIS, D006_Flag_Isento_COFINS, D006_Situacao_Tributaria_PIS, D006_Situacao_Tributaria_COFINS, D006_Modalidade_ICMS, D006_Flag_Substituicao_Tributaria, D006_Observacao, D006_Descricao, D006_Situacao_Tributaria_CBS_IBS, D006_Classificacao_Tributaria_CBS_IBS) VALUES (990002, 1, 990002, 990002, 5.102, 'S', 'V', 'D', 'R', 'N', 'N', 'N', 'N', 'N', '01', '01', 3, 'N', 'Nota [NUMERO_NOTA_FISCAL]', 'VENDA DE PRODUCAO DO ESTABELECIMENTO', '000', '000001')",
    "INSERT INTO D037 (D037_Id, D037_Unidade) VALUES (990002, 'PC')",
    "INSERT INTO D005 (D005_Id, D005_Classificacao_Fiscal) VALUES (990002, '84818099')",
    "INSERT INTO D001 (D001_Id, D001_D005_Id, D001_Peso_Unitario_Kg, D001_Descricao_Produto) VALUES (990002, 990002, 1.5, 'Produto de teste')",
    "INSERT INTO D049 (D049_Id, D049_D001_Id, D049_Origem_Mercadoria) VALUES (990002, 990002, '0')",
    "INSERT INTO D009 (D009_Id, D009_D049_Id, D009_C004_Id, D009_Quantidade_Estoque) VALUES (990002, 990002, 990002, 10)",
    "INSERT INTO D149 (D149_Id, D149_D005_Id, D149_C004_Id, D149_Aliquota_IPI) VALUES (990002, 990002, 990002, 5)",
    "INSERT INTO D004 (D004_Id, D004_C004_Id, D004_Local) VALUES (990002, 990002, 'A1')",
    "INSERT INTO T066 (T066_Id, T066_D004_Id, T066_D009_Id, T066_Quantidade_Estoque, T066_Quantidade_Estoque_Real, T066_Quantidade_Estoque_Liquido) VALUES (990002, 990002, 990002, 10, 10, 10)",
    "INSERT INTO T001 (T001_D009_Id, T001_T066_Id, T001_D004_Id, T001_C004_Id, T001_Codigo_Produto, T001_Data_Lancamento, T001_Descricao_Operacao, T001_Quantidade, T001_Flag_Operacao) VALUES (990002, 990002, 990002, 990002, 'TESTE1', CURDATE() - INTERVAL 1 DAY, 'ENTRADA TESTE', 10, 'E')",
    "INSERT INTO D022 (D022_Id, D022_Nome_Empresa, D022_D018_Id) VALUES (990002, 'TRANSP TESTE', 990002)",
    "INSERT INTO D027 (D027_Id, D027_Portador) VALUES (990002, 'BOLETO')",
    "INSERT INTO C007 (C007_Id, C007_Flag_Vendedor) VALUES (990002, 'V')",
    "INSERT INTO T005 (T005_Id, T005_C004_Id, T005_D024_Id, T005_Flag_ACP, T005_Flag_Status, T005_C007_Id_Embalagem, T005_C007_Id_Vendedor_Interno, T005_D022_Id, T005_Flag_Frete, T005_Data_Emissao, T005_D006_Id, T005_Numero_Parcelas, T005_Numero_Dias, T005_Pgto_Primeiro_Vcto_Tipo, T005_Ordem_Compra, T005_Peso_Bruto, T005_Peso_Liquido, T005_Quantidade_Volumes, T005_Observacao_Nota_Fiscal) VALUES (990002, 990002, 990002, '6', '3', 0, 990002, 990002, '0', CURDATE(), 990002, 1, 30, 'DIAS', 'OC9', 4.5, 4.5, 1, 'Observacao do pedido')",
    "INSERT INTO T005A (T005A_T005_Id, T005A_Flag_Ratear_Frete_Custo) VALUES (990002, 'N')",
    "INSERT INTO T006 (T006_Id, T006_D037_Id, T006_T005_Id, T006_Item, T006_C004_Id, T006_D009_Id, T006_D006_Id, T006_D005_Id, T006_T066_Id, T006_Quantidade, T006_Valor_Preco_Unitario, T006_Valor_Preco_Sem_Desconto_Unitario, T006_Valor_Preco_Original, T006_Valor_Preco_Tabela, T006_Valor_Total_Preco, T006_Codigo_Produto, T006_Descricao_Produto, T006_Flag_Origem_Produto, T006_Numero_Pedido_Compra) VALUES (990002, 990002, 990002, 1, 990002, 990002, 990002, 990002, 990002, 3, 50, 50, 50, 50, 150, 'TESTE1', 'Produto de teste', '0', 'OC9')",
    "INSERT INTO T238 (T238_T005_Id, T238_T006_Id, T238_D004_Id, T238_T066_Id, T238_Quantidade_Separacao) VALUES (990002, 990002, 990002, 990002, 3)",
    "INSERT INTO T090 (T090_T005_Id, T090_Numero_Parcela, T090_Prazos_Dias, T090_Valor_Parcela, T090_D027_Id) VALUES (990002, 1, 30, 157.5, 990002)",
);
$montar = static function () use ($cru, $fixtures): void {
    foreach ($fixtures as $sql) {
        if ($cru->query($sql) === false) {
            limparNota($cru);
            exigir(false, 'fixture: ' . $cru->error . ' | ' . $sql);
        }
    }
};
$montar();

$c031 = array('exibirObservacaoPedidonaNF' => 'S', 'exibirObservacaoClienteNF' => 'N', 'precopadraoVendaProduto' => 'liquido',
    'gerarVencTituloReceberFinalSemana' => 'S', 'gerarStContasPagar' => 'N', 'statusInicialPedido' => '1', 'desabilitarSeparacao' => 'N',
    'exibirNoDanfeValorTribTransp' => 'S', 'permiteTransportarDiferentesUF' => 'S');
$cru->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
$banco = new Mysqli($cru);
try {
    // Com ST no pedido e a opção ligada, a nota leva o título a pagar da guia (VEN012.php:3037) além do a receber.
    $cru->query("UPDATE D006 SET D006_Flag_Substituicao_Tributaria = 'S' WHERE D006_Id = 990002");
    $cru->query("UPDATE D149 SET D149_Flag_ST = 'S', D149_Valor_VA = 40 WHERE D149_Id = 990002");
    exigir(ImpostosDosItens::recalcular($banco, 'pedido', '990002', array('precopadraoVendaProduto' => 'liquido')) === null, 'impostos do pedido com ST');
    $cru->query('UPDATE T090 JOIN T005 ON T005_Id = T090_T005_Id SET T090_Valor_Parcela = T005_Valor_Total WHERE T090_T005_Id = 990002');
    $comSt = array('gerarStContasPagar' => 'S', 'contaSTContasPagar' => '21', 'grupoSTContasPagar' => '22', 'portadorSTContasPagar' => '', 'centroCustoSTContasPagar' => '23', 'prazoDiasVencimentoGnreST' => '5') + $c031;
    $r = GeracaoDaNota::gerar($banco, '990002', 990002, 990002, array('contaSTContasPagar' => '') + $comSt);
    exigir($r['ok'] === false && str_contains($r['motivo'], 'GNRE-ST') && $banco->consultar('SELECT T007_Id FROM T007 WHERE T007_C004_Id = 990002') === array(), 'ST sem a conta nas opções: ' . json_encode($r));
    $r = GeracaoDaNota::gerar($banco, '990002', 990002, 990002, $comSt);
    exigir($r['ok'] === true, 'gerou com ST: ' . json_encode($r));
    $guia = $banco->consultar('SELECT T015_Valor_Saldo AS saldo, T007_Valor_ICMS_Substituicao_Retencao AS st, T015_Numero_Duplicata AS numero, T015_D014_Id AS conta, T015_D073_Id AS centro, T015_D024_Id AS cliente,'
        . ' DATEDIFF(T015_Data_Vencimento, CURDATE()) AS prazo, (SELECT COUNT(*) FROM T002 WHERE T002_T007_Id = T007_Id) AS receber FROM T015 JOIN T007 ON T007_Id = T015_T007_Id WHERE T015_T007_Id = ?', array($r['nota']));
    exigir(count($guia) === 1 && (float) $guia[0]['st'] > 0 && array_map('strval', array_values($guia[0])) === array((string) $guia[0]['st'], (string) $guia[0]['st'], $r['numero'], '21', '23', '990002', '5', '1'), 'o título da guia: ' . json_encode($guia));
    $cru->query("SET SESSION sql_mode = ''");
    limparNota($cru);
    $montar();
    $cru->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");

    // O pedido chega à nota já com os impostos e os totais (fatia 1).
    exigir(ImpostosDosItens::recalcular($banco, 'pedido', '990002', array('precopadraoVendaProduto' => 'liquido')) === null, 'impostos do pedido');

    // O código do cliente vai para o item e fica lembrado na D083 para o próximo item do produto.
    exigir(CodigoDoCliente::gravar($banco, 'pedido', '990002', '990002', 'CLI-Açaí-123') === null, 'gravou o código do cliente');
    exigir((string) ($banco->consultar('SELECT T006_Codigo_Substituto AS c FROM T006 WHERE T006_Id = 990002')[0]['c'] ?? '') === 'CLI-Açaí-123', 'código no item');
    exigir(CodigoDoCliente::lembrado($banco, '990002', '990002') === 'CLI-Açaí-123', 'código lembrado pela D083');
    exigir(CodigoDoCliente::gravar($banco, 'pedido', '990002', '990002', 'CLI-123') === null, 'trocou o código do cliente');
    exigir(count($banco->consultar("SELECT D083_Id FROM D083 WHERE D083_D024_Id = 990002 AND D083_Flag_Cliente = 'S' AND D083_Codigo_Produto_Fornecedor = 'CLI-123'")) === 1, 'uma linha na D083');

    // Sem separação inteira não gera, e nada fica gravado.
    $cru->query('UPDATE T238 SET T238_Quantidade_Separacao = 2 WHERE T238_T005_Id = 990002');
    $r = GeracaoDaNota::gerar($banco, '990002', 990002, 990002, $c031);
    exigir($r['ok'] === false && str_starts_with($r['motivo'], GeracaoDaNota::NAO_SEPARADO), 'separação parcial: ' . json_encode($r));
    exigir($banco->consultar('SELECT T007_Id FROM T007 WHERE T007_C004_Id = 990002') === array(), 'nada gravado na recusa');
    $cru->query('UPDATE T238 SET T238_Quantidade_Separacao = 3 WHERE T238_T005_Id = 990002');

    $r = GeracaoDaNota::gerar($banco, '990002', 990002, 990002, $c031);
    exigir($r['ok'] === true && $r['numero'] === '1', 'gerou a NF-e 1: ' . json_encode($r));
    $nota = $banco->consultar('SELECT * FROM T007 WHERE T007_Id = ?', array($r['nota']))[0] ?? array();
    exigir((string) $nota['T007_T005_Id'] === '990002' && $nota['T007_Numero_Nota_Fiscal'] === '1' && $nota['T007_Serie'] === '1' && $nota['T007_Flag_ACP'] === '6', 'cabeçalho da nota: ' . json_encode(array_intersect_key($nota, array_flip(array('T007_T005_Id', 'T007_Numero_Nota_Fiscal', 'T007_Serie', 'T007_Flag_ACP')))));
    exigir((float) $nota['T007_Valor_Total'] === 157.5, 'nota totalizada pela rotina do banco: ' . $nota['T007_Valor_Total']);
    $itemNota = $banco->consultar("SELECT T008_Valor_Base_ICMS_Sem_Reducao AS s, T008_Valor_Base_ICMS_Impresso AS i, T006_Valor_Base_ICMS_Sem_Reducao AS p FROM T008 JOIN T006 ON T006_Id = T008_T006_Id WHERE T008_T007_Id = ?", array($r["nota"]));
    exigir((float) $itemNota[0]["s"] > 0 && (float) $itemNota[0]["s"] === (float) $itemNota[0]["p"] && (float) $itemNota[0]["i"] > 0, "base sem redução e base impressa vêm do pedido: " . json_encode($itemNota));
    exigir(str_contains((string) $nota['T007_Observacao_Nota_Fiscal_1'], 'Observacao do pedido') && str_contains((string) $nota['T007_Observacao_Nota_Fiscal_1'], 'Nota 1;'), 'observação com a do pedido e o modelo da CFOP: ' . $nota['T007_Observacao_Nota_Fiscal_1']);
    exigir($nota['T007_Cliente_CNPJ_CPF'] === '44.555.666/0001-00' && $nota['T007_Flag_Travar_Nota'] === 'S', 'cliente e nota travada');

    $itens = $banco->consultar('SELECT * FROM T008 LEFT JOIN T008A ON T008A_T008_Id = T008_Id WHERE T008_T007_Id = ?', array($r['nota']));
    exigir(count($itens) === 1 && (float) $itens[0]['T008_Quantidade'] === 3.0 && $itens[0]['T008_Flag_Entrada_Saida'] === 'S' && $itens[0]['T008A_Id'] !== null, 'item da nota com T008A: ' . json_encode($itens[0] ?? null));
    exigir($itens[0]['T008_Codigo_Substituto'] === 'CLI-123' && str_starts_with((string) $itens[0]['T008_Informacoes_Adicionais'], 'Cod. cliente: CLI-123'), 'código do cliente no item da nota: ' . $itens[0]['T008_Informacoes_Adicionais']);
    exigir((float) $itens[0]['T008_Valor_IPI'] === 7.5 && $itens[0]['T008_Codigo_CFOP'] === '5.102' && (string) $itens[0]['T008_Flag_Classificacao'] === '1', 'impostos do item: ' . json_encode(array($itens[0]['T008_Valor_IPI'], $itens[0]['T008_Codigo_CFOP'], $itens[0]['T008_Flag_Classificacao'])));

    exigir(count($banco->consultar('SELECT T118_Id FROM T118 WHERE T118_T007_Id = ?', array($r['nota']))) === 1, 'parcela da nota');
    $titulos = $banco->consultar('SELECT * FROM T002 WHERE T002_T007_Id = ?', array($r['nota']));
    exigir(count($titulos) === 1 && (float) $titulos[0]['T002_Valor_Duplicata'] === 157.5 && (string) $titulos[0]['T002_D027_Id'] === '990002', 'título a receber: ' . json_encode($titulos[0] ?? null));

    $historico = $banco->consultar("SELECT * FROM T001 WHERE T001_T007_Id = ? AND T001_Flag_Operacao = 'S'", array($r['nota']));
    exigir(count($historico) === 1 && (float) $historico[0]['T001_Quantidade'] === 3.0, 'saída no histórico de estoque: ' . json_encode($historico));
    $estoque = $banco->consultar('SELECT T066_Quantidade_Estoque FROM T066 WHERE T066_Id = 990002')[0] ?? array();
    exigir((float) $estoque['T066_Quantidade_Estoque'] === 7.0, 'baixou a locação: ' . json_encode($estoque));
    $produto = $banco->consultar('SELECT D009_Quantidade_Estoque FROM D009 WHERE D009_Id = 990002')[0] ?? array();
    exigir((float) $produto['D009_Quantidade_Estoque'] === 7.0, 'estoque do produto reprocessado: ' . json_encode($produto));

    $pedido = $banco->consultar('SELECT T005_Flag_Status, T005_T007_Id, T005_Flag_Marcado FROM T005 WHERE T005_Id = 990002')[0] ?? array();
    exigir((string) $pedido['T005_Flag_Status'] === '4' && (string) $pedido['T005_T007_Id'] === $r['nota'], 'pedido em Aguardando coleta com a nota: ' . json_encode($pedido));
    $c004 = $banco->consultar('SELECT C004_Ultimo_Numero_Nota_Fiscal_Eletronica AS u FROM C004 WHERE C004_Id = 990002')[0]['u'] ?? '';
    exigir((string) $c004 === '1', 'último número na empresa: ' . $c004);
    exigir(count($banco->consultar("SELECT 1 FROM T178 WHERE T178_T005_Id = 990002 AND T178_Descricao LIKE 'Gerou a NF-e 1%'")) === 1, 'histórico do pedido');

    // O XML pela sped-nfe, assinado e validado contra o esquema oficial com um certificado de teste.
    $xml = XmlDaNota::montar($banco, $r['nota'], array('CNPJ' => '11222333000181', 'xContato' => 'Teste', 'email' => 'teste@exemplo.com.br', 'fone' => '1133334444'));
    exigir(is_array($xml) && strlen($xml['chave']) === 44, 'montou o XML: ' . (is_string($xml) ? $xml : ''));
    $chave = openssl_pkey_new(array('private_key_bits' => 2048));
    $certificado = openssl_csr_sign(openssl_csr_new(array('commonName' => 'EMPRESA TESTE:11222333000181'), $chave), null, $chave, 30);
    openssl_pkcs12_export($certificado, $pfx, $chave, 'teste');
    $ferramentas = Sefaz::ferramentas(array('razao' => 'EMPRESA TESTE LTDA', 'uf' => 'SP', 'cnpj' => '11222333000181', 'ambiente' => 2, 'reforma' => true), $pfx, 'teste');
    try {
        $assinado = Sefaz::assinar($ferramentas, $xml['xml']);
    } catch (\Throwable $e) {
        exigir(false, 'XML fora do esquema: ' . $e->getMessage() . "\n" . $xml['xml']);
    }
    exigir(str_contains($assinado, '<Signature') && str_contains($assinado, '<vNF>157.50</vNF>'), 'assinado, com o total da nota: ' . $assinado);
    exigir(str_contains($assinado, "<IBSCBS>") && str_contains($assinado, "<IBSCBSTot>"), "grupo da Reforma (empresa com CBS/IBS): " . $assinado);
    // Com o CSRT do responsável técnico (ADR 0046): idCSRT e hashCSRT = base64(sha1(CSRT + chave)), dentro do esquema.
    $csrt = ResponsavelTecnico::doAmbiente(array('FX_NFE_RESP_CNPJ' => '99888777000166', 'FX_NFE_CSRT_ID_HOMOLOGACAO' => '01', 'FX_NFE_CSRT_HOMOLOGACAO' => 'G8063VRTNDMO886SFNK5LDUDEI24XJ22YIPO'));
    $comCsrt = XmlDaNota::montar($banco, $r['nota'], $csrt);
    exigir(is_array($comCsrt), 'montou com CSRT: ' . (is_string($comCsrt) ? $comCsrt : ''));
    $hash = base64_encode(sha1('G8063VRTNDMO886SFNK5LDUDEI24XJ22YIPO' . $comCsrt['chave'], true));
    exigir(str_contains($comCsrt['xml'], '<CNPJ>99888777000166</CNPJ><xContato>') && str_contains($comCsrt['xml'], '<idCSRT>01</idCSRT><hashCSRT>' . $hash . '</hashCSRT>'), 'infRespTec com CSRT: ' . $comCsrt['xml']);
    try {
        Sefaz::assinar($ferramentas, $comCsrt['xml']);
    } catch (\Throwable $e) {
        exigir(false, 'XML com CSRT fora do esquema: ' . $e->getMessage());
    }
    exigir(str_contains($assinado, 'NF-E EMITIDA EM AMBIENTE DE HOMOLOGACAO') && str_contains($assinado, '<CST>00</CST>') && str_contains($assinado, '<nDup>001</nDup>'), 'homologação, ICMS 00 e duplicata');

    // NT 2026.005: empresa do Simples (CRT 1) apurando IBS/CBS pelo Simples; fatura no total RT.
    $nid = (int) $r['nota'];
    $cru->query("UPDATE T007 SET T007_Empresa_Usuaria_CRT = '1' WHERE T007_Id = " . $nid);
    $cru->query("UPDATE T007A SET T007A_Regime_Apuracao_IBS_CBS = 'S', T007A_Valor_Total_IBS_SN = 1.5, T007A_Valor_Total_CBS_SN = 3, T007A_Flag_Usar_Total_Reforma = 'S', T007A_Valor_Total_Reforma = 158.88 WHERE T007A_T007_Id = " . $nid);
    $cru->query("UPDATE T008A INNER JOIN T008 ON T008_Id = T008A_T008_Id SET T008A_Codigo_Atividade_SN = '1', T008A_Aliquota_IBS_SN = 1, T008A_Valor_IBS_SN = 1.5, T008A_Aliquota_CBS_SN = 2, T008A_Valor_CBS_SN = 3 WHERE T008_T007_Id = " . $nid);
    $sn = XmlDaNota::montar($banco, $r['nota'], array('CNPJ' => '11222333000181', 'xContato' => 'Teste', 'email' => 'teste@exemplo.com.br', 'fone' => '1133334444'));
    exigir(is_array($sn), 'montou o XML do Simples: ' . (is_string($sn) ? $sn : ''));
    $x = $sn['xml'];
    exigir(str_contains($x, '<cAtivSN>01</cAtivSN>') && str_contains($x, '<gTribSN><gIBSSN><pIBSSN>1.0000</pIBSSN><vIBSSN>1.50</vIBSSN></gIBSSN><gCBSSN><pCBSSN>2.0000</pCBSSN><vCBSSN>3.00</vCBSSN></gCBSSN></gTribSN>')
        && str_contains($x, '<vIBSSN>1.50</vIBSSN><vCBSSN>3.00</vCBSSN>') && !str_contains($x, '<tpRegimeIBSCBS>'), 'cAtivSN e gTribSN no item e no total: ' . $x);
    exigir(str_contains($x, '<vOrig>158.88</vOrig>') && str_contains($x, '<vLiq>158.88</vLiq>'), 'fatura no total RT');
    exigir((substr((string) $banco->consultar('SELECT T007_Data_Emissao AS d FROM T007 WHERE T007_Id = ?', array($r['nota']))[0]['d'], 0, 4) >= '2027') === !str_contains($x, '<gIBSCBS>'), 'gIBSCBS some só a partir de 2027');
    try {
        Sefaz::assinar($ferramentas, $x);
    } catch (\Throwable $e) {
        exigir(false, 'XML do Simples fora do esquema: ' . $e->getMessage());
    }
    $cru->query("UPDATE T007 SET T007_Data_Emissao = '2027-01-04', T007_Data_Saida = NULL WHERE T007_Id = " . $nid);
    $em2027 = XmlDaNota::montar($banco, $r['nota'], array('CNPJ' => '11222333000181', 'xContato' => 'Teste', 'email' => 'teste@exemplo.com.br', 'fone' => '1133334444'));
    exigir(is_array($em2027) && !str_contains($em2027['xml'], '<gIBSCBS>') && str_contains($em2027['xml'], '<vBCIBSCBS>0.00</vBCIBSCBS>') && str_contains($em2027['xml'], '<gTribSN>'), 'CRT 1 pelo Simples em 2027: sem gIBSCBS, totais regulares zerados: ' . (is_array($em2027) ? $em2027['xml'] : $em2027));
    $cru->query("UPDATE T007A SET T007A_Regime_Apuracao_IBS_CBS = 'R' WHERE T007A_T007_Id = " . $nid);
    $regular = XmlDaNota::montar($banco, $r['nota'], array('CNPJ' => '11222333000181', 'xContato' => 'Teste', 'email' => 'teste@exemplo.com.br', 'fone' => '1133334444'));
    exigir(is_array($regular) && str_contains($regular['xml'], '<tpRegimeIBSCBS>1</tpRegimeIBSCBS>') && !str_contains($regular['xml'], '<gTribSN>') && str_contains($regular['xml'], '<gIBSCBS>'), 'Simples no regime regular: tpRegimeIBSCBS = 1');
    foreach (array('2027' => $em2027, 'regular' => $regular) as $caso => $montado) {
        try {
            Sefaz::assinar($ferramentas, is_array($montado) ? $montado['xml'] : '');
        } catch (\Throwable $e) {
            exigir(false, 'XML do Simples (' . $caso . ') fora do esquema: ' . $e->getMessage());
        }
    }
    $cru->query("UPDATE T007 SET T007_Empresa_Usuaria_CRT = '3', T007_Data_Emissao = CURDATE() WHERE T007_Id = " . $nid);
    $cru->query("UPDATE T007A SET T007A_Regime_Apuracao_IBS_CBS = NULL, T007A_Flag_Usar_Total_Reforma = 'N' WHERE T007A_T007_Id = " . $nid);

    // A autorização com uma Sefaz de mentira: lote síncrono, protocolo que confere com o DigestValue.
    $cru->query("UPDATE C004 SET C004_Certificado_Digital = '" . base64_encode($pfx) . "', C004_Senha_Certificados = 'teste' WHERE C004_Id = 990002");
    $falsa = new class ($ferramentas) extends PortaDaSefaz {
        public string $resposta = '';
        public function enviar(string $xmlAssinado, string $lote): string
        {
            preg_match('#<DigestValue>([^<]+)</DigestValue>#', $xmlAssinado, $d);
            preg_match('#Id="NFe(\d{44})"#', $xmlAssinado, $c);
            return $this->resposta = '<retEnviNFe xmlns="http://www.portalfiscal.inf.br/nfe" versao="4.00"><tpAmb>2</tpAmb><cStat>104</cStat>'
                . '<xMotivo>Lote processado</xMotivo><protNFe versao="4.00"><infProt><tpAmb>2</tpAmb><verAplic>T</verAplic><chNFe>' . $c[1]
                . '</chNFe><dhRecbto>2026-12-15T10:00:00-03:00</dhRecbto><nProt>135260000000001</nProt><digVal>' . $d[1]
                . '</digVal><cStat>100</cStat><xMotivo>Autorizado o uso da NF-e</xMotivo></infProt></protNFe></retEnviNFe>';
        }
    };
    $pasta = sys_get_temp_dir() . '/fx-dados-teste/nfe';
    // O Pré-visualizar, antes de transmitir: PDF pela sped-da, sem gravar nada na nota.
    $previa = \Fx\Dominio\Fiscal\Nfe\Danfe::previa($banco, (string) $r['nota'], dirname($pasta));
    exigir(is_array($previa) && str_starts_with($previa['pdf'], '%PDF'), 'prévia do DANFE em PDF: ' . (is_string($previa) ? $previa : ''));
    $antes = $banco->consultar('SELECT T007_Chave_Acesso_Nfe FROM T007 WHERE T007_Id = ?', array($r['nota']))[0];
    exigir((string) $antes['T007_Chave_Acesso_Nfe'] === '', 'a prévia não grava a chave');
    $resultado = Autorizacao::transmitir($banco, $r['nota'], static fn (array $empresa): PortaDaSefaz => $falsa, $pasta,
        array('CNPJ' => '11222333000181', 'xContato' => 'Teste', 'email' => 'teste@exemplo.com.br', 'fone' => '1133334444'), 0);
    exigir($resultado['ok'] === true && $resultado['codigo'] === 9, 'autorizada: ' . json_encode($resultado));
    $gravada = $banco->consultar('SELECT T007_Numero_Protocolo_Nfe, T007_Chave_Acesso_Nfe, T007_Arquivo_XML, T007_TX_Resposta_Codigo FROM T007 WHERE T007_Id = ?', array($r['nota']))[0];
    exigir((string) $gravada['T007_Numero_Protocolo_Nfe'] === '135260000000001' && strlen((string) $gravada['T007_Chave_Acesso_Nfe']) === 44
        && str_contains((string) $gravada['T007_Arquivo_XML'], '<nfeProc') && (int) $gravada['T007_TX_Resposta_Codigo'] === 9, 'protocolo, chave e nfeProc gravados');
    exigir(is_file($pasta . '/xml/autorizado/NFe' . $gravada['T007_Chave_Acesso_Nfe'] . '-procNFe.xml'), 'nfeProc na pasta da empresa');
    $de_novo = Autorizacao::transmitir($banco, $r['nota'], static fn (array $empresa): PortaDaSefaz => $falsa, $pasta, array(), 0);
    exigir($de_novo['codigo'] === 119, 'autorizada não vai de novo');
    // DANFE pela sped-da: da T007 e, sem ela, do arquivo da pasta (dados/nfe).
    $danfe = \Fx\Dominio\Fiscal\Nfe\Danfe::gerar($banco, (int) $r['nota'], dirname($pasta), false);
    exigir(is_array($danfe) && str_starts_with($danfe['pdf'], '%PDF'), 'DANFE em PDF: ' . (is_string($danfe) ? $danfe : ''));
    $semBase = array('T007_Arquivo_XML' => '', 'T007_Chave_Acesso_Nfe' => $gravada['T007_Chave_Acesso_Nfe']);
    exigir(str_contains((string) \Fx\Dominio\Fiscal\Nfe\Danfe::xml($semBase, dirname($pasta)), '<nfeProc'), 'XML lido do arquivo');
    exigir(\Fx\Dominio\Fiscal\Nfe\Danfe::xml($semBase, dirname($pasta) . '/x') === null, 'sem XML na pasta errada');
    // E-mail ao cliente (o módulo de e-mail, docs/adr/0062): XML e DANFE, pela caixa do usuário; um
    // carteiro falso no lugar do SMTP. O envio fica no histórico (fx_email_envio).
    \Fx\Dominio\Email\Estrutura::garantir($banco);
    $modelo = new \Fx\Dominio\Fiscal\Nfe\EmailDaNota();
    $Envio = \Fx\Dominio\Email\Envio::class;
    $contexto = static fn (array $c031 = array()): \Fx\Framework\Contexto => new \Fx\Framework\Contexto(
        banco: $banco, empresa: 0, usuario: 990002, configuracoes: $c031, dados: dirname($pasta)
    );
    $r1 = $Envio::enviar($contexto(), $modelo, (int) $r['nota'], null, static fn (): ?string => null);
    exigir($r1 === array('ok' => false, 'geral' => $modelo::SEM_DESTINATARIO), 'sem e-mail do cliente: ' . json_encode($r1));
    $banco->executar("UPDATE D024 SET D024_E_Mail = 'compras@cliente.test; Ana <ana@cliente.test>' WHERE D024_Id = 990002");
    $banco->executar("UPDATE C007 SET C007_Email = 'vendas@fixar.test' WHERE C007_Id = 990002");
    exigir($Envio::enviar($contexto(), $modelo, (int) $r['nota'], null, static fn (): ?string => null) === array('ok' => false, 'geral' => \Fx\Dominio\Email\Caixa::SEM_CAIXA), 'sem senha não há caixa');
    $banco->executar("UPDATE C007 SET C007_Email_SMTP_Senha = 'x', C007_Email_SMTP_Servidor = 'smtp.hostinger.com', C007_Email_SMTP_Porta = '465', C007_Email_SMTP_Seguranca = 1 WHERE C007_Id = 990002");
    $visto = array();
    $carteiro = static function (array $caixa, array $mensagem) use (&$visto): ?string {
        $visto = array($caixa, $mensagem);
        return null;
    };
    $enviado = $Envio::enviar($contexto(array('NFeEnviarEmailVendedorInterno' => 'S')), $modelo, (int) $r['nota'], null, $carteiro);
    exigir($enviado['ok'] === true && $visto[0]['seguranca'] === 'ssl' && $visto[0]['endereco'] === 'vendas@fixar.test', 'caixa do usuário em SSL: ' . json_encode($enviado));
    exigir($visto[1]['para'] === array('compras@cliente.test', 'ana@cliente.test', 'vendas@fixar.test'), 'destinatários: ' . json_encode($visto[1]['para']));
    exigir(count($visto[1]['anexos']) === 2 && str_contains($visto[1]['anexos'][0]['conteudo'], '<nfeProc') && str_starts_with($visto[1]['anexos'][1]['conteudo'], '%PDF'), 'XML e DANFE anexados');
    $quando = $banco->consultar('SELECT T007_Data_Envio_Email FROM T007 WHERE T007_Id = ?', array($r['nota']));
    exigir(str_starts_with((string) $quando[0]['T007_Data_Envio_Email'], date('Y-m-d')), 'data do envio gravada');
    $historico = \Fx\Dominio\Email\Historico::doDocumento($banco, 0, 'nfe', (int) $r['nota']);
    exigir(is_array($historico) && ($historico[0]['enviado'] ?? false) === true, 'envio no histórico: ' . json_encode($historico));
    $falhou = $Envio::enviar($contexto(), $modelo, (int) $r['nota'], null, static fn (): ?string => 'recusado');
    exigir($falhou === array('ok' => false, 'geral' => $Envio::NAO_SAIU . 'recusado'), 'erro do SMTP volta');
    $banco->executar('DELETE FROM fx_email_envio WHERE modelo = ? AND documento_id = ?', array('nfe', (string) $r['nota']));

    // Rejeição: o motivo vai para a aba Notas.
    $cru->query("UPDATE T007 SET T007_Numero_Protocolo_Nfe = '', T007_Chave_Acesso_Nfe = '', T007_Arquivo_XML_Temp = '' WHERE T007_Id = " . (int) $r['nota']);
    $recusa = new class ($ferramentas) extends PortaDaSefaz {
        public function enviar(string $xmlAssinado, string $lote): string
        {
            return '<retEnviNFe xmlns="http://www.portalfiscal.inf.br/nfe" versao="4.00"><cStat>225</cStat><xMotivo>Falha no Schema XML</xMotivo></retEnviNFe>';
        }
    };
    $resultado = Autorizacao::transmitir($banco, $r['nota'], static fn (array $empresa): PortaDaSefaz => $recusa, '',
        array('CNPJ' => '11222333000181', 'xContato' => 'Teste', 'email' => 'teste@exemplo.com.br', 'fone' => '1133334444'), 0);
    $gravada = $banco->consultar('SELECT T007_TX_Resposta_Codigo, T007_TX_Resposta_Extra, T007_TX_Retorno_Sefaz FROM T007 WHERE T007_Id = ?', array($r['nota']))[0];
    exigir($resultado['ok'] === false && $resultado['mensagem'] === '225 - Falha no Schema XML' && (int) $gravada['T007_TX_Resposta_Codigo'] === 202
        && $gravada['T007_TX_Resposta_Extra'] === '225', 'rejeição gravada: ' . json_encode(array($resultado, $gravada)));

    // O PDF do pedido no visual do FX (ADR 0063): os dados da base, o HTML e o arquivo do dompdf.
    $dadosDoPdf = Pdf::dados($banco, 'pedido', 990002);
    exigir(is_array($dadosDoPdf) && $dadosDoPdf['numero'] === '990002' && count($dadosDoPdf['itens']) === 1, 'dados do PDF: ' . json_encode($dadosDoPdf));
    $htmlDoPdf = Pdf::html($dadosDoPdf + array('agora' => '16/12/2026 10:00', 'quem' => 'Teste'));
    exigir(str_contains($htmlDoPdf, 'CLIENTE TESTE') && str_contains($htmlDoPdf, 'Produto de teste') && str_contains($htmlDoPdf, 'Nº 990002') && str_contains($htmlDoPdf, 'OC9'), 'o HTML traz cliente, item, número e OC');
    $pdfDoPedido = Pdf::pedido($banco, 990002, '', 'Teste');
    exigir(is_array($pdfDoPedido) && str_starts_with($pdfDoPedido['conteudo'], '%PDF') && $pdfDoPedido['nome'] === 'Pedido 990002.pdf', 'o PDF sai: ' . (is_string($pdfDoPedido) ? $pdfDoPedido : $pdfDoPedido['nome']));
    exigir(Pdf::pedido($banco, 1) === Pdf::NAO_ACHADO, 'pedido inexistente');
    if (getenv('FX_PDF_SAIDA')) {
        file_put_contents((string) getenv('FX_PDF_SAIDA'), $pdfDoPedido['conteudo']);
    }

    // De novo: já tem nota.
    $r = GeracaoDaNota::gerar($banco, '990002', 990002, 990002, $c031);
    exigir($r['ok'] === false && str_contains($r['motivo'], '49 - Este pedido já foi faturado'), 'não gera duas vezes: ' . json_encode($r));
} finally {
    $cru->query("SET SESSION sql_mode = ''");
    limparNota($cru);
}
echo "ok\n";
