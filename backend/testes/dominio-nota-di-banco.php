<?php

// Finalizar e desfazer a nota da D.I. (Fx\Dominio\Comex\EstoqueDaDi) contra um MariaDB de verdade, com as rotinas de
// totalização do Hardness: o saldo, o custo médio e a data de estoque da D.I., com e sem a entrada pelo botão.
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

use Fx\Dominio\Estoque\Historico;
use Fx\Dominio\Fiscal\EstornoDaFinalizacao;
use Fx\Dominio\Fiscal\FinalizacaoDaNota;
use Fx\Dominio\Fiscal\Nfe\Cancelamento;
use Fx\Dominio\Fiscal\Nfe\PortaDaSefaz;
use Fx\Framework\Banco\Mysqli;
use Fx\Framework\Contexto;

const ID = 990007;
$cru = new \mysqli('localhost', (string) (getenv('FX_BANCO_USUARIO') ?: 'root'), (string) getenv('FX_BANCO_SENHA'), (string) (getenv('FX_BANCO_NOME') ?: 'fixar'), 0, $socket);
$cru->set_charset('latin1');

$limpar = static function () use ($cru): void {
    $cru->query("SET SESSION sql_mode = ''");
    foreach (array('T001 WHERE T001_D009_Id', 'T118 WHERE T118_T007_Id', 'T008A WHERE T008A_T008_Id', 'T008 WHERE T008_Id', 'T007A WHERE T007A_T007_Id', 'T007 WHERE T007_Id', 'T055 WHERE T055_Id',
        'T075 WHERE T075_Id', 'T066 WHERE T066_D009_Id', 'D004 WHERE D004_Id', 'D009A WHERE D009A_D009_Id', 'D009 WHERE D009_Id', 'D049 WHERE D049_Id', 'D001 WHERE D001_Id', 'D005 WHERE D005_Id',
        'D037 WHERE D037_Id', 'D006 WHERE D006_Id', 'D059 WHERE D059_Id', 'D088 WHERE D088_Id', 'D027 WHERE D027_Id', 'D024 WHERE D024_Id', 'D030 WHERE D030_Id', 'C020 WHERE C020_C004_Id', 'C004 WHERE C004_Id') as $alvo) {
        $cru->query('DELETE FROM ' . $alvo . ' = ' . ID);
    }
};
$por = static function (string $tabela, array $linha) use ($cru): void {
    $cru->execute_query('INSERT INTO ' . $tabela . ' (' . implode(', ', array_map(static fn (string $c): string => $tabela . '_' . $c, array_keys($linha))) . ') VALUES ('
        . implode(', ', array_fill(0, count($linha), '?')) . ')', array_map('strval', array_values($linha)));
};
$um = static fn (string $sql): array => $cru->query($sql)->fetch_assoc() ?? array();
register_shutdown_function($limpar);

