<?php

// A nota recebida do S.R.M. contra um MariaDB de verdade, pelos comandos das telas: importar o XML, ligar os
// itens, finalizar compras, estoque e financeiro, cancelar, reverter e excluir, conferindo o que ficou gravado.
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

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Banco\Mysqli;
use Fx\Prog\Est\Notasrecebidas\Finalizar;
use Fx\Prog\Est\Notasrecebidas\Nota;
use Fx\Prog\Est\Notasrecebidas\Origem;
use Fx\Prog\Est\Notasrecebidas\Recebimentos;

// 990010 é a empresa que recebe; 990011, a matriz que emite. O segundo produto, a segunda OC e o segundo CFOP também são 990011.
const ID = 990010;
const OUTRO = 990011;
const ESTRITO = "SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"; // o padrão do MariaDB, que a conexão do framework usa
$cru = new \mysqli('localhost', (string) (getenv('FX_BANCO_USUARIO') ?: 'root'), (string) getenv('FX_BANCO_SENHA'), (string) (getenv('FX_BANCO_NOME') ?: 'fixar'), 0, $socket);
$cru->set_charset('utf8mb4');
$cru->query("SET SESSION sql_mode = ''");
$dados = sys_get_temp_dir() . '/fx-notas-banco-' . getmypid();
mkdir($dados);

$limpar = static function () use ($cru): void {
    $ids = '(' . ID . ', ' . OUTRO . ')';
    $notas = '(SELECT T013_Id FROM T013 WHERE T013_C004_Id IN ' . $ids . ')';
    $itens = '(SELECT T014_Id FROM T014 WHERE T014_C004_Id IN ' . $ids . ')';
    foreach (array(
        'T289 WHERE T289_T014_Id IN ' . $itens, 'T316 WHERE T316_T014_Id IN ' . $itens, 'T014A WHERE T014A_T014_Id IN ' . $itens, 'T013A WHERE T013A_T013_Id IN ' . $notas,
        'T154 WHERE T154_T013_Id IN ' . $notas, 'T015 WHERE T015_C004_Id IN ' . $ids, 'T002 WHERE T002_C004_Id IN ' . $ids,
        'T001A WHERE T001A_T001_Id IN (SELECT T001_Id FROM T001 WHERE T001_C004_Id IN ' . $ids . ')', 'T001 WHERE T001_C004_Id IN ' . $ids,
        'T014 WHERE T014_C004_Id IN ' . $ids, 'T013 WHERE T013_C004_Id IN ' . $ids, 'T008 WHERE T008_Id IN ' . $ids, 'T007 WHERE T007_Id IN ' . $ids,
        'T086 WHERE T086_C004_Id IN ' . $ids, 'T129 WHERE T129_Id IN ' . $ids, 'T128 WHERE T128_Id IN ' . $ids, 'T225A WHERE T225A_T225_Id IN ' . $ids, 'T225 WHERE T225_Id IN ' . $ids, 'T224 WHERE T224_Id IN ' . $ids,
        'T241 WHERE T241_D001_Id IN ' . $ids, 'D083 WHERE D083_D001_Id IN ' . $ids, 'T066 WHERE T066_D009_Id IN (990010, 990011, 990012)', 'D001A WHERE D001A_D001_Id IN ' . $ids, 'D004 WHERE D004_Id IN ' . $ids,
        'D009A WHERE D009A_D009_Id IN (990010, 990011, 990012)', 'D009 WHERE D009_Id IN (990010, 990011, 990012)', 'D049 WHERE D049_Id IN ' . $ids, 'D001 WHERE D001_Id IN ' . $ids,
        'D006 WHERE D006_Id IN ' . $ids, 'D014 WHERE D014_Id = ' . ID, 'D024 WHERE D024_Id IN ' . $ids, 'C004 WHERE C004_Id IN ' . $ids,
    ) as $alvo) {
        $cru->query('DELETE FROM ' . $alvo);
        exigir($cru->errno === 0, 'limpeza ' . $alvo . ': ' . $cru->error);
    }
};
$por = static function (string $tabela, array $linha) use ($cru): void {
    $cru->execute_query('INSERT INTO ' . $tabela . ' (' . implode(', ', array_map(static fn (string $c): string => $tabela . '_' . $c, array_keys($linha))) . ') VALUES ('
        . implode(', ', array_fill(0, count($linha), '?')) . ')', array_map('strval', array_values($linha)));
    exigir($cru->errno === 0, 'fixture ' . $tabela . ': ' . $cru->error);
};
$um = static fn (string $sql): array => $cru->query($sql)->fetch_assoc() ?? array();
$valor = static fn (string $sql): string => (string) ($cru->query($sql)->fetch_row()[0] ?? '');
/** As colunas numa linha só, com os números sem zeros à direita. */
$linha = static fn (string $sql): string => implode('|', array_map(
    static fn (mixed $v): string => $v === null ? 'NULL' : (is_numeric($v) && str_contains((string) $v, '.') ? (string) (float) $v : (string) $v), $cru->query($sql)->fetch_row() ?? array('(nada)')));
$confere = static function (string $sql, string $esperado, string $oque) use ($linha): void {
    $veio = $linha($sql);
    exigir($veio === $esperado, $oque . ': esperado ' . $esperado . ', veio ' . $veio);
};

$limpar();
register_shutdown_function(static function () use ($cru, $limpar, $dados): void {
    $cru->query('ROLLBACK');
    $cru->query("SET SESSION sql_mode = ''");
    $limpar();
    foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dados, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST) as $arquivo) {
        $arquivo->isDir() ? rmdir((string) $arquivo) : unlink((string) $arquivo);
    }
    rmdir($dados);
});

