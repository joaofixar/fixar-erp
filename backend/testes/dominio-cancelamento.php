<?php

// O cancelamento da nota (Fx\Dominio\Fiscal\Nfe\Cancelamento, VEN003::cancelarNotaFiscal) com a base e a
// Sefaz de mentira: as recusas, o evento, o protocolo gravado antes dos efeitos e os efeitos numa transação.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Fiscal\Nfe\Cancelamento;
use Fx\Dominio\Fiscal\Nfe\PortaDaSefaz;

$nota = static fn (array $troca = array()): array => array($troca + array(
    'T007_Id' => '50', 'T007_C004_Id' => '3', 'T007_T005_Id' => '900', 'T007_Flag_ACP' => '6', 'T007_Flag_Cancelada' => 'N',
    'T007_Numero_Nota_Fiscal' => '4521', 'T007_Numero_Protocolo_Nfe' => '142260000000001',
    'T007_Chave_Acesso_Nfe' => '42261211222333000144550010000045211000045210', 'T007_Numero_Protocolo_Cancelamento_Nfe' => '',
    'T007_Ambiente_NFe' => '2', 'T007_Empresa_Usuaria_Uf' => 'SC', 'C004_Nome_Empresa' => 'Fixar', 'C004_Cnpj' => '11.222.333/0001-44',
    'C004_Certificado_Digital' => base64_encode('pfx'), 'C004_Senha_Certificados' => 'x', 'C004_Flag_Tipo_Preenchimento_Reforma_Tributaria' => '0',
));
$banco = static fn (array $linha, array $extra = array()): BancoFalso => array_reduce(
    array_keys($extra),
    static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $extra[$trecho]),
    new BancoFalso()
)->quando('FROM T007 LEFT JOIN C004', $linha)->quando('DISTINCT T008_D009_Id', array(array('T008_D009_Id' => '77')))
    ->quando('FROM D009 LEFT JOIN D009A', array(array('D009_Id' => '77', 'D009A_Id' => '0')));

$retorno = static fn (string $cStat, string $nProt = ''): string => '<retEnvEvento xmlns="http://www.portalfiscal.inf.br/nfe" versao="1.00"><cStat>128</cStat>'
    . '<xMotivo>Lote de Evento Processado</xMotivo><retEvento versao="1.00"><infEvento><cStat>' . $cStat . '</cStat><xMotivo>Evento registrado</xMotivo>'
    . '<nProt>' . $nProt . '</nProt><dhRegEvento>2026-12-21T10:00:00-03:00</dhRegEvento></infEvento></retEvento></retEnvEvento>';
$porta = static function (string $resposta, ?array &$pedido = null): Closure {
    return static function (array $empresa) use ($resposta, &$pedido): PortaDaSefaz {
        exigir($empresa['pfx'] === 'pfx' && $empresa['uf'] === 'SC' && $empresa['ambiente'] === 2, 'a porta recebe a empresa da nota');
        return new class ($resposta, $pedido) extends PortaDaSefaz {
            public function __construct(private string $resposta, private ?array &$pedido)
            {
                parent::__construct();
            }
            public function cancelar(string $chave, string $protocolo, string $motivo): array
            {
                $this->pedido = array($chave, $protocolo, $motivo);
                return array('pedido' => '<envEvento/>', 'resposta' => $this->resposta);
            }
        };
    };
};
$naoChama = static function (array $empresa): PortaDaSefaz {
    falhar('não devia ir à Sefaz');
};
$motivo = "Pedido digitado em dupli-\ncidade pelo vendedor";

// Cancelada: o protocolo antes, os efeitos numa transação, o procEvento na pasta do legado.
$pasta = sys_get_temp_dir() . '/fx-cancelamento-' . getmypid();
$b = $banco($nota(), array('T001_Id, T001_Quantidade' => array()));
$feito = Cancelamento::cancelar($b, '50', $motivo, $porta($retorno('135', '142260000000099'), $pedido), $pasta);
exigir($feito === array('ok' => true, 'mensagem' => 'Nota 4521 cancelada, protocolo 142260000000099.'), 'cancelada: ' . json_encode($feito));
exigir($pedido === array('42261211222333000144550010000045211000045210', '142260000000001', 'Pedido digitado em dupli- cidade pelo vendedor'), 'o evento leva chave, protocolo e o motivo numa linha: ' . json_encode($pedido));
exigir(str_contains($b->passos[0], "T007_Numero_Protocolo_Cancelamento_Nfe = '142260000000099', T007_Data_Hora_Cancelamento_Nfe = '2026-12-21 10:00:00'"), 'o protocolo primeiro: ' . $b->passos[0]);
$efeitos = implode("\n", $b->passos);
foreach (array("T007_Flag_Cancelada = 'S'", 'T007_Valor_Total_COFINS = 0', "T117_Flag_Cancelado = 'S'", "T002_Flag_Cancelada = 'S'",
    "T015_Flag_Cancelada = 'S'", "T001_Flag_Operacao = 'C' WHERE T001_T007_Id = '50'", "T072_Flag_Atualizado = 'S'",
    "T005_Flag_Status = '3'", "WHERE T005_Id = '900' AND (SELECT COUNT(*) FROM T007 WHERE T007_T005_Id = '900') < 2") as $trecho) {
    exigir(str_contains($efeitos, $trecho), 'efeito: ' . $trecho);
}
exigir(end($b->passos) === 'COMMIT', 'confirma no fim');
$limpa = strpos($efeitos, 'SET T075_Data_Estoque = NULL');
exigir($limpa !== false && $limpa < strpos($efeitos, "T001_Flag_Operacao = 'C' WHERE"), 'a data de estoque da D.I. sai antes do histórico: ' . $efeitos);
exigir($b->ultima("D009_Id = '77'") !== '', 'reprocessa o estoque do produto');
exigir(is_file($pasta . '/xml/autorizado/ID142260000000099.xml'), 'o XML do cancelamento onde o legado lê');
@unlink($pasta . '/xml/autorizado/ID142260000000099.xml');

