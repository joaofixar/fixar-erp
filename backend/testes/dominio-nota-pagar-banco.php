<?php

// Os títulos a pagar da nota emitida (Fx\Dominio\Financeiro\TitulosAPagarDaNota) contra um MariaDB de verdade, com o
// gatilho e as rotinas da T015: finalizar, reabrir, finalizar de novo, pagar em parte, reparcelar e cancelar.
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

use Fx\Dominio\Fiscal\EstornoDaFinalizacao;
use Fx\Dominio\Fiscal\FinalizacaoDaNota;
use Fx\Dominio\Fiscal\Nfe\Cancelamento;
use Fx\Dominio\Fiscal\Nfe\PortaDaSefaz;
use Fx\Framework\Banco\Mysqli;
use Fx\Framework\Contexto;

const ID = 990008;
$cru = new \mysqli('localhost', (string) (getenv('FX_BANCO_USUARIO') ?: 'root'), (string) getenv('FX_BANCO_SENHA'), (string) (getenv('FX_BANCO_NOME') ?: 'fixar'), 0, $socket);
$cru->set_charset('latin1');

$limpar = static function () use ($cru): void {
    $cru->query("SET SESSION sql_mode = ''");
    foreach (array('T019 WHERE T019_C004_Id', 'T015 WHERE T015_T007_Id', 'T001 WHERE T001_D009_Id', 'T118 WHERE T118_T007_Id', 'T008A WHERE T008A_T008_Id', 'T008 WHERE T008_Id', 'T007A WHERE T007A_T007_Id',
        'T007 WHERE T007_Id', 'T066 WHERE T066_D009_Id', 'D004 WHERE D004_Id', 'D009A WHERE D009A_D009_Id', 'D009 WHERE D009_Id', 'D049 WHERE D049_Id', 'D001 WHERE D001_Id', 'D005 WHERE D005_Id', 'D037 WHERE D037_Id',
        'D006 WHERE D006_Id', 'D014 WHERE D014_Id', 'D059 WHERE D059_Id', 'D088 WHERE D088_Id', 'D027 WHERE D027_Id', 'D024 WHERE D024_Id', 'D030 WHERE D030_Id', 'C020 WHERE C020_C004_Id', 'C004 WHERE C004_Id') as $alvo) {
        $cru->query('DELETE FROM ' . $alvo . ' = ' . ID);
    }
};
$por = static function (string $tabela, array $linha) use ($cru): void {
    $cru->execute_query('INSERT INTO ' . $tabela . ' (' . implode(', ', array_map(static fn (string $c): string => $tabela . '_' . $c, array_keys($linha))) . ') VALUES ('
        . implode(', ', array_fill(0, count($linha), '?')) . ')', array_map('strval', array_values($linha)));
};
register_shutdown_function($limpar);

$banco = new Mysqli($cru);
$c031 = array('gerarStContasPagar' => 'S', 'contaSTContasPagar' => '21', 'grupoSTContasPagar' => '22', 'portadorSTContasPagar' => '24', 'centroCustoSTContasPagar' => '23', 'prazoDiasVencimentoGnreST' => '5');
$contexto = new Contexto(banco: $banco, empresa: ID, usuario: ID, configuracoes: $c031);