$por('D024', array('Id' => ID, 'Nome_Empresa' => 'FORNECEDOR TESTE', 'Cnpj' => '99.888.777/0001-66', 'Flag_Ativo' => 'S', 'Flag_Pre_Cadastro' => 'N', 'Flag_Fornecedor' => 'S'));
$por('D024', array('Id' => OUTRO, 'Nome_Empresa' => 'EMPRESA TESTE', 'Cnpj' => '11.222.333/0001-81', 'Flag_Ativo' => 'S', 'Flag_Pre_Cadastro' => 'N'));
$por('C004', array('Id' => ID, 'Nome_Empresa' => 'EMPRESA TESTE', 'Cnpj' => '11.222.333/0001-81', 'D024_Id' => OUTRO, 'Ultimo_Numero_Controle' => 40, 'IPV_Padrao' => 1, 'ICF_Padrao' => 1));
$por('C004', array('Id' => OUTRO, 'Nome_Empresa' => 'MATRIZ TESTE', 'Cnpj' => '99.888.777/0001-66', 'D024_Id' => ID, 'IPV_Padrao' => 1, 'ICF_Padrao' => 1));
$por('D014', array('Id' => ID, 'D032_Id' => 77));
$cfop = array('Id' => ID, 'Codigo_CFOP' => '1.102', 'Codigo_CFOP_Contra_Partida' => '5.102', 'Flag_Entrada_Saida' => 'E', 'Flag_Venda_Compra_Outros' => 'C', 'Flag_Estoque' => 'C', 'Flag_Atualiza_Custo' => 'S',
    'Flag_Gera_Contas' => 'P', 'Flag_Devolucao' => 'N', 'Flag_Inativo' => 'N', 'Flag_Credita_IPI' => 'N', 'Flag_Deb_Crd_ICMS' => 'N', 'Flag_Substituicao_Tributaria' => 'N', 'Flag_Somar_DIFAL_Custo' => 'N',
    'Flag_Escritura_Sped_Contribuicoes' => 'S', 'D014_Id' => ID, 'D073_Id' => 5);
$por('D006', $cfop);
foreach (array(ID => 'PROD-A', OUTRO => 'PROD-B') as $id => $codigo) {
    $por('D001', array('Id' => $id, 'Codigo_Produto' => $codigo, 'Descricao_Produto' => 'Produto ' . $codigo, 'Flag_Pre_Cadastro' => 'N'));
    $por('D049', array('Id' => $id, 'D001_Id' => $id, 'Origem_Mercadoria' => '0', 'Flag_Nacional_Importado' => 'N'));
    $por('D009', array('Id' => $id, 'D049_Id' => $id, 'C004_Id' => ID));
    $por('D004', array('Id' => $id, 'C004_Id' => ID, 'Local' => $codigo, 'Flag_Somar_Estoque_Fisico' => 'S'));
    $cru->query('DELETE FROM T066 WHERE T066_D009_Id = ' . $id); // o gatilho da D009 já cria uma, sem locação
    $por('T066', array('Id' => $id, 'D004_Id' => $id, 'D009_Id' => $id));
}
$por('D009', array('Id' => 990012, 'D049_Id' => ID, 'C004_Id' => OUTRO)); // o produto A na matriz
$por('D083', array('D049_Id' => ID, 'D001_Id' => ID, 'D024_Id' => ID, 'Codigo_Produto_Fornecedor' => 'FOR-A', 'Flag_Fornecedor' => 'S'));
// O saldo de antes da entrada: 100 do produto A a 15,00, com as colunas do razão já fechadas.
$por('T001', array('D009_Id' => ID, 'C004_Id' => ID, 'T066_Id' => ID, 'Data_Lancamento' => date('Y-m-d', strtotime('-40 days')), 'Descricao_Operacao' => 'BALANCO', 'Quantidade' => 100,
    'Flag_Operacao' => 'B', 'Valor_Preco_Unitario' => 15, 'Valor_Custo_Unitario' => 15, 'Flag_Atualiza_Custo' => 'S'));
foreach (array(ID => 20, OUTRO => 5) as $id => $quantidade) {
    $por('T224', array('Id' => $id, 'C004_Id' => ID, 'D024_Id' => ID, 'Data_Emissao' => date('Y-m-d'), 'Flag_Status' => 3, 'Flag_Cancelada' => 'N'));
    $por('T225', array('Id' => $id, 'T224_Id' => $id, 'D009_Id' => $id, 'D006_Id' => ID, 'C004_Id' => ID, 'Quantidade' => $quantidade, 'Valor_Preco_Unitario' => 20, 'Flag_Cancelada' => 'N'));
}
$cru->query(ESTRITO);

/** A conexão de verdade que recusa (false) o SQL com um trecho: a leitura ou a gravação que falha no meio. */
final class BancoQueFalha implements Conexao
{
    public bool $falhou = false;

    public function __construct(private Conexao $banco, private string $trecho)
    {
    }

    private function falha(string $sql): bool
    {
        if (!str_contains($sql, $this->trecho)) {
            return false;
        }
        return $this->falhou = true;
    }

    public function consultar(string $sql, array $valores = array()): array|false
    {
        return $this->falha($sql) ? false : $this->banco->consultar($sql, $valores);
    }

    public function executar(string $sql, array $valores = array()): string|false
    {
        return $this->falha($sql) ? false : $this->banco->executar($sql, $valores);
    }

    public function erro(): string
    {
        return $this->banco->erro();
    }

    public function iniciar(): bool
    {
        return $this->banco->iniciar();
    }

    public function confirmar(): bool
    {
        return $this->banco->confirmar();
    }

    public function desfazer(): bool
    {
        return $this->banco->desfazer();
    }
}

$banco = new Mysqli($cru);
$c031 = array('obrigatorioOCNotaFiscalCompra' => 'S', 'formaRateioFreteNotaRecebida' => '1', 'faturamentoMultiEmpresaIdMatriz' => (string) OUTRO,
    'faturamentoMultiEmpresaCFOP' => 'array(array(' . ID . ', ' . OUTRO . '))');