// Já cancelada na Sefaz e os efeitos falharam antes: não vai de novo, só grava.
$b = $banco($nota(array('T007_Numero_Protocolo_Cancelamento_Nfe' => '142260000000099')), array('T001_Id, T001_Quantidade' => array()));
$feito = Cancelamento::cancelar($b, '50', $motivo, $naoChama, '');
exigir($feito['ok'] === true && str_contains($feito['mensagem'], '142260000000099'), 'refaz só os efeitos: ' . json_encode($feito));

// Os efeitos falham: desfaz e diz que a Sefaz já cancelou.
$b = $banco($nota(), array('T001_Id, T001_Quantidade' => array()));
$b->recusar = array('UPDATE T002');
$feito = Cancelamento::cancelar($b, '50', $motivo, $porta($retorno('135', '142260000000099')), '');
exigir($feito['ok'] === false && str_contains($feito['mensagem'], 'cancelada na Sefaz (protocolo 142260000000099)') && str_contains($feito['mensagem'], 'Cancelar de novo'), 'efeito falhou: ' . json_encode($feito));
exigir(end($b->passos) === 'ROLLBACK' && !in_array('COMMIT', $b->passos, true), 'desfaz');

// A Sefaz recusa: nada muda.
$b = $banco($nota());
$feito = Cancelamento::cancelar($b, '50', $motivo, $porta($retorno('501')), '');
exigir($feito['ok'] === false && str_contains($feito['mensagem'], 'recusou o cancelamento: 501') && $b->passos === array(), 'recusa da Sefaz: ' . json_encode($feito));
$feito = Cancelamento::cancelar($banco($nota()), '50', $motivo, $porta($retorno('573')), '');
exigir($feito['ok'] === false && str_contains($feito['mensagem'], 'já tem o cancelamento'), 'duplicidade sem protocolo na nota: ' . json_encode($feito));

// As recusas antes da Sefaz.
$recusas = array(
    array($nota(array('T007_Flag_Cancelada' => 'S')), array(), Cancelamento::JA_CANCELADA),
    array($nota(array('T007_Flag_ACP' => '8')), array(), Cancelamento::NFCE),
    array($nota(array('T007_Numero_Protocolo_Nfe' => '')), array(), Cancelamento::SEM_PROTOCOLO),
    array($nota(), array('T002_Data_Recebimento !=' => array(array('T002_Id' => '1'))), 'títulos a receber baixados'),
    array($nota(), array('T002_T035_Id > 0' => array(array('T002_Id' => '1'))), 'enviados para o banco'),
    array($nota(), array('T015_Data_Pagamento !=' => array(array('T015_Id' => '1'))), 'títulos a pagar baixados'),
    array($nota(), array('T005_Flag_Status NOT IN' => array(array('T006_Id' => '1'))), 'pedidos relacionados'),
    array($nota(), array('Filho.T008_T008_Id' => array(array('Numero' => '4600'))), 'notas emitidas relacionadas a esta nota: 4600'),
    array($nota(), array('JOIN T014' => array(array('Numero' => '88'))), 'Notas recebidas: 88'),
);
foreach ($recusas as [$linha, $extra, $esperado]) {
    $b = $banco($linha, $extra);
    $feito = Cancelamento::cancelar($b, '50', $motivo, $naoChama, '');
    exigir($feito['ok'] === false && str_contains($feito['mensagem'], $esperado) && $b->passos === array(), 'recusa ' . $esperado . ': ' . json_encode($feito));
}
exigir(Cancelamento::cancelar($banco($nota()), '50', " \n ", $naoChama, '')['mensagem'] === Cancelamento::SEM_MOTIVO, 'sem motivo');
exigir(Cancelamento::cancelar($banco($nota()), '50', 'curto demais', $naoChama, '')['mensagem'] === Cancelamento::MOTIVO_CURTO, 'motivo curto na NF-e');

// O ACP não vai à Sefaz e aceita o motivo curto.
$b = $banco($nota(array('T007_Flag_ACP' => '3', 'T007_Numero_Protocolo_Nfe' => '', 'T007_T005_Id' => '0')), array('T001_Id, T001_Quantidade' => array()));
$feito = Cancelamento::cancelar($b, '50', 'erro', $naoChama, '');
exigir($feito === array('ok' => true, 'mensagem' => 'Nota 4521 cancelada.'), 'ACP: ' . json_encode($feito));
exigir(!str_contains(implode("\n", $b->passos), 'UPDATE T005'), 'nota sem pedido não mexe em pedido');

echo "ok\n";
