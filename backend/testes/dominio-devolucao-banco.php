<?php

// A NF-e de devolução gerada no framework (Fx\Dominio\Fiscal\GeracaoDaDevolucao, ADR 0071) contra um
// MariaDB de verdade, com as rotinas de totalização do Hardness: as duas origens, a proporção dos
// valores, a referência por item, o número na C004 e a volta atrás quando alguma coisa recusa.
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

use Fx\Dominio\Fiscal\GeracaoDaDevolucao;
use Fx\Dominio\Fiscal\Nfe\XmlDaNota;
use Fx\Framework\Banco\Mysqli;

const ID = 990003;
$cru = new \mysqli('localhost', (string) (getenv('FX_BANCO_USUARIO') ?: 'root'), (string) getenv('FX_BANCO_SENHA'), (string) (getenv('FX_BANCO_NOME') ?: 'fixar'), 0, $socket);
$cru->set_charset('latin1');
$cru->query("SET SESSION sql_mode = ''");

$limpar = static function () use ($cru): void {
    foreach (array(
        'T008A WHERE T008A_T008_Id IN (SELECT T008_Id FROM T008 JOIN T007 ON T007_Id = T008_T007_Id WHERE T007_C004_Id = ' . ID . ')',
        'T008 WHERE T008_T007_Id IN (SELECT T007_Id FROM T007 WHERE T007_C004_Id = ' . ID . ')',
        'T007A WHERE T007A_T007_Id IN (SELECT T007_Id FROM T007 WHERE T007_C004_Id = ' . ID . ')',
        'T007 WHERE T007_C004_Id = ' . ID, 'T014 WHERE T014_T013_Id = ' . ID, 'T013 WHERE T013_Id = ' . ID, 'T066 WHERE T066_Id = ' . ID, 'D004 WHERE D004_Id = ' . ID,
        'D009 WHERE D009_Id = ' . ID, 'D049 WHERE D049_Id = ' . ID, 'D001 WHERE D001_Id = ' . ID, 'D005 WHERE D005_Id = ' . ID, 'D037 WHERE D037_Id = ' . ID,
        'D006 WHERE D006_Id IN (' . ID . ', 990004, 990005, 990006)', 'D059 WHERE D059_Id IN (' . ID . ', 990004)', 'D088 WHERE D088_Id = ' . ID, 'D024 WHERE D024_Id = ' . ID,
        'D053 WHERE D053_C004_Id = ' . ID, 'D020 WHERE D020_Id = ' . ID, 'D030 WHERE D030_Id = ' . ID, 'D018 WHERE D018_Id = ' . ID, 'C031 WHERE C031_C004_Id = ' . ID,
        'C020 WHERE C020_C004_Id = ' . ID, 'C004 WHERE C004_Id = ' . ID,
    ) as $alvo) {
        $cru->query('DELETE FROM ' . $alvo);
    }
};
$por = static function (string $tabela, array $linha) use ($cru): void {
    $cru->execute_query('INSERT INTO ' . $tabela . ' (' . implode(', ', array_map(static fn (string $c): string => $tabela . '_' . $c, array_keys($linha))) . ') VALUES ('
        . implode(', ', array_fill(0, count($linha), '?')) . ')', array_map('strval', array_values($linha)));
    exigir($cru->errno === 0, 'fixture ' . $tabela . ': ' . $cru->error);
};
$um = static fn (string $sql): array => $cru->query($sql)->fetch_assoc() ?? array();

$limpar();
register_shutdown_function($limpar);
$base = (string) $um('SELECT DATABASE() AS b')['b'];
$chave = str_repeat('3526', 11);

$por('C004', array('Id' => ID, 'D018_Id' => ID, 'D020_Id' => ID, 'Nome_Empresa' => 'EMPRESA TESTE LTDA', 'Codigo_Regime_Tributario' => 3, 'Cnpj' => '11.222.333/0001-81',
    'Banco_Dados' => $base, 'Ambiente_NFe' => 2, 'Ultimo_Numero_Nota_Fiscal_Eletronica' => '100', 'Ultimo_Numero_Serie_NFE' => '1', 'Observacao_Fiscal' => 'Empresa. '));