$pedir = static function (string $caminho, array $post = array(), string $falha = '', array $arquivos = array(), string $query = '') use ($banco, $c031, $dados): array {
    $conexao = $falha === '' ? $banco : new BancoQueFalha($banco, $falha);
    [, $resposta] = pedirJson('est', 'notasrecebidas', $caminho, $query, $post, true, array(21, 189), $conexao, array('empresaAtual' => ID, 'C031' => $c031), arquivos: $arquivos, dados: $dados);
    exigir($falha === '' || $conexao->falhou, $caminho . ': o SQL com "' . $falha . '" não chegou a rodar: ' . json_encode($resposta));
    return is_array($resposta) ? $resposta : array('resposta' => $resposta);
};
$fazer = static function (string $caminho, array $post = array(), array $arquivos = array(), string $query = '') use ($pedir): array {
    $r = $pedir($caminho, $post, '', $arquivos, $query);
    exigir(($r['ok'] ?? false) === true, $caminho . ' ' . json_encode($post) . ': ' . json_encode($r, JSON_UNESCAPED_UNICODE));
    return $r;
};
$recusar = static function (string $caminho, array $post, string $frase, string $falha = '') use ($pedir): void {
    $r = $pedir($caminho, $post, $falha);
    exigir(($r['ok'] ?? false) === false && str_contains((string) ($r['geral'] ?? ''), $frase), $caminho . ' devia recusar com "' . $frase . '": ' . json_encode($r, JSON_UNESCAPED_UNICODE));
};
$xml = static function (string $numero, bool $itens = true) use ($dados): array {
    $det = '<det nItem="1"><prod><cProd>FOR-A</cProd><cEAN>SEM GTIN</cEAN><xProd>PARAFUSO</xProd><NCM>73181500</NCM><CFOP>5102</CFOP><uCom>PC</uCom><qCom>10.0000</qCom><vUnCom>20.0000</vUnCom><vProd>200.00</vProd></prod><imposto>'
        . '<ICMS><ICMS00><orig>0</orig><CST>00</CST><modBC>3</modBC><vBC>200.00</vBC><pICMS>18.00</pICMS><vICMS>36.00</vICMS><vBCFCP>200.00</vBCFCP><pFCP>2.00</pFCP><vFCP>4.00</vFCP></ICMS00></ICMS>'
        . '<IPI><IPITrib><CST>50</CST><vBC>200.00</vBC><pIPI>10.00</pIPI><vIPI>20.00</vIPI></IPITrib></IPI>'
        . '<PIS><PISAliq><CST>01</CST><vBC>200.00</vBC><pPIS>1.65</pPIS><vPIS>3.30</vPIS></PISAliq></PIS><COFINS><COFINSAliq><CST>01</CST><vBC>200.00</vBC><pCOFINS>7.60</pCOFINS><vCOFINS>15.20</vCOFINS></COFINSAliq></COFINS>'
        . '<IBSCBS><CST>000</CST><cClassTrib>000001</cClassTrib><gIBSCBS><vBC>200.00</vBC><gIBSUF><pIBSUF>0.1000</pIBSUF><vIBSUF>0.20</vIBSUF></gIBSUF><gIBSMun><pIBSMun>0.0000</pIBSMun><vIBSMun>0.00</vIBSMun></gIBSMun><vIBS>0.20</vIBS>'
        . '<gCBS><pCBS>0.9000</pCBS><vCBS>1.80</vCBS></gCBS></gIBSCBS></IBSCBS></imposto></det>'
        // O item isento: o XML não traz alíquota nem base de ICMS, IPI, PIS e COFINS.
        . '<det nItem="2"><prod><cProd>FOR-B</cProd><cEAN>SEM GTIN</cEAN><xProd>PORCA</xProd><NCM>73181600</NCM><CFOP>5102</CFOP><uCom>PC</uCom><qCom>5.0000</qCom><vUnCom>10.0000</vUnCom><vProd>50.00</vProd></prod><imposto>'
        . '<ICMS><ICMS40><orig>0</orig><CST>40</CST></ICMS40></ICMS><PIS><PISNT><CST>07</CST></PISNT></PIS><COFINS><COFINSNT><CST>07</CST></COFINSNT></COFINS></imposto></det>';
    $conteudo = '<?xml version="1.0" encoding="UTF-8"?><nfeProc><NFe><infNFe><ide><nNF>' . $numero . '</nNF><serie>1</serie><dhEmi>' . date('Y-m-d') . 'T10:00:00-03:00</dhEmi><finNFe>1</finNFe><natOp>VENDA</natOp></ide>'
        . '<emit><CNPJ>99888777000166</CNPJ><xNome>FORNECEDOR TESTE</xNome></emit><dest><CNPJ>11222333000181</CNPJ></dest>' . $det
        . '<total><ICMSTot><vBC>200.00</vBC><vICMS>36.00</vICMS><vFCP>4.00</vFCP><vBCST>0.00</vBCST><vST>0.00</vST><vProd>250.00</vProd><vFrete>0.00</vFrete><vSeg>0.00</vSeg><vDesc>0.00</vDesc><vIPI>20.00</vIPI><vPIS>3.30</vPIS>'
        . '<vCOFINS>15.20</vCOFINS><vOutro>0.00</vOutro><vNF>270.00</vNF></ICMSTot><IBSCBSTot><vBCIBSCBS>200.00</vBCIBSCBS><gIBS><gIBSUF><vIBSUF>0.20</vIBSUF></gIBSUF><vIBS>0.20</vIBS></gIBS><gCBS><vCBS>1.80</vCBS></gCBS></IBSCBSTot></total>'
        . '<transp><modFrete>9</modFrete></transp><cobr><dup><nDup>001</nDup><dVenc>' . date('Y-m-d', strtotime('+30 days')) . '</dVenc><vDup>135.00</vDup></dup>'
        . '<dup><nDup>002</nDup><dVenc>' . date('Y-m-d', strtotime('+60 days')) . '</dVenc><vDup>135.00</vDup></dup></cobr></infNFe></NFe>'
        . '<protNFe><infProt><tpAmb>1</tpAmb><chNFe>' . str_pad($numero, 44, '3526', STR_PAD_LEFT) . '</chNFe><dhRecbto>' . date('Y-m-d') . 'T10:05:00-03:00</dhRecbto><nProt>1352600' . $numero . '</nProt><cStat>100</cStat><xMotivo>Autorizado</xMotivo></infProt></protNFe></nfeProc>';
    file_put_contents($dados . '/' . $numero . '.xml', $conteudo);
    return array('xml' => array('nome' => $numero . '.xml', 'origem' => $dados . '/' . $numero . '.xml'));
};
$importar = static function (string $numero, string $itens = 'S') use ($fazer, $xml, $valor): string {
    $fazer('comando/importarXml', array('aba' => '', 'incluirItens' => $itens), $xml($numero));
    $id = $valor("SELECT T013_Id FROM T013 WHERE T013_C004_Id = " . ID . " AND T013_Numero_Nota_Fiscal = '" . $numero . "'");
    exigir((int) $id > 0, 'a nota ' . $numero . ' ficou gravada');
    return $id;
};
$itemDe = static fn (string $nota, string $codigo): string => $valor("SELECT T014_Id FROM T014 WHERE T014_T013_Id = " . $nota . " AND T014_Codigo_Produto = '" . $codigo . "'");
/** O retrato do que a finalização mexe, para provar que a recusa e a volta não deixam rastro. */
$retrato = static function (string $nota) use ($cru): string {
    $tudo = array();
    foreach (array(
        'SELECT * FROM T013 WHERE T013_Id = ' . $nota, 'SELECT * FROM T014 WHERE T014_T013_Id = ' . $nota, 'SELECT * FROM T001 WHERE T001_C004_Id = ' . ID, 'SELECT * FROM T015 WHERE T015_C004_Id = ' . ID,
        'SELECT * FROM T224 WHERE T224_C004_Id = ' . ID, 'SELECT * FROM T225 WHERE T225_C004_Id = ' . ID, 'SELECT * FROM T066 WHERE T066_Id IN (' . ID . ', ' . OUTRO . ')',
        'SELECT * FROM D009 WHERE D009_C004_Id = ' . ID, 'SELECT * FROM D083 WHERE D083_D024_Id = ' . ID, 'SELECT * FROM T241 WHERE T241_D024_Id = ' . ID, 'SELECT * FROM C004 WHERE C004_Id = ' . ID,
    ) as $sql) {
        $tudo[$sql] = $cru->query($sql)->fetch_all(MYSQLI_ASSOC);
    }
    return json_encode($tudo, JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRETTY_PRINT);
};
$saldos = 'SELECT (SELECT D009_Quantidade_Estoque FROM D009 WHERE D009_Id = ' . ID . '), (SELECT T066_Quantidade_Estoque FROM T066 WHERE T066_Id = ' . ID . '),'
    . ' (SELECT D009_Quantidade_Estoque FROM D009 WHERE D009_Id = ' . OUTRO . '), (SELECT T066_Quantidade_Estoque FROM T066 WHERE T066_Id = ' . OUTRO . ')';