// Uma entrada de 1.250,00 mais 30,00 de ST, em duas parcelas; a segunda sem vencimento, como a antiga pode vir.
$montar = static function () use ($limpar, $por, $cru): void {
    $limpar();
    $por('C004', array('Id' => ID, 'Nome_Empresa' => 'EMPRESA TESTE', 'Cnpj' => '11.222.333/0001-81', 'Codigo_Regime_Tributario' => 3, 'Ultimo_Numero_Nota_Fiscal_Eletronica' => '100', 'Ultimo_Numero_Serie_NFE' => '1'));
    $por('C020', array('C004_Id' => ID, 'Casas_Decimais_Quantidade' => 2));
    $por('D030', array('Id' => ID, 'Nome_Pais' => 'BRASIL', 'Codigo_Pais' => '1058'));
    $por('D024', array('Id' => ID, 'D030_Id' => ID, 'Nome_Empresa' => 'PRODUTOR TESTE'));
    $por('D059', array('Id' => ID, 'Codigo_ST' => '00'));
    $por('D088', array('Id' => ID, 'Codigo_ST' => '00'));
    $por('D014', array('Id' => ID, 'D032_Id' => 31, 'Conta' => 'COMPRAS'));
    $por('D006', array('Id' => ID, 'D059_Id' => ID, 'D088_Id' => ID, 'D014_Id' => ID, 'D073_Id' => 32, 'Codigo_CFOP' => '1.102', 'Flag_Entrada_Saida' => 'E', 'Flag_Venda_Compra_Outros' => 'C', 'Flag_Estoque' => 'C',
        'Flag_Gera_Contas' => 'P', 'Flag_MMF' => 'N', 'Flag_Atualiza_Custo' => 'S', 'Flag_Estado' => 'D', 'Flag_Inativo' => 'N'));
    $por('D027', array('Id' => ID, 'Portador' => 'BOLETO', 'Tipo_Forma_Pagamento_NFCE' => '15'));
    $por('D037', array('Id' => ID, 'Unidade' => 'PC'));
    $por('D005', array('Id' => ID, 'Classificacao_Fiscal' => '84818099'));
    $por('D001', array('Id' => ID, 'D005_Id' => ID, 'Codigo_Produto' => 'PG1', 'Descricao_Produto' => 'Produto comprado'));
    $por('D049', array('Id' => ID, 'D001_Id' => ID, 'D024_Id' => ID, 'Flag_Tipo' => 'RV'));
    $por('D009', array('Id' => ID, 'D049_Id' => ID, 'C004_Id' => ID));
    $por('D004', array('Id' => ID, 'C004_Id' => ID, 'Local' => 'A1', 'Flag_Somar_Estoque_Fisico' => 'S'));
    $por('T066', array('Id' => ID, 'D004_Id' => ID, 'D009_Id' => ID));
    $por('T007', array('Id' => ID, 'C004_Id' => ID, 'D024_Id' => ID, 'D006_Id' => ID, 'Numero_Nota_Fiscal' => '101', 'Serie' => '1', 'Flag_ACP' => 6, 'Flag_Cancelada' => 'N', 'Flag_Entrada_Saida' => 'E',
        'Flag_Finalidade_NFe' => 1, 'Flag_Expedicao' => 1, 'Data_Emissao' => '2026-12-20', 'Flag_Travar_Nota' => 'N', 'Ambiente_NFe' => 2, 'Empresa_Usuaria_Uf' => 'SP'));
    $cru->query('INSERT IGNORE INTO T007A (T007A_T007_Id) VALUES (' . ID . ')');
    $por('T008', array('Id' => ID, 'T007_Id' => ID, 'T066_Id' => ID, 'D009_Id' => ID, 'D005_Id' => ID, 'D037_Id' => ID, 'C004_Id' => ID, 'D006_Id' => ID, 'Codigo_Produto' => 'PG1', 'Descricao_Produto' => 'Produto comprado',
        'Quantidade' => 50, 'Codigo_CFOP' => '1.102', 'Valor_Custo_Unitario' => 20, 'Valor_Preco_Sem_Desconto_Unitario' => 25, 'Valor_Preco_Unitario' => 25, 'Valor_Total_Preco' => 1250, 'Valor_Total_Preco_Sem_Desconto' => 1250,
        'Valor_ICMS_Substituicao_Retencao' => 30, 'Flag_Calculo_Manual' => 'S'));
    $por('T118', array('T007_Id' => ID, 'Numero_Parcela' => 1, 'Valor_Parcela' => 640, 'Prazos_Dias' => 28, 'Data_Vencimento' => '2027-01-23', 'D027_Id' => ID)); // um sábado: não pula
    $por('T118', array('T007_Id' => ID, 'Numero_Parcela' => 2, 'Valor_Parcela' => 640, 'Prazos_Dias' => 56, 'D027_Id' => ID));
    exigir($cru->errno === 0, 'fixture: ' . $cru->error);
    $cru->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES'"); // o banco() do framework é estrito
};
$finalizar = static function (string $caso) use ($banco, $contexto, $cru): void {
    $motivo = FinalizacaoDaNota::gravar($contexto, $banco, (string) ID);
    exigir($motivo === null, $caso . ', finalizar: ' . $motivo . ' ' . $cru->error);
};
$desfazer = static fn (): ?string => EstornoDaFinalizacao::desfazer($contexto, $banco, (string) ID);
/** @return list<string> duplicata/valor/total/saldo/vencimento/conta/grupo/centro/portador/parcela */
$titulos = static fn (): array => array_column($cru->query("SELECT CONCAT_WS('/', T015_Numero_Duplicata, T015_Valor_Duplicata, T015_Valor_Total, T015_Valor_Saldo, T015_Data_Vencimento, T015_D014_Id, T015_D032_Id, T015_D073_Id,"
    . " IFNULL(T015_D031_Id, '-'), T015_Numero_Parcela) AS t FROM T015 WHERE T015_T007_Id = " . ID . " AND T015_Nome_Cliente = 'PRODUTOR TESTE' AND T015_D024_Id = " . ID . ' AND T015_C004_Id = ' . ID
    . " AND T015_Numero_Documento = '101' AND T015_Data_Pagamento = '0000-00-00' ORDER BY T015_Id")->fetch_all(MYSQLI_ASSOC), 't');