$por('C020', array('C004_Id' => ID, 'Casas_Decimais_Quantidade' => 2));
$por('C031', array('C004_Id' => ID, 'Campo' => 'atualizarAliquotasDevolucao', 'Valor' => 'N'));
$por('D018', array('Id' => ID, 'UF' => 'SP', 'Codigo_IBGE' => 35));
$por('D030', array('Id' => ID, 'Nome_Pais' => 'BRASIL', 'Codigo_Pais' => '1058'));
$por('D020', array('Id' => ID, 'D018_Id' => ID, 'Nome_Cidade' => 'SAO PAULO', 'Codigo_IBGE' => '3550308'));
$por('D053', array('D018_Id' => ID, 'C004_Id' => ID, 'Aliquota_ICMS_1' => 18, 'Aliquota_ICMS_2' => 18));
$por('D024', array('Id' => ID, 'D018_Id' => ID, 'D020_Id' => ID, 'D030_Id' => ID, 'Nome_Empresa' => 'CLIENTE TESTE', 'Cnpj' => '44.555.666/0001-00', 'Flag_Pessoa_Fisica_Juridica' => 'J',
    'DDD_Telefone_1' => '11', 'Telefone_1' => '4444-5555', 'Flag_Contribuinte' => '2', 'Inscricao_Estadual' => '110042490114', 'Endereco' => 'RUA B', 'Numero' => '2', 'Bairro' => 'CENTRO', 'Cep' => '01001-000'));
$por('D059', array('Id' => ID, 'Codigo_ST' => '00'));
$por('D059', array('Id' => 990004, 'Codigo_ST' => '41'));
$por('D088', array('Id' => ID, 'Codigo_ST' => '50'));
$cfop = static fn (int $id, string $codigo, string $es, string $tipo, int $volta, int $cst): array => array('Id' => $id, 'D059_Id' => $cst, 'D088_Id' => ID, 'Codigo_CFOP' => $codigo,
    'Flag_Entrada_Saida' => $es, 'Flag_Venda_Compra_Outros' => $tipo, 'D006_Id' => $volta, 'Flag_Devolucao' => in_array($tipo, array('DV', 'DC'), true) ? 'S' : 'N', 'Flag_Isento_ICMS' => 'N',
    'Flag_Isento_PIS' => 'N', 'Flag_Isento_COFINS' => 'N', 'Situacao_Tributaria_PIS' => '01', 'Situacao_Tributaria_COFINS' => '01', 'Modalidade_ICMS' => 3, 'Descricao' => 'CFOP ' . $codigo,
    'Observacao' => 'Ref. [NOTA_FISCAL_DEVOLUCAO]', 'Flag_Escritura_Sped_Contribuicoes' => $tipo === 'DV' ? 'S' : 'N', 'Flag_Inativo' => 'N');
$por('D006', $cfop(ID, '5.102', 'S', 'V', 990004, ID));
$por('D006', $cfop(990004, '1.202', 'E', 'DV', 0, 990004));
$por('D006', $cfop(990005, '1.102', 'E', 'C', 990006, ID));
$por('D006', $cfop(990006, '5.202', 'S', 'DC', 0, 990004));
$por('D037', array('Id' => ID, 'Unidade' => 'PC'));
$por('D005', array('Id' => ID, 'Classificacao_Fiscal' => '84818099'));
$por('D001', array('Id' => ID, 'D005_Id' => ID, 'D037_Id' => ID, 'Codigo_Produto' => 'ABC', 'Descricao_Produto' => 'Produto de teste'));
$por('D049', array('Id' => ID, 'D001_Id' => ID, 'Origem_Mercadoria' => '0'));
$por('D009', array('Id' => ID, 'D049_Id' => ID, 'C004_Id' => ID));
$por('T007', array('Id' => ID, 'C004_Id' => ID, 'D024_Id' => ID, 'D006_Id' => ID, 'Numero_Nota_Fiscal' => '100', 'Serie' => '1', 'Flag_ACP' => 6, 'Flag_Cancelada' => 'N',
    'Data_Emissao' => date('Y-m-d'), 'Chave_Acesso_Nfe' => $chave, 'Empresa_Usuaria_Cnpj' => '11.222.333/0001-81',
    'Empresa_Usuaria_Nome' => 'EMPRESA TESTE LTDA', 'Empresa_Usuaria_Inscricao_Estadual' => '110042490114', 'Empresa_Usuaria_Endereco' => 'RUA A', 'Empresa_Usuaria_Numero' => '1', 'Empresa_Usuaria_Bairro' => 'CENTRO',
    'Empresa_Usuaria_Cidade' => 'SAO PAULO', 'Empresa_Usuaria_Codigo_Cidade_IBGE' => '3550308', 'Empresa_Usuaria_Codigo_Estado_IBGE' => '35', 'Empresa_Usuaria_Uf' => 'SP', 'Empresa_Usuaria_Cep' => '01001-000', 'Empresa_Usuaria_CRT' => '3',
    'Valor_Total' => 200, 'Valor_Total_Produtos' => 200, 'Valor_Desconto' => 20));