// 1. O XML e os campos fiscais.
$nota = $importar('5001');
$t013 = ' FROM T013 LEFT JOIN T013A ON T013A_T013_Id = T013_Id WHERE T013_Id = ' . $nota;
$confere('SELECT T013_D024_Id, T013_D006_Id, T013_Valor_Total, T013_Valor_Total_Produtos, T013_Valor_Total_IPI, T013_Valor_Total_ICMS, T013_Valor_Total_Base_ICMS, T013_Valor_Total_FCP, T013_Valor_Total_PIS,'
    . ' T013_Valor_Total_COFINS, T013_Serie, T013_Flag_Finalidade_NFe, T013A_Valor_Total_Base_CBS_IBS, T013A_Valor_Total_CBS, T013A_Valor_Total_IBS' . $t013,
    ID . '|' . ID . '|270|250|20|36|200|4|3.3|15.2|1|1|200|1.8|0.2', 'os totais fiscais do cabeçalho');
$itemA = $itemDe($nota, 'FOR-A');
$itemB = $itemDe($nota, 'FOR-B');
$fiscais = 'SELECT T014_D009_Id, T014_Quantidade, T014_Valor_Custo_Unitario, T014_Valor_Total_Custo, T014_Valor_Base_ICMS, T014_Aliquota_ICMS, T014_Valor_ICMS, T014_Aliquota_IPI, T014_Valor_IPI, T014_Valor_PIS, T014_Valor_COFINS,'
    . ' T014_Valor_FCP, T014A_Situacao_Tributaria_CBS_IBS, T014A_Valor_CBS, T014A_Valor_IBS_UF, T014_Valor_Custo_Final_Unitario, T014_Valor_Total_Custo_Final FROM T014 JOIN T014A ON T014A_T014_Id = T014_Id WHERE T014_Id = ';