// 100 em estoque a 10,00, e a D.I. com 50 a 20,00: a entrada leva a 150 a 13,33. $botao = a linha IMP- que já entrou.
$banco = new Mysqli($cru);
$contexto = new Contexto(banco: $banco, empresa: ID, usuario: ID);
$montar = static function (array $cfop = array(), ?array $botao = null) use ($limpar, $por, $cru, $banco, $contexto): void {
    $limpar();
    $por('C004', array('Id' => ID, 'Nome_Empresa' => 'EMPRESA TESTE', 'Cnpj' => '11.222.333/0001-81', 'Codigo_Regime_Tributario' => 3, 'Ultimo_Numero_Nota_Fiscal_Eletronica' => '100', 'Ultimo_Numero_Serie_NFE' => '1'));
    $por('C020', array('C004_Id' => ID, 'Casas_Decimais_Quantidade' => 2));
    $por('D030', array('Id' => ID, 'Nome_Pais' => 'CHINA', 'Codigo_Pais' => '1600'));
    $por('D024', array('Id' => ID, 'D030_Id' => ID, 'Nome_Empresa' => 'EXPORTADOR TESTE'));
    $por('D059', array('Id' => ID, 'Codigo_ST' => '00'));
    $por('D088', array('Id' => ID, 'Codigo_ST' => '00'));
    $por('D006', $cfop + array('Id' => ID, 'D059_Id' => ID, 'D088_Id' => ID, 'Codigo_CFOP' => '3.102', 'Flag_Entrada_Saida' => 'E', 'Flag_Venda_Compra_Outros' => 'C', 'Flag_Estoque' => 'C', 'Flag_Gera_Contas' => 'N',
        'Flag_MMF' => 'N', 'Flag_Atualiza_Custo' => 'S', 'Flag_Estado' => 'I', 'Flag_Inativo' => 'N'));
    $por('D027', array('Id' => ID, 'Portador' => 'SEM PAGAMENTO', 'Tipo_Forma_Pagamento_NFCE' => '90'));
    $por('D037', array('Id' => ID, 'Unidade' => 'PC'));
    $por('D005', array('Id' => ID, 'Classificacao_Fiscal' => '84818099'));
    $por('D001', array('Id' => ID, 'D005_Id' => ID, 'Codigo_Produto' => 'DI1', 'Descricao_Produto' => 'Produto importado'));
    $por('D049', array('Id' => ID, 'D001_Id' => ID, 'D024_Id' => ID, 'Flag_Tipo' => 'RV'));
    $por('D009', array('Id' => ID, 'D049_Id' => ID, 'C004_Id' => ID));
    $por('D004', array('Id' => ID, 'C004_Id' => ID, 'Local' => 'A1', 'Flag_Somar_Estoque_Fisico' => 'S'));
    $por('T066', array('Id' => ID, 'D004_Id' => ID, 'D009_Id' => ID));
    $por('T075', array('Id' => ID, 'C004_Id' => ID, 'D024_Id' => ID, 'D006_Id' => ID, 'Numero_DI' => '2600012345'));
    $por('T055', array('Id' => ID, 'T075_Id' => ID, 'D009_Id' => ID, 'T066_Id' => ID, 'Codigo_Produto' => 'DI1', 'Quantidade' => 50, 'Valor_Custo_Final_Unitario' => 20));
    $historico = array('D009_Id' => ID, 'T066_Id' => ID, 'D004_Id' => ID, 'C004_Id' => ID, 'D006_Id' => 0, 'Codigo_Produto' => 'DI1', 'Flag_Operacao' => 'E');
    $por('T001', array('Quantidade' => 100, 'Descricao_Operacao' => 'ENTRADA TESTE', 'Data_Lancamento' => date('Y-m-d', strtotime('-9 days')), 'Valor_Custo_Unitario' => 10, 'Flag_Atualiza_Custo' => 'S') + $historico);
    if ($botao !== null) {
        $por('T001', $botao + array('Quantidade' => 50, 'Descricao_Operacao' => 'IMP-' . ID, 'T055_Id' => ID, 'Data_Lancamento' => date('Y-m-d', strtotime('-2 days')), 'Valor_Custo_Unitario' => 20, 'Flag_Atualiza_Custo' => 'S') + $historico);
        $cru->query("UPDATE T075 SET T075_Data_Estoque = '2026-12-01' WHERE T075_Id = " . ID);
    }
    $por('T007', array('Id' => ID, 'C004_Id' => ID, 'D024_Id' => ID, 'D006_Id' => ID, 'T075_Id' => ID, 'Numero_Nota_Fiscal' => '101', 'Serie' => '1', 'Flag_ACP' => 6, 'Flag_Cancelada' => 'N', 'Flag_Entrada_Saida' => 'E',
        'Flag_Finalidade_NFe' => 1, 'Flag_Expedicao' => 1, 'Data_Emissao' => date('Y-m-d'), 'Flag_Travar_Nota' => 'N', 'Ambiente_NFe' => 2, 'Empresa_Usuaria_Uf' => 'SP'));
    $cru->query('INSERT IGNORE INTO T007A (T007A_T007_Id) VALUES (' . ID . ')');
    $por('T008', array('Id' => ID, 'T007_Id' => ID, 'T055_Id' => ID, 'T066_Id' => ID, 'D009_Id' => ID, 'D005_Id' => ID, 'D037_Id' => ID, 'C004_Id' => ID, 'D006_Id' => ID, 'Codigo_Produto' => 'DI1',
        'Descricao_Produto' => 'Produto importado', 'Quantidade' => 50, 'Codigo_CFOP' => '3.102', 'Valor_Custo_Unitario' => 20, 'Valor_Preco_Sem_Desconto_Unitario' => 25, 'Valor_Preco_Unitario' => 25, 'Valor_Total_Preco' => 1250,
        'Valor_Total_Preco_Sem_Desconto' => 1250, 'Flag_Calculo_Manual' => 'S'));
    $por('T118', array('T007_Id' => ID, 'Numero_Parcela' => 1, 'Valor_Parcela' => 0, 'D027_Id' => ID));
    exigir($cru->errno === 0, 'fixture: ' . $cru->error);
    $cru->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES'"); // o banco() do framework é estrito
    exigir(Historico::reprocessarEntrada($banco, $contexto, (string) ID, PHP_INT_MAX) === null, 'o saldo de antes da nota');
};
$finalizar = static function (string $caso) use ($banco, $contexto, $cru): void {
    $motivo = FinalizacaoDaNota::gravar($contexto, $banco, (string) ID);
    exigir($motivo === null, $caso . ', finalizar: ' . $motivo . ' ' . $cru->error);
};
$desfazer = static function (string $caso) use ($banco, $contexto, $cru): void {
    $motivo = EstornoDaFinalizacao::desfazer($contexto, $banco, (string) ID);
    exigir($motivo === null, $caso . ', desfazer: ' . $motivo . ' ' . $cru->error);
};
/** O saldo do produto e da locação, o custo médio do cadastro, a data da D.I. e a linha da nota. */
$confere = static function (string $caso, float $saldo, float $custo, ?string $data, string $linha) use ($um): void {
    $v = $um('SELECT D009_Quantidade_Estoque AS saldo, T066_Quantidade_Estoque AS locacao, ROUND(D009_Valor_Custo_Medio_Unitario, 2) AS custo, T075_Data_Estoque AS data,'
        . " (SELECT CONCAT(T001_Flag_Operacao, T001_Flag_Atualiza_Custo) FROM T001 WHERE T001_T007_Id = T075_Id) AS linha FROM D009 JOIN T066 ON T066_Id = D009_Id JOIN T075 ON T075_Id = D009_Id WHERE D009_Id = " . ID);
    exigir(array((float) $v['saldo'], (float) $v['locacao'], (float) $v['custo'], $v['data'], (string) $v['linha']) === array($saldo, $saldo, $custo, $data, $linha), $caso . ': ' . json_encode($v));
};
$hoje = (string) $um('SELECT CURDATE() AS d')['d'];