$item = array('T007_Id' => ID, 'D009_Id' => ID, 'D005_Id' => ID, 'D037_Id' => ID, 'C004_Id' => ID, 'D006_Id' => ID, 'Codigo_Produto' => 'ABC', 'Descricao_Produto' => 'Produto de teste',
    'Quantidade' => 10, 'Codigo_CFOP' => '5.102', 'Classificacao_Fiscal' => '84818099', 'Unidade' => 'PC', 'Valor_Preco_Sem_Desconto_Unitario' => 10, 'Valor_Preco_Unitario' => 10, 'Valor_Total_Preco' => 100, 'Valor_Total_Preco_Sem_Desconto' => 100,
    'Valor_Total_Desconto' => 10, 'Flag_Situacao_Tributaria' => '200', 'Valor_Base_ICMS' => 90, 'Aliquota_ICMS' => 18, 'Valor_ICMS' => 16.2, 'Valor_Base_PIS' => 90, 'Valor_PIS' => 1.49,
    'Valor_Base_FCP' => 90, 'Valor_FCP' => 1.8, 'Percentual_FCP' => 2, 'Flag_Destino_Produto' => '1');
$por('T008', $item + array('Id' => ID, 'Quantidade_Devolucao' => 0));
$por('T008', $item + array('Id' => 990004, 'Quantidade_Devolucao' => 4));
$cru->query("INSERT INTO T008A (T008A_T008_Id, T008A_Situacao_Tributaria_CBS_IBS, T008A_Aliquota_CBS) VALUES (990004, '000', 0.9)");

$cru->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES'"); // o banco() do framework é estrito
$banco = new Mysqli($cru);
$c031 = array('atualizarAliquotasDevolucao' => 'N', 'totalizarPesoNFeDevolucao' => 'N', 'inserirNumeroNFeAoGerarNFeDevolucao' => 'N', 'exibirNoDanfeValorTribTransp' => 'S');
$emitida = static fn (array $o = array()): array => GeracaoDaDevolucao::gerar($banco, false, array((string) ID), ID, $o + array('presenca' => '3'), $c031);
$recebida = static fn (array $o = array()): array => GeracaoDaDevolucao::gerar($banco, true, array((string) ID), ID, $o + array('presenca' => '9'), $c031);
$notas = static fn (): int => (int) $um('SELECT COUNT(*) AS n FROM T007 WHERE T007_C004_Id = ' . ID)['n'];