$confere($fiscais . $itemA, ID . '|10|20|200|200|18|36|10|20|3.3|15.2|4|000|1.8|0.2|22|220', 'o item tributado');
$confere($fiscais . $itemB, '0|5|10|50|0|0|0|0|0|0|0|0||0|0|10|50', 'o item isento, sem alíquota no XML');
$confere('SELECT COUNT(*), SUM(T154_Valor_Parcela), MIN(T154_Prazos_Dias), MAX(T154_Prazos_Dias) FROM T154 WHERE T154_T013_Id = ' . $nota, '2|270|30|60', 'as parcelas do XML');
exigir((string) $valor('SELECT @@SESSION.sql_mode') === 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION', 'o modo estrito volta depois de importar');

// As fichas gravam de volta o que mostram, mais o campo fiscal mudado, e os totais acompanham.
$ficha = static function (string $caminho, string $id, array $muda) use ($banco, $c031, $fazer): void {
    [, $aberta] = pedirJson('est', 'notasrecebidas', $caminho, 'acaoId=' . $id, permissoes: array(21, 189), banco: $banco, hardness: array('empresaAtual' => ID, 'C031' => $c031));
    $campos = $aberta['campos'] ?? array();
    exigir($campos !== array(), 'a ficha abre: ' . $caminho);
    $fazer($caminho, $muda + array_column($campos, 'valor', 'id'), array(), 'acaoId=' . $id);
};
$ficha('filha/produtos/' . $nota . '/form', $itemA, array('T014_Aliquota_ICMS' => '12,00'));
$confere('SELECT T014_Aliquota_ICMS, T014_Quantidade, T014_Valor_Custo_Unitario, T014_Valor_IPI, T014_D009_Id FROM T014 WHERE T014_Id = ' . $itemA, '12|10|20|20|' . ID, 'a alíquota mudada na ficha do item');
$ficha('filha/produtos/' . $nota . '/form', $itemA, array('T014_Aliquota_ICMS' => '18,00'));
$ficha('form', $nota, array('T013_Observacao_1' => 'CONFERIDA'));
$confere('SELECT T013_Observacao_1, T013_Valor_Total, T013_Valor_Total_ICMS, T013_Data_Emissao = CURDATE()' . $t013, 'CONFERIDA|270|36|1', 'o cabeçalho gravado pela ficha');
$fazer('comando/totalizar', array('chave' => $nota));
$confere('SELECT T013_Valor_Total, T013_Valor_Total_Produtos, T013_Valor_Total_ICMS, T013_Valor_Total_IPI' . $t013, '270|250|36|20', 'os totais recalculados');

// 2. Os itens ligados à OC, compras, estoque e financeiro.
$recusar('comando/estoque', array('chave' => $nota), Finalizar::ANTES_ESTOQUE);
$recusar('comando/compras', array('chave' => $nota), Finalizar::SEM_OC);
$fazer('filha/oc/' . $nota . '/comando/alterar', array('item' => ID, 'quantidade' => '10'));
$confere('SELECT T225A_Quantidade_Recebida FROM T225A WHERE T225A_T225_Id = ' . ID, '10', 'a quantidade marcada na OC');
$fazer('filha/oc/' . $nota . '/comando/concluir');
$confere('SELECT T014_T225_Id, T014_Flag_Divergencia, (SELECT T225_Flag_Autorizado FROM T225 WHERE T225_Id = ' . ID . '), (SELECT T225A_Quantidade_Recebida FROM T225A WHERE T225A_T225_Id = ' . ID . ') FROM T014 WHERE T014_Id = ' . $itemA,
    ID . '|N|S|0', 'o item da nota ligado ao da OC');
// O item sem código do fornecedor: escolhe o produto e a OC, desfaz e refaz.
$ligarB = static function (string $nota, string $item) use ($fazer): void {
    $fazer('filha/produtos/' . $nota . '/comando/associar', array('chave' => $item, 'D009_Id' => OUTRO, 'T008_Id' => '', 'T225_Id' => OUTRO));
};
$ligarB($nota, $itemB);
$confere('SELECT T014_D009_Id, T014_T225_Id, T225_Quantidade_Recebida FROM T014 JOIN T225 ON T225_Id = T014_T225_Id WHERE T014_Id = ' . $itemB, OUTRO . '|' . OUTRO . '|5', 'o produto e a OC do item sem código');
$fazer('filha/produtos/' . $nota . '/comando/desvincular', array('chave' => $itemB, 'T225_Id' => OUTRO));
$confere('SELECT T014_T225_Id, (SELECT T225_Quantidade_Recebida FROM T225 WHERE T225_Id = ' . OUTRO . ') FROM T014 WHERE T014_Id = ' . $itemB, '0|0', 'o item desvinculado da OC');
$ligarB($nota, $itemB);
$cru->query("UPDATE T225 SET T225_Flag_Autorizado = 'S' WHERE T225_Id = " . OUTRO); // o comprador autoriza a divergência na OC

$fazer('comando/compras', array('chave' => $nota));
$confere('SELECT T013_Flag_Travar_Nota, T013_Numero_Controle, (SELECT C004_Ultimo_Numero_Controle FROM C004 WHERE C004_Id = ' . ID . '), (SELECT GROUP_CONCAT(T224_Flag_Status ORDER BY T224_Id) FROM T224 WHERE T224_C004_Id = ' . ID . ')'
    . ' FROM T013 WHERE T013_Id = ' . $nota, 'S|41|41|8,8', 'compras finalizada');
$confere('SELECT GROUP_CONCAT(T014_T066_Id ORDER BY T014_Id) FROM T014 WHERE T014_T013_Id = ' . $nota, ID . ',' . OUTRO, 'a única locação de cada produto');
$recusar('comando/compras', array('chave' => $nota), Finalizar::JA_COMPRAS);

// 3 e 6. A leitura ou a gravação que falha no meio não deixa nada pela metade.
$sem = static function (string $caminho, array $post, string $nota, array $trechos) use ($recusar, $retrato): void {
    $antes = $retrato($nota);
    foreach ($trechos as $trecho => $frase) {
        $recusar($caminho, $post, $frase, $trecho);
        $depois = $retrato($nota);
        exigir($depois === $antes, $caminho . ' com falha em "' . $trecho . '" deixou rastro: ' . implode(' / ', array_diff(explode("\n", $depois), explode("\n", $antes))));
    }
};
$sem('comando/estoque', array('chave' => $nota), $nota, array(
    'fx_estoque_itens' => Nota::LEITURA, 'fx_estoque_ja' => Nota::LEITURA, 'fx_val_locacao' => Nota::LEITURA, 'fx_ver_cfop' => Nota::LEITURA, 'fx_estoque_faltou' => Nota::LEITURA, 'fx_estoque_oc' => Nota::LEITURA,
    'INSERT INTO T001A' => Nota::FALHA, "T013_Flag_Estoque_Finalizado = 'S', T013_Data" => Nota::FALHA, 'UPDATE T224' => Nota::FALHA, 'UPDATE D009 ' => 'produto', 'UPDATE T066' => 'locação',
));

$fazer('comando/estoque', array('chave' => $nota));
$razao = 'SELECT T001_D009_Id, T001_T066_Id, T001_D004_Id, T001_D024_Id, T001_C004_Id, T001_Flag_Operacao, T001_Quantidade, T001_Valor_Preco_Unitario, T001_Valor_Custo_Unitario, T001_Quantidade_Saldo,'
    . ' ROUND(T001_Valor_Custo_Medio_Unitario, 4), T001_Valor_ICMS, T001_Valor_IPI, T001_Descricao_Operacao, T001_Data_Lancamento = CURDATE(), T001A_Valor_CBS, T001A_Valor_IBS FROM T001 JOIN T001A ON T001A_T001_Id = T001_Id WHERE T001_T014_Id = ';
$confere($razao . $itemA, implode('|', array(ID, ID, ID, ID, ID, 'E', 10, 20, 22, 110, 15.6364, 3.6, 2, 'NF-5001', 1, 0.18, 0.02)), 'o razão do item A: quantidade, custo com IPI e custo médio');
$confere($razao . $itemB, implode('|', array(OUTRO, OUTRO, OUTRO, ID, ID, 'E', 5, 10, 10, 5, 10, 0, 0, 'NF-5001', 1, 0, 0)), 'o razão do item B');
$confere($saldos, '110|110|5|5', 'o saldo depois da entrada');
$confere('SELECT T013_Flag_Estoque_Finalizado, DATE(T013_Data_Entrada_Estoque) = CURDATE(), T013A_Flag_Escritura_Sped_Contribuicoes' . $t013, 'S|1|S', 'a nota com o estoque finalizado');
$confere('SELECT GROUP_CONCAT(T224_Flag_Status ORDER BY T224_Id) FROM T224 WHERE T224_C004_Id = ' . ID, '9,10', 'a OC parcial e a OC toda recebida');
$confere('SELECT D083_Codigo_Produto_Fornecedor, D083_Flag_Fornecedor FROM D083 WHERE D083_D001_Id = ' . OUTRO, 'FOR-B|S', 'o código do fornecedor aprendido');
$confere("SELECT GROUP_CONCAT(D009A_Flag_Atualizar_Estoque) FROM D009A WHERE D009A_D009_Id IN (" . ID . ', ' . OUTRO . ')', 'S,S', 'o custo do cadastro marcado para o processo automático');
$recusar('comando/estoque', array('chave' => $nota), Finalizar::JA_ESTOQUE);

$sem('comando/financeiro', array('chave' => $nota), $nota, array(
    'fx_fin_sem_contas' => Nota::LEITURA, 'fx_fin_parcelas' => Nota::LEITURA, 'fx_fin_d014' => Nota::LEITURA, "T013_Flag_Financeiro_Finalizado = 'S'" => Nota::FALHA,
));
$fazer('comando/financeiro', array('chave' => $nota));
$confere("SELECT GROUP_CONCAT(CONCAT_WS('/', T015_Numero_Duplicata, T015_Numero_Parcela, T015_Total_Parcelas, ROUND(T015_Valor_Duplicata, 2), ROUND(T015_Valor_Total, 2), DATEDIFF(T015_Data_Vencimento, CURDATE()), T015_D024_Id, T015_D014_Id,"
    . " T015_D032_Id, T015_D073_Id, T015_Data_Pagamento) ORDER BY T015_Numero_Parcela) FROM T015 WHERE T015_T013_Id = " . $nota,
    '5001A/1/2/135.00/135.00/30/' . ID . '/' . ID . '/77/5/0000-00-00,5001B/2/2/135.00/135.00/60/' . ID . '/' . ID . '/77/5/0000-00-00', 'os títulos a pagar');
$confere('SELECT T013_Flag_Financeiro_Finalizado, DATE(T013_Data_Financeiro) = CURDATE()' . $t013, 'S|1', 'a nota com o financeiro finalizado');
$recusar('comando/financeiro', array('chave' => $nota), Finalizar::JA_FINANCEIRO);
$recusar('comando/excluir', array('chave' => $nota), Finalizar::JA_COMPRAS);
$fazer('comando/reprocessar', array('chave' => $nota));
$confere($saldos, '110|110|5|5', 'reprocessar não muda o saldo certo');

// 4. Cancelar e reverter.
$recusar('comando/reverter', array('chave' => $nota), Finalizar::NAO_CANCELADA);
$cru->query('UPDATE T015 SET T015_Data_Pagamento = CURDATE() WHERE T015_T013_Id = ' . $nota . ' AND T015_Numero_Parcela = 1');
$recusar('comando/cancelar', array('chave' => $nota, 'motivo' => 'TESTE'), 'baixados');
$cru->query("SET SESSION sql_mode = ''");
$cru->query("UPDATE T015 SET T015_Data_Pagamento = '0000-00-00' WHERE T015_T013_Id = " . $nota);
$cru->query("INSERT INTO T289 (T289_T014_Id, T289_D009_Id) VALUES (" . $itemA . ', ' . ID . ')'); // a sobra que o reprocessamento completo do legado grava
$cru->query("INSERT INTO T002 (T002_T013_Id, T002_C004_Id, T002_D024_Id) VALUES (" . $nota . ', ' . ID . ', ' . ID . ')');
exigir($cru->errno === 0, 'T289 e T002: ' . $cru->error);
$cru->query(ESTRITO);
$sem('comando/cancelar', array('chave' => $nota, 'motivo' => 'TESTE'), $nota, array(
    'fx_cancelar_oc' => Nota::FALHA, 'fx_cancelar_pagar' => Nota::LEITURA, "T001_Flag_Operacao = 'C'" => Nota::FALHA, 'fx_reprocessa' => Nota::LEITURA, 'UPDATE D009 ' => 'produto',
));
$recusar('comando/cancelar', array('chave' => $nota, 'motivo' => ' '), Finalizar::MOTIVO);
$fazer('comando/cancelar', array('chave' => $nota, 'motivo' => 'TESTE'));
$confere($saldos, '100|100|0|0', 'o saldo volta com o cancelamento');
$confere('SELECT T013_Flag_Cancelada, T013_Observacao_Cancelamento, T013_Valor_Total, (SELECT GROUP_CONCAT(DISTINCT T001_Flag_Operacao) FROM T001 WHERE T001_T013_Id = T013_Id),'
    . ' (SELECT SUM(T015_Valor_Total) FROM T015 WHERE T015_T013_Id = T013_Id), (SELECT GROUP_CONCAT(DISTINCT T015_Flag_Cancelada) FROM T015 WHERE T015_T013_Id = T013_Id),'
    . ' (SELECT GROUP_CONCAT(T224_Flag_Status ORDER BY T224_Id) FROM T224 WHERE T224_C004_Id = ' . ID . '), (SELECT SUM(T014_T225_Id) FROM T014 WHERE T014_T013_Id = T013_Id)' . $t013, 'S|TESTE|0|C|0|S|3,3|0', 'a nota cancelada');
$sem('comando/reverter', array('chave' => $nota), $nota, array('fx_reverter_total' => Nota::LEITURA, 'fx_reverter_itens' => Nota::FALHA, 'DELETE FROM T001' => Nota::FALHA, 'DELETE FROM T002' => Nota::FALHA));
$fazer('comando/reverter', array('chave' => $nota));
$confere('SELECT (SELECT COUNT(*) FROM T001 WHERE T001_T013_Id = ' . $nota . '), (SELECT COUNT(*) FROM T289 WHERE T289_T014_Id = ' . $itemA . '), (SELECT COUNT(*) FROM T015 WHERE T015_T013_Id = ' . $nota . '),'
    . ' (SELECT COUNT(*) FROM T002 WHERE T002_T013_Id = ' . $nota . ')', '0|0|0|0', 'reverter apaga o T001, o T289, o T015 e o T002');
$confere('SELECT T013_Flag_Cancelada, T013_Flag_Travar_Nota, T013_Flag_Estoque_Finalizado, T013_Flag_Financeiro_Finalizado, T013_Valor_Total, (SELECT GROUP_CONCAT(DISTINCT T014_Flag_Cancelada) FROM T014 WHERE T014_T013_Id = T013_Id)' . $t013,
    'N|N|N|N|270|N', 'a nota reaberta');
$confere($saldos, '100|100|0|0', 'o saldo depois de reverter');
// A nota reaberta finaliza de novo, uma vez só.
$fazer('filha/oc/' . $nota . '/comando/definir');
$confere('SELECT GROUP_CONCAT(T225A_Quantidade_Recebida ORDER BY T225A_T225_Id) FROM T225A WHERE T225A_T225_Id IN (' . ID . ', ' . OUTRO . ')', '20.000,5.000', 'definir marca todo o pendente');
$fazer('filha/oc/' . $nota . '/comando/concluir');
$fazer('comando/compras', array('chave' => $nota));
$fazer('comando/estoque', array('chave' => $nota));
$confere($saldos, '110|110|5|5', 'a segunda finalização soma uma vez só');
$confere('SELECT COUNT(*) FROM T001 WHERE T001_T013_Id = ' . $nota, '2', 'uma linha do razão por item');

// 3. A nota sem itens não finaliza.
$vazia = $importar('5002', 'N');
$confere('SELECT COUNT(*) FROM T014 WHERE T014_T013_Id = ' . $vazia, '0', 'o XML importado sem os itens');
$recusar('comando/compras', array('chave' => $vazia), Finalizar::SEM_ITENS);
$cru->query("UPDATE T013 SET T013_Flag_Travar_Nota = 'S' WHERE T013_Id = " . $vazia);
$recusar('comando/estoque', array('chave' => $vazia), Finalizar::SEM_ITENS);
$confere('SELECT T013_Flag_Estoque_Finalizado FROM T013 WHERE T013_Id = ' . $vazia, 'N', 'a nota sem itens continua aberta no estoque');
$cru->query("UPDATE T013 SET T013_Flag_Travar_Nota = 'N' WHERE T013_Id = " . $vazia);

// 5. Excluir: a nota com vínculo fica inteira, a sem vínculo sai com tudo o que é dela.
$sem('comando/excluir', array('chave' => $vazia), $vazia, array('fx_vinculo' => Nota::LEITURA, 'DELETE FROM T154' => Nota::FALHA));
$fazer('comando/excluir', array('chave' => $vazia));
$confere('SELECT (SELECT COUNT(*) FROM T013 WHERE T013_Id = ' . $vazia . '), (SELECT COUNT(*) FROM T013A WHERE T013A_T013_Id = ' . $vazia . '), (SELECT COUNT(*) FROM T154 WHERE T154_T013_Id = ' . $vazia . ')', '0|0|0', 'a nota excluída');
$outra = $importar('5003');
$itemOutra = $itemDe($outra, 'FOR-A');
$cru->query("SET SESSION sql_mode = ''");
$cru->query('INSERT INTO T289 (T289_T014_Id, T289_D009_Id) VALUES (' . $itemOutra . ', ' . ID . ')');
$cru->query(ESTRITO);
$antes = $retrato($outra);
$recusar('comando/excluir', array('chave' => $outra), 'T289');
exigir($retrato($outra) === $antes, 'a nota com item vinculado fica inteira');
$cru->query('DELETE FROM T289 WHERE T289_T014_Id = ' . $itemOutra);
$fazer('filha/produtos/' . $outra . '/comando/duplicar', array('chave' => $itemOutra));
$confere('SELECT COUNT(*), SUM(T014_Quantidade), MAX(T014_Id_Duplicado) FROM T014 WHERE T014_T013_Id = ' . $outra . " AND T014_Codigo_Produto = 'FOR-A'", '2|20|' . $itemOutra, 'o item duplicado');
$fazer('comando/excluir', array('chave' => $outra));
$confere('SELECT (SELECT COUNT(*) FROM T013 WHERE T013_Id = ' . $outra . '), (SELECT COUNT(*) FROM T014 WHERE T014_T013_Id = ' . $outra . '), (SELECT COUNT(*) FROM T014A WHERE T014A_T014_Id = ' . $itemOutra . ')', '0|0|0', 'a nota com itens excluída');

// Receber a nota que a matriz emitiu: o CFOP pelo mapa e o produto da matriz trocado pelo desta empresa.
$cru->query("SET SESSION sql_mode = ''");
$por('D006', array('Id' => OUTRO, 'Codigo_CFOP' => '5.152', 'Flag_Entrada_Saida' => 'S', 'Flag_Venda_Compra_Outros' => 'T'));
$por('T007', array('Id' => ID, 'C004_Id' => OUTRO, 'D024_Id' => OUTRO, 'D006_Id' => OUTRO, 'Numero_Nota_Fiscal' => 7001, 'Data_Emissao' => date('Y-m-d'), 'Valor_Total' => 60, 'Valor_Total_Produtos' => 60, 'Flag_Cancelada' => 'N', 'Flag_Emitida_Recebida' => 'E'));
$por('T008', array('Id' => ID, 'T007_Id' => ID, 'C004_Id' => OUTRO, 'D009_Id' => 990012, 'Quantidade' => 3, 'Valor_Preco_Unitario' => 20, 'Valor_Preco_Sem_Desconto_Unitario' => 20, 'Valor_Total_Preco_Sem_Desconto' => 60));
$por('T007', array('Id' => OUTRO, 'C004_Id' => ID, 'D024_Id' => ID, 'D006_Id' => OUTRO, 'Numero_Nota_Fiscal' => 7002, 'Data_Emissao' => date('Y-m-d'), 'Flag_Cancelada' => 'N'));
$por('T008', array('Id' => OUTRO, 'T007_Id' => OUTRO, 'C004_Id' => ID, 'D009_Id' => ID, 'Quantidade' => 4, 'Valor_Preco_Unitario' => 7, 'Codigo_Produto' => 'PROD-A'));
$cru->query(ESTRITO);
$recebida = (string) ($fazer('comando/receber', array('aba' => 'internos', 'origem' => ID))['chave'] ?? '');
exigir(ctype_digit($recebida), 'a chave da nota recebida: ' . $recebida);
$confere('SELECT T013_Numero_Nota_Fiscal, T013_D024_Id, T013_D006_Id, T013_C004_Id, T013_Valor_Total, T013_Flag_Travar_Nota FROM T013 WHERE T013_Id = ' . $recebida, '7001|' . ID . '|' . ID . '|' . ID . '|60|N', 'a nota da matriz');
$confere('SELECT T014_D009_Id, T014_C004_Id, T014_D006_Id, T014_Quantidade, T014_Valor_Custo_Unitario, T014_Valor_Total_Custo, T014_Codigo_Produto FROM T014 WHERE T014_T013_Id = ' . $recebida, ID . '|' . ID . '|' . ID . '|3|20|60|PROD-A', 'o item da nota da matriz');
$recusar('comando/receber', array('aba' => 'internos', 'origem' => ID), Recebimentos::JA_RECEBIDA);

// Os itens de uma nota emitida: a quantidade acima do saldo zera a marca; a que cabe entra como item.
$nf = 'filha/notas/' . $recebida . '/comando/';
$fazer($nf . 'alterar', array('item' => OUTRO, 'quantidade' => '2'));
$recusar($nf . 'alterar', array('item' => OUTRO, 'quantidade' => '9'), Origem::SALDO_NF);
$confere('SELECT T086_Quantidade FROM T086 WHERE T086_T013_Id = ' . $recebida, '0', 'a marca acima do saldo volta a zero');
$fazer($nf . 'alterar', array('item' => OUTRO, 'quantidade' => '2'));
$fazer($nf . 'incluir');
$confere('SELECT T014_D009_Id, T014_Quantidade, T014_Valor_Custo_Unitario, T014_Valor_Total_Custo, (SELECT COUNT(*) FROM T086 WHERE T086_T013_Id = T014_T013_Id) FROM T014 WHERE T014_T008_Id = ' . OUTRO, ID . '|2|7|14|0', 'o item vindo da nota emitida');

// 5. Concluir a OS: a T128_Gravar_Totalizacao não existe na Base local (o Hardness chama a mesma, EST004.php:6737).
// A conclusão recusa e desfaz. Quando a rotina entrar na base, trocar por $fazer e conferir T014_T129_Id.
$cru->query("SET SESSION sql_mode = ''");
$por('T128', array('Id' => ID, 'C004_Id' => ID, 'D024_Id' => ID, 'Data_Emissao' => date('Y-m-d'), 'Flag_Cancelada' => 'N', 'Flag_Estoque_Processado' => 'S'));
$por('T129', array('Id' => ID, 'T128_Id' => ID, 'D009_Id' => ID, 'Quantidade' => 13, 'Valor_Custo_Unitario' => 20, 'Flag_Cancelada' => 'N'));
$cru->query(ESTRITO);
$daOs = $importar('5004');
// T129_Quantidade_Pendente_3 só enxerga a OS que já tem um item em nota aberta.
$cru->query('UPDATE T014 SET T014_T129_Id = ' . ID . ' WHERE T014_T013_Id = ' . $recebida . ' AND T014_Quantidade = 3');
$fazer('filha/os/' . $daOs . '/comando/definir');
$confere('SELECT T129_Quantidade_Recebida FROM T129 WHERE T129_Id = ' . ID, '10', 'a OS marcada com o pendente');
$sem('filha/os/' . $daOs . '/comando/concluir', array(), $daOs, array('CALL T128_Gravar_Totalizacao' => Nota::FALHA));
$recusar('filha/os/' . $daOs . '/comando/concluir', array(), Nota::FALHA);
$confere('SELECT T129_Quantidade_Recebida, (SELECT COUNT(*) FROM T014 WHERE T014_T129_Id = T129_Id) FROM T129 WHERE T129_Id = ' . ID, '10|1', 'a OS que não concluiu fica como estava');
exigir($valor('SELECT @@SESSION.sql_mode') === 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION', 'o modo estrito volta depois de tudo, com e sem falha');

echo "ok\n";