$daGuia = (string) $cru->query('SELECT CURDATE() + INTERVAL 5 DAY AS d')->fetch_assoc()['d'];
$esperados = array('101A/640.00/640.00/640.00/2027-01-23/' . ID . '/31/32/-/1', '101B/640.00/640.00/640.00/2027-02-14/' . ID . '/31/32/-/2', '101/30.00/30.00/30.00/' . $daGuia . '/21/22/23/24/0');

// Finalizar grava os três; reaberta, não sobra nenhum; finalizada de novo, não dobra.
$montar();
$finalizar('nota a pagar');
exigir($titulos() === $esperados, 'os títulos da nota: ' . json_encode($titulos()));
exigir($desfazer() === null && $titulos() === array(), 'reaberta, sem títulos: ' . json_encode($titulos()));
$finalizar('de novo');
$finalizar('duas vezes');
exigir($titulos() === $esperados, 'refeita, os mesmos títulos: ' . json_encode($titulos()));

// O que o financeiro já pagou, inteiro ou em parte, segura a nota; o reparcelado também.
$naoChama = static function (array $empresa): PortaDaSefaz {
    falhar('não devia ir à Sefaz');
};
$cancelar = static function () use ($banco, $cru, $naoChama): array {
    $cru->query("UPDATE T007 SET T007_Numero_Protocolo_Nfe = '1', T007_Chave_Acesso_Nfe = '1', T007_Numero_Protocolo_Cancelamento_Nfe = '2' WHERE T007_Id = " . ID);
    return Cancelamento::cancelar($banco, (string) ID, 'Cancelada no teste do a pagar', $naoChama, '');
};
foreach (array('em parte' => -100, 'inteiro' => -640) as $caso => $valor) {
    $montar();
    $finalizar('pago ' . $caso);
    $id = (int) $cru->query("SELECT T015_Id FROM T015 WHERE T015_Numero_Parcela = 1 AND T015_T007_Id = " . ID)->fetch_assoc()['T015_Id'];
    $por('T019', array('T015_Id' => $id, 'C004_Id' => ID, 'Valor_Lancamento' => $valor, 'Data_Lancamento' => '2026-12-29', 'Flag_Excluido' => 'N'));
    exigir($cru->query("CALL T015_Baixar_Titulo(" . $id . ", '2026-12-29')") !== false, 'baixar: ' . $cru->error);
    $pago = $cru->query('SELECT T015_Valor_Pago AS v, T015_Data_Pagamento AS d FROM T015 WHERE T015_Id = ' . $id)->fetch_assoc();
    exigir((float) $pago['v'] === (float) -$valor && ($pago['d'] === '0000-00-00') === ($caso === 'em parte'), 'a baixa ' . $caso . ': ' . json_encode($pago));
    exigir(str_contains((string) $desfazer(), 'já pago') && str_contains((string) FinalizacaoDaNota::gravar($contexto, $banco, (string) ID), 'já pago'), 'desfazer com título pago ' . $caso);
    $feito = $cancelar();
    exigir($feito['ok'] === false && str_contains($feito['mensagem'], 'títulos a pagar baixados'), 'cancelar com título pago ' . $caso . ': ' . json_encode($feito));
    exigir((int) $cru->query('SELECT COUNT(*) AS n FROM T015 WHERE T015_T007_Id = ' . ID)->fetch_assoc()['n'] === 3, 'os títulos ficam');
}
$montar();
$finalizar('reparcelada');
// FIN002.php:1937, o reparcelamento do Hardness.
$cru->query("UPDATE T015 SET T015_Flag_Cancelada = 'S', T015_Data_Pagamento = CURDATE(), T015_T015_Id_Agrupado = 1 WHERE T015_Numero_Parcela = 2 AND T015_T007_Id = " . ID);
exigir(str_contains((string) $desfazer(), 'reparcelado'), 'desfazer com título reparcelado');

// Sem pagamento, cancelar zera e cancela os três.
$montar();
$finalizar('cancelada');
$feito = $cancelar();
$v = $cru->query("SELECT COUNT(*) AS n, SUM(T015_Flag_Cancelada = 'S') AS canceladas, SUM(T015_Valor_Total) AS total FROM T015 WHERE T015_T007_Id = " . ID)->fetch_assoc();
exigir($feito['ok'] && $v['n'] === '3' && $v['canceladas'] === '3' && (float) $v['total'] === 0.0, 'cancelar: ' . json_encode(array($feito, $v)));

echo "ok\n";