// O que recusa não deixa nada gravado.
$cru->query('UPDATE D006 SET D006_D006_Id = 0 WHERE D006_Id = ' . ID);
$r = $emitida();
exigir(!$r['ok'] && str_contains($r['motivo'], 'não possui uma CFOP para devolução'), 'sem CFOP vinculada recusa: ' . json_encode($r));
$cru->query('UPDATE D006 SET D006_D006_Id = 990004 WHERE D006_Id = ' . ID);
$cru->query('UPDATE T008 SET T008_Quantidade_Devolucao = 11 WHERE T008_Id = 990004');
$r = $emitida();
exigir(!$r['ok'] && str_contains($r['motivo'], 'maior que a quantidade'), 'devolver mais que a nota recusa: ' . json_encode($r));
$cru->query('UPDATE T008 SET T008_Quantidade_Devolucao = 4 WHERE T008_Id = 990004');
$cru->query("UPDATE T007 SET T007_Chave_Acesso_Nfe = '' WHERE T007_Id = " . ID);
exigir($emitida() === array('ok' => false, 'motivo' => GeracaoDaDevolucao::SEM_CHAVE), 'sem chave de acesso recusa');
$cru->query("UPDATE T007 SET T007_Chave_Acesso_Nfe = '" . $chave . "' WHERE T007_Id = " . ID);
$r = $emitida(array('cfop' => (string) ID));
exigir(!$r['ok'] && str_contains($r['motivo'], 'não é do tipo devolução'), 'CFOP de venda recusa: ' . json_encode($r));
exigir($notas() === 1 && $um('SELECT T008_Quantidade_Devolucao AS q FROM T008 WHERE T008_Id = 990004')['q'] > 0, 'a recusa não grava nada');

// Origem emitida: 4 de 10, a CFOP vinculada e a referência ao segundo item.
$r = $emitida();
exigir($r['ok'] && $r['numero'] === '101', 'gera com o próximo número: ' . json_encode($r));
$n = $um('SELECT * FROM T007 JOIN T007A ON T007A_T007_Id = T007_Id WHERE T007_Id = ' . (int) $r['nota']);
$i = $um('SELECT * FROM T008 JOIN T008A ON T008A_T008_Id = T008_Id WHERE T008_T007_Id = ' . (int) $r['nota']);
exigir(array($n['T007_Flag_Finalidade_NFe'], $n['T007_Codigo_CFOP'], $n['T007_Flag_Entrada_Saida'], $n['T007_Nota_Fiscal_Devolucao'], $n['T007_Cliente_CNPJ_CPF'], $n['T007_Cliente_Telefone'], $n['T007_Flag_Destino_Operacao'], $n['T007_Flag_Intermediador_Transacao'])
    == array('4', '1.202', 'E', '100;', '44.555.666/0001-00', '1144445555', '1', '0'), 'o cabeçalho da devolução: ' . json_encode($n, JSON_PARTIAL_OUTPUT_ON_ERROR));
exigir($n['T007_Observacao_Nota_Fiscal_1'] === 'Empresa. Ref. 100;' && $n['T007A_Flag_Escritura_Sped_Contribuicoes'] === 'S', 'observação e SPED: ' . $n['T007_Observacao_Nota_Fiscal_1']);
exigir(array((float) $i['T008_Quantidade'], $i['T008_Codigo_CFOP'], $i['T008_D006_Id'], $i['T008_T008_Id'], $i['T008A_Chave_Acesso_DFe_Referenciado'], $i['T008A_Item_DFe_Referenciado'], $i['T008_Flag_Calculo_Manual'])
    == array(4.0, '1.202', '990004', '990004', $chave, '2', 'S'), 'o item e a referência: ' . json_encode($i, JSON_PARTIAL_OUTPUT_ON_ERROR));
exigir(array((float) $i['T008_Valor_Base_ICMS'], (float) $i['T008_Valor_ICMS'], (float) $i['T008_Valor_PIS'], (float) $i['T008_Valor_FCP'], $i['T008_Flag_Situacao_Tributaria'])
    == array(36.0, 6.48, 0.6, 0.0, '200'), 'os impostos na proporção, FCP zerado sem FCP na UF, CST da venda: ' . json_encode($i, JSON_PARTIAL_OUTPUT_ON_ERROR));