// A nota dá a entrada: soma, leva o custo e marca a D.I.; desfeita, tudo volta; refeita, entra uma vez só.
$montar();
$finalizar('pela nota');
$confere('pela nota', 150.0, 13.33, $hoje, 'ES');
$desfazer('pela nota');
$confere('pela nota, desfeita', 100.0, 10.0, null, '');
$finalizar('refeita');
$finalizar('finalizada duas vezes');
$confere('refeita', 150.0, 13.33, $hoje, 'ES');

// Já entrou pelo botão: a nota fica no histórico sem somar quantidade nem custo, e desfazer não tira a entrada dele.
$montar(botao: array());
$finalizar('pelo botao');
$confere('pelo botao', 150.0, 13.33, '2026-12-01', 'NN');
$desfazer('pelo botao');
$confere('pelo botao, desfeita', 150.0, 13.33, '2026-12-01', '');

// O botão do Hardness entrava sem o custo: ele chega pela nota, e a quantidade não soma de novo.
$montar(botao: array('Flag_Atualiza_Custo' => 'N'));
$finalizar('botao do Hardness');
$v = $um('SELECT D009_Quantidade_Estoque AS saldo, D009_Valor_Custo_Ultima_Compra AS compra FROM D009 WHERE D009_Id = ' . ID);
exigir((float) $v['saldo'] === 150.0 && (float) $v['compra'] === 20.0, 'o custo chega pela nota: ' . json_encode($v));

// O item que o botão lançou sem creditar também não entra pela nota.
$montar(botao: array('Flag_Operacao' => 'N', 'Flag_Atualiza_Custo' => 'N'));
$finalizar('nao credita');
exigir($um('SELECT CONCAT(T001_Flag_Operacao, T001_Flag_Atualiza_Custo) AS linha FROM T001 WHERE T001_T007_Id = ' . ID)['linha'] === 'NN', 'o item que não credita fica fora');

// A entrada pelo botão que foi cancelada não conta, e a CFOP que não credita não marca a D.I.
$montar(botao: array('Flag_Operacao' => 'C'));
$finalizar('botao cancelado');
$confere('botao cancelado', 150.0, 13.33, $hoje, 'ES');
$montar(array('Flag_Estoque' => 'N', 'Flag_Atualiza_Custo' => 'N'));
$finalizar('CFOP que nao credita');
exigir($um('SELECT T075_Data_Estoque AS d FROM T075 WHERE T075_Id = ' . ID)['d'] === null, 'sem crédito a D.I. segue fora do estoque');

// Cancelar devolve o saldo e solta a D.I.; com a entrada pelo botão, ela fica. O protocolo já gravado dispensa a Sefaz.
$naoChama = static function (array $empresa): PortaDaSefaz {
    falhar('não devia ir à Sefaz');
};
foreach (array('nota' => array(null, 100.0, null), 'botao' => array(array(), 150.0, '2026-12-01')) as $caso => [$botao, $saldo, $data]) {
    $montar(botao: $botao);
    $finalizar('cancelar ' . $caso);
    $cru->query("UPDATE T007 SET T007_Numero_Protocolo_Nfe = '1', T007_Chave_Acesso_Nfe = '1', T007_Numero_Protocolo_Cancelamento_Nfe = '2' WHERE T007_Id = " . ID);
    $feito = Cancelamento::cancelar($banco, (string) ID, 'Cancelada no teste da D.I.', $naoChama, '');
    $v = $um('SELECT D009_Quantidade_Estoque AS saldo, T075_Data_Estoque AS data FROM D009 JOIN T075 ON T075_Id = D009_Id WHERE D009_Id = ' . ID);
    exigir($feito['ok'] && (float) $v['saldo'] === $saldo && $v['data'] === $data, 'cancelar ' . $caso . ': ' . json_encode(array($feito, $v)));
}

echo "ok\n";