exigir((float) $i['T008A_Aliquota_CBS'] === 0.9 && $i['T008A_Situacao_Tributaria_CBS_IBS'] === '000', 'o CBS/IBS vem da origem');
exigir((float) $n['T007_Valor_Desconto'] === 4.0 && (float) $n['T007_Valor_Total_Produtos'] === 40.0, 'desconto e produtos na proporção: ' . $n['T007_Valor_Desconto'] . ' / ' . $n['T007_Valor_Total_Produtos']);
exigir((string) $um('SELECT C004_Ultimo_Numero_Nota_Fiscal_Eletronica AS u FROM C004 WHERE C004_Id = ' . ID)['u'] === '101', 'o último número vai para a C004');
exigir((float) $i['T008_Valor_Total_Desconto'] === 4.0 && (float) $n['T007_Valor_Total'] === 36.0, 'o desconto rateado no item e o total: ' . $i['T008_Valor_Total_Desconto'] . ' / ' . $n['T007_Valor_Total']);
// O XML escolhe o grupo do ICMS pelo D059_Id padrão do Hardness (1 = 00).
$cru->query('UPDATE T008 SET T008_D059_Id = 1 WHERE T008_T007_Id = ' . (int) $r['nota']);
$xml = XmlDaNota::montar($banco, $r['nota'], array('CNPJ' => '11222333000181', 'xContato' => 'Teste', 'email' => 'teste@example.com', 'fone' => '1144445555'));
exigir(is_array($xml) && substr_count($xml['xml'], '<DFeReferenciado>') === 1 && str_contains($xml['xml'], '<vNF>' . number_format((float) $n['T007_Valor_Total'], 2, '.', '') . '</vNF>'), 'o XML da emitida, com o total da nota: ' . json_encode($xml));
exigir($emitida() === array('ok' => false, 'motivo' => GeracaoDaDevolucao::SEM_QUANTIDADE) && $notas() === 2, 'o segundo clique não gera outra');
exigir((string) $um('SELECT @@SESSION.sql_mode AS m')['m'] === 'STRICT_TRANS_TABLES', 'o modo estrito volta depois das cópias');

// Origem recebida: 5 de 10, sem número, IPI como devolvido e a locação de saída.
$cru->query("SET SESSION sql_mode = ''");
$por('T013', array('Id' => ID, 'C004_Id' => ID, 'D024_Id' => ID, 'Numero_Nota_Fiscal' => '200', 'Data_Emissao' => date('Y-m-d'), 'Flag_Cancelada' => 'N', 'Chave_Acesso_Nfe' => $chave));
$por('T014', array('Id' => ID, 'T013_Id' => ID, 'D009_Id' => ID, 'D006_Id' => 990005, 'Codigo_Produto' => 'FOR-1', 'Descricao_Produto' => 'Produto de teste', 'Quantidade' => 10,
    'Quantidade_Devolucao' => 5, 'Valor_Custo_Unitario' => 8, 'Valor_Total_Custo' => 80, 'Valor_Custo_Final_Unitario' => 9, 'Valor_Total_Custo_Final' => 90, 'Valor_Base_ICMS' => 80,
    'Aliquota_ICMS' => 12, 'Valor_ICMS' => 9.6, 'Valor_Base_IPI' => 80, 'Aliquota_IPI' => 10, 'Valor_IPI' => 8, 'Flag_Situacao_Tributaria' => '100'));
$por('D004', array('Id' => ID, 'C004_Id' => ID, 'Local' => 'A-01'));
$por('T066', array('Id' => ID, 'D004_Id' => ID, 'D009_Id' => ID, 'Quantidade_Estoque' => 3));
$cru->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES'");
$r = $recebida(array('locacao' => 'A-01'));
exigir(!$r['ok'] && str_contains($r['motivo'], 'ABC') === false && str_contains($r['motivo'], 'saldo 3,000') && $notas() === 2, 'locação sem saldo recusa: ' . json_encode($r));
$cru->query('UPDATE T066 SET T066_Quantidade_Estoque = 5 WHERE T066_Id = ' . ID);
// Pela tela de Vendas: a rota, a C029 179, e a conferência.
[, $pela] = pedirJson('ven', 'devolucaorecebidas', 'comando/gerar', post: array('nota' => '200', 'presenca' => '9', 'locacao' => 'A-01', 'ipi' => 'S'), envio: true,
    permissoes: array(179), banco: $banco, hardness: array('empresaAtual' => ID, 'C031' => $c031));
exigir(($pela['ok'] ?? false) === true && str_contains((string) $pela['mensagem'], 'O número sai ao finalizar'), 'a recebida nasce sem número: ' . json_encode($pela));
$r = array('nota' => $pela['chave']);
$n = $um('SELECT * FROM T007 WHERE T007_Id = ' . (int) $r['nota']);
$i = $um('SELECT * FROM T008 JOIN T008A ON T008A_T008_Id = T008_Id WHERE T008_T007_Id = ' . (int) $r['nota']);
exigir(array($n['T007_Codigo_CFOP'], $n['T007_Flag_Entrada_Saida'], $n['T007_Empresa_Usuaria_Cnpj'], $n['T007_Nota_Fiscal_Devolucao']) == array('5.202', 'S', '11.222.333/0001-81', '200;'), 'o cabeçalho da recebida');
exigir(array($i['T008_T014_Id'], $i['T008_Codigo_Produto'], $i['T008_Codigo_Substituto'], $i['T008_Codigo_CFOP'], $i['T008_Flag_Situacao_Tributaria'], $i['T008_D004_Id'], $i['T008_T066_Id'], $i['T008A_Item_DFe_Referenciado'])
    == array((string) ID, 'ABC', 'FOR-1', '5.202', '141', (string) ID, (string) ID, '1'), 'o item da recebida: ' . json_encode($i, JSON_PARTIAL_OUTPUT_ON_ERROR));
exigir(array((float) $i['T008_Valor_Preco_Unitario'], (float) $i['T008_Valor_Total_Preco'], (float) $i['T008_Valor_Base_ICMS'], (float) $i['T008_Valor_ICMS'], (float) $i['T008_Valor_IPI_Devolucao'], (float) $i['T008_Valor_IPI'])
    == array(8.0, 40.0, 40.0, 4.8, 4.0, 0.0), 'os valores da recebida: ' . json_encode($i, JSON_PARTIAL_OUTPUT_ON_ERROR));
// O XML da compra devolvida: o IPI fora do imposto do item e dentro do total. Número, emitente, NCM e CST padrão entram aqui.
$cru->query('UPDATE T007 AS d JOIN T007 AS o ON o.T007_Id = ' . ID . " SET d.T007_Numero_Nota_Fiscal = '102', " . implode(', ', array_map(static fn (string $c): string => "d.T007_Empresa_Usuaria_$c = o.T007_Empresa_Usuaria_$c",
    array('Nome', 'Inscricao_Estadual', 'Endereco', 'Numero', 'Bairro', 'Cidade', 'Codigo_Cidade_IBGE', 'Codigo_Estado_IBGE', 'Uf', 'Cep', 'CRT'))) . ' WHERE d.T007_Id = ' . (int) $r['nota']);
$cru->query("UPDATE T008 SET T008_D059_Id = 1, T008_Classificacao_Fiscal = '84818099' WHERE T008_T007_Id = " . (int) $r['nota']);
$xml = XmlDaNota::montar($banco, $r['nota'], array('CNPJ' => '11222333000181', 'xContato' => 'Teste', 'email' => 'teste@example.com', 'fone' => '1144445555'));
exigir(is_array($xml) && str_contains($xml['xml'], '<vIPIDevol>4.00</vIPIDevol></IPI></impostoDevol>') && str_contains($xml['xml'], '<vNF>44.00</vNF>') && str_contains($xml['xml'], '<nItem>1</nItem>'), 'o XML da recebida: ' . json_encode($xml));
exigir((string) $um('SELECT C004_Ultimo_Numero_Nota_Fiscal_Eletronica AS u FROM C004 WHERE C004_Id = ' . ID)['u'] === '101', 'sem número, a C004 não anda');
exigir((float) $um('SELECT T014_Quantidade_Devolucao AS q FROM T014 WHERE T014_Id = ' . ID)['q'] === 0.0, 'a quantidade marcada zera');

echo "ok\n";
