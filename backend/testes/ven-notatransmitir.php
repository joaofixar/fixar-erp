<?php

// Nota sem pedido: transmitir, pré-visualizar, habilitar a edição e excluir (ticket 04 de .scratch/incluir-nota):
// content.php:206-250, habilitarEdicaoNota (form_func-ajax.php:1263) e ven003excluirNota (VEN003.php:17477).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Fiscal\Nfe\Autorizacao;
use Fx\Dominio\Fiscal\Nfe\PortaDaSefaz;

// A nota 900 da empresa 3, finalizada com o número 42, ainda não transmitida.
$finalizada = array('T007_Flag_ACP' => '6', 'T007_Flag_Cancelada' => 'N', 'T007_Flag_Inutilizado' => 'N', 'T007_Flag_Denegado' => 'N', 'T007_Numero_Protocolo_Nfe' => '',
    'T007_Numero_Recibo_Nfe' => '', 'T007_Chave_Acesso_Nfe' => '', 'T007_Flag_Travar_Nota' => 'S', 'T007_Flag_Analise_Credito' => '0', 'NoPortal' => '0', 'Devolvidos' => '0',
    'T007_Numero_Nota_Fiscal' => '42', 'T007_T005_Id' => '0', 'T007_Numero_Protocolo_Cancelamento_Nfe' => '', 'T007_Protocolo_Inutilizacao' => '',
    'T007_TX_Resposta_Codigo' => '0', 'T007_TX_Resposta_Extra' => '', 'T007_TX_Timestamp_Envio_Sefaz' => null);
$rejeitada = array('T007_Chave_Acesso_Nfe' => str_repeat('4', 44), 'T007_TX_Resposta_Codigo' => '202', 'T007_TX_Resposta_Extra' => '225');
$banco = static function (array $nota = array(), array $antes = array()) use ($finalizada): BancoFalso {
    $falso = new BancoFalso(array(), '81');
    foreach ($antes as $trecho => $resposta) {
        $falso->quando($trecho, $resposta);
    }
    return $falso
        ->quando('SELECT T007_Id FROM T007 WHERE T007_Id', array(array('T007_Id' => '900')))
        ->quando('AS NoPortal', array($nota + $finalizada))
        ->quando('AS Desde', array(array('T001_D009_Id' => '900', 'Desde' => '2026-12-28', 'Entrada' => '0')))
        ->quando('SELECT D009_Id, IFNULL(D009A_Id', array(array('D009_Id' => '900', 'D009A_Id' => '1')))
        ->quando('AS UltimoNumero', array(array('UltimoNumero' => '42')));
};
$comando = static fn (string $nome, BancoFalso $falso, array $permissoes = array(16, 214), array $dados = array('confirmado' => 'S')): array
    => pedirJson('ven', 'notas', 'comando/' . $nome, '', array('chave' => '900') + $dados, true, $permissoes, $falso);
$recusa = static function (string $nome, string $caso, BancoFalso $falso, string $motivo) use ($comando): void {
    [, $r, $falso] = $comando($nome, $falso);
    exigir(($r['ok'] ?? null) === false && str_contains((string) ($r['geral'] ?? ''), $motivo) && !in_array('COMMIT', $falso->passos, true)
        && !str_contains(implode($falso->passos), 'Q001'), $nome . ', ' . $caso . ': ' . json_encode($r, JSON_UNESCAPED_UNICODE) . implode("\n", $falso->passos));
};
$gravado = static fn (string $caso, array $r, BancoFalso $falso): string => ($r['ok'] ?? null) === true && in_array('COMMIT', $falso->passos, true)
    ? implode("\n", $falso->passos) : falhar($caso . ': ' . json_encode($r, JSON_UNESCAPED_UNICODE) . implode("\n", $falso->passos));


// Transmitir: põe a nota na fila do serviço nfe, a mesma da Expedição.
[, $r, $falso] = $comando('transmitir', $banco(), array(16), array());
$sql = implode("\n", $falso->passos);
exigir(($r['ok'] ?? null) === true && str_contains($sql, 'INSERT INTO `global`.`Q001`') && str_contains($sql, 'T007_TX_Resposta_Codigo = 12'), 'transmitir: ' . json_encode($r) . $sql);
[, $r, $falso] = $comando('transmitir', $banco($rejeitada), array(16), array());
exigir(($r['ok'] ?? null) === true, 'a rejeitada vai de novo: ' . json_encode($r));
$agora = array('T007_TX_Resposta_Codigo' => '12', 'T007_TX_Timestamp_Envio_Sefaz' => date('Y-m-d H:i:s'));
foreach (array(
    'aberta' => array(array('T007_Flag_Travar_Nota' => 'N'), 'Finalize'),
    'sem numero' => array(array('T007_Numero_Nota_Fiscal' => ''), 'Finalize'),
    'autorizada' => array(array('T007_Numero_Protocolo_Nfe' => '142'), 'protocolo'),
    'cancelada' => array(array('T007_Flag_Cancelada' => 'S'), 'cancelada'),
    'inutilizada' => array(array('T007_Flag_Inutilizado' => 'S'), 'inutilizada'),
    'denegada' => array(array('T007_Flag_Denegado' => 'S'), 'denegada'),
    'na fila' => array($agora, 'fila'),
    'aguardando credito' => array(array('T007_Flag_Analise_Credito' => '1'), 'crédito'),
    'NFC-e' => array(array('T007_Flag_ACP' => '8'), 'modelo 55'),
) as $caso => [$nota, $motivo]) {
    $recusa('transmitir', $caso, $banco($nota), $motivo);
}
$recusa('transmitir', 'de outra empresa', $banco(antes: array('AS NoPortal' => array())), 'não encontrada');
$quebra = $banco();
$quebra->recusar = array('INSERT INTO `global`');
[, $r, $quebra] = $comando('transmitir', $quebra);
exigir(($r['ok'] ?? null) === false && str_contains(implode($quebra->passos), 'T007_TX_Resposta_Codigo = 122'), 'sem a fila, a nota fica com o erro: ' . json_encode($r));

// A SEFAZ falsa: a nota que já foi e ficou sem resposta busca o protocolo pela chave e grava; a aberta não vai.
$chave = '42261211222333000144550010000000421000000427';
$assinado = '<NFe xmlns="http://www.portalfiscal.inf.br/nfe"><infNFe versao="4.00" Id="NFe' . $chave . '"><ide><tpAmb>2</tpAmb></ide></infNFe>'
    . '<Signature xmlns="http://www.w3.org/2000/09/xmldsig#"><SignedInfo><Reference><DigestValue>abc=</DigestValue></Reference></SignedInfo></Signature></NFe>';
$sefaz = static fn (array $empresa): PortaDaSefaz => new class ($chave) extends PortaDaSefaz {
    public function __construct(private string $chave)
    {
        parent::__construct();
    }
    public function consultarChave(string $chave): string
    {
        return '<retConsSitNFe xmlns="http://www.portalfiscal.inf.br/nfe" versao="4.00"><tpAmb>2</tpAmb><cStat>100</cStat><xMotivo>Autorizado</xMotivo><protNFe versao="4.00"><infProt>'
            . '<tpAmb>2</tpAmb><verAplic>T</verAplic><chNFe>' . $this->chave . '</chNFe><dhRecbto>2026-12-28T10:00:00-03:00</dhRecbto><nProt>142260000000042</nProt><digVal>abc=</digVal>'
            . '<cStat>100</cStat><xMotivo>Autorizado o uso da NF-e</xMotivo></infProt></protNFe></retConsSitNFe>';
    }
};
$naSefaz = static fn (array $muda): BancoFalso => (new BancoFalso())->quando('FROM T007 LEFT JOIN C004', array($muda + $finalizada + array('T007_Id' => '900', 'T007_Serie' => '1', 'T007_Ambiente_NFe' => '2',
    'C004_Id' => '3', 'C004_Nome_Empresa' => 'FIXAR', 'C004_Cnpj' => '11222333000144', 'C004_Certificado_Digital' => base64_encode('pfx'), 'C004_Senha_Certificados' => 'x',
    'C004_Flag_Tipo_Preenchimento_Reforma_Tributaria' => '0', 'T007_Empresa_Usuaria_Uf' => 'SC')))->quando('T007_Arquivo_XML_Temp', array(array('T007_Arquivo_XML_Temp' => $assinado)));
$falso = $naSefaz(array('T007_Chave_Acesso_Nfe' => $chave));
$r = Autorizacao::transmitir($falso, '900', $sefaz, '', array(), 0);
// A sped-nfe vem do composer (o CI e a imagem instalam): sem ela, só não se confere o protocolo.
if (class_exists(NFePHP\NFe\Complements::class)) {
    exigir($r['ok'] === true && str_contains(implode($falso->passos), "T007_Numero_Protocolo_Nfe = '142260000000042'"), 'protocolo gravado: ' . json_encode($r, JSON_UNESCAPED_UNICODE));
}
$falso = $naSefaz(array('T007_Chave_Acesso_Nfe' => $chave, 'T007_Flag_Travar_Nota' => 'N'));
$r = Autorizacao::transmitir($falso, '900', $sefaz, '', array(), 0);
exigir($r['ok'] === false && str_contains($r['mensagem'], 'aberta') && !str_contains(implode($falso->passos), '142260000000042'), 'a fila não manda a nota aberta: ' . json_encode($r));

// A rejeitada perde a chave antes do novo envio: sem certificado, ele nem parte, e a nota não fica presa.
$falso = $naSefaz(array('T007_Chave_Acesso_Nfe' => $chave, 'T007_TX_Resposta_Extra' => '225', 'C004_Certificado_Digital' => ''));
$r = Autorizacao::transmitir($falso, '900', $sefaz, '', array(), 0);
exigir($r['codigo'] === 121 && str_contains(implode($falso->passos), "T007_Chave_Acesso_Nfe = ''"), 'a chave rejeitada sai: ' . json_encode($r) . implode($falso->passos));

// A rejeição da Sefaz aparece no alto da ficha.
$cabecalho = (new Fx\Prog\Ven\Notas\Tela())->cabecalho(new Fx\Framework\Contexto(empresa: 3, banco: (new BancoFalso())->quando('AS Situacao', array($finalizada
    + array('Situacao' => 'Rejeitada', 'Motivo' => '225 - Falha no esquema', 'Cartas' => '0', 'D024_Cnpj' => '', 'D024_Cpf' => '', 'D024_Nome_Empresa' => 'CLIENTE')))), array(), '900');
exigir($cabecalho['selos'] === array('Rejeitada') && in_array(array('rotulo' => 'Sefaz', 'valor' => '225 - Falha no esquema'), $cabecalho['resumo'], true), 'a rejeição na ficha: ' . json_encode($cabecalho));

// Habilitar edição: só com a C029 214; pergunta, desfaz o que a finalização gravou e abre a nota.
[, $r, $falso] = $comando('habilitar', $banco(), array(16));
exigir(($r['ok'] ?? null) !== true && $falso->passos === array(), 'sem a 214 não habilita: ' . json_encode($r));
[, $r, $falso] = $comando('habilitar', $banco(), dados: array());
exigir(($r['confirmar'] ?? '') !== '' && $falso->passos === array(), 'pergunta antes de habilitar: ' . json_encode($r));
[, $r, $falso] = $comando('habilitar', $banco());
$sql = $gravado('habilitar', $r, $falso);
foreach (array("DELETE FROM T001 WHERE T001_T007_Id = '900'", "DELETE FROM T002 WHERE T002_T007_Id = '900'", 'DELETE T290 FROM T290', 'T289_Quantidade_Saldo + Volta', 'UPDATE D009 SET', "T007_Flag_Travar_Nota = 'N'") as $trecho) {
    exigir(str_contains($sql, $trecho), 'habilitar sem ' . $trecho . ': ' . $sql);
}
exigir(!str_contains($sql, 'T007_Numero_Nota_Fiscal'), 'a nota aberta guarda o número: ' . $sql);
$limpa = strpos($sql, 'SET T075_Data_Estoque = NULL');
exigir($limpa !== false && $limpa < strpos($sql, 'DELETE FROM T001'), 'a data de estoque da D.I. sai antes do histórico: ' . $sql);
[, $r, $falso] = $comando('habilitar', $banco($rejeitada));
exigir(str_contains($gravado('habilitar a rejeitada', $r, $falso), "T007_Chave_Acesso_Nfe = ''"), 'a rejeitada perde a chave');
$chaveSem = static fn (string $codigo, string $extra): array => array('T007_TX_Resposta_Codigo' => $codigo, 'T007_TX_Resposta_Extra' => $extra) + $rejeitada;
foreach (array(
    'ja aberta' => array(array('T007_Flag_Travar_Nota' => 'N'), 'já está aberta'),
    'autorizada' => array(array('T007_Numero_Protocolo_Nfe' => '142'), 'protocolo'),
    'com recibo' => array(array('T007_Numero_Recibo_Nfe' => '77'), 'recibo'),
    'sem resposta da Sefaz' => array($chaveSem('202', ''), 'chave de acesso'),
    'duplicidade' => array($chaveSem('202', '539'), 'chave de acesso'),
    'Sefaz parada' => array($chaveSem('202', '108'), 'chave de acesso'),
    'aguardando credito' => array(array('T007_Flag_Analise_Credito' => '1'), 'crédito'),
    'credito liberado' => array(array('T007_Flag_Analise_Credito' => '2'), 'crédito'),
    'denegada antes' => array($chaveSem('202', '205'), 'chave de acesso'),
    'na fila' => array($agora, 'fila'),
) as $caso => [$nota, $motivo]) {
    $recusa('habilitar', $caso, $banco($nota), $motivo);
}
[, $r, $falso] = $comando('habilitar', $banco(array('T007_TX_Timestamp_Envio_Sefaz' => '2026-01-01 08:00:00') + $agora));
exigir(str_contains($gravado('habilitar a parada na fila', $r, $falso), 'DELETE FROM `global`.`Q001`'), 'a nota reaberta sai da fila');
$recusa('habilitar', 'titulo recebido', $banco(antes: array('AS Recebido' => array(array('Recebido' => '1')))), 'recebido');
$recusa('habilitar', 'titulo a pagar pago', $banco(antes: array('T015_Valor_Pago > 0' => array(array('T015_Id' => '1')))), 'já pago');
$recusa('habilitar', 'com devolucao', $banco(antes: array('AS Ligada' => array(array('T007_Numero_Nota_Fiscal' => '43')))), '43');

// O ST da devolução volta ao que era quando foi esta nota que o moveu; senão, recusa.
$lote = static fn (array $muda): array => array('AS Minha' => array($muda + array('T290_Id' => '31', 'T290_T289_Id' => '5', 'Minha' => '1', 'T290A_Quantidade_Devolucao' => '6', 'Outra' => '0')));
[, $r, $falso] = $comando('habilitar', $banco(array('Devolvidos' => '1'), $lote(array())));
$sql = $gravado('habilitar a devolucao', $r, $falso);
exigir(str_contains($sql, "T289_Quantidade_Saldo - '6' WHERE T289_Id = '5'") && str_contains($sql, "T290_Quantidade + '6'"), 'o ST da devolução volta: ' . $sql);
$recusa('habilitar', 'outra devolucao da mesma origem', $banco(antes: $lote(array('Outra' => '1'))), 'sistema antigo');
$recusa('habilitar', 'devolucao do sistema antigo', $banco(antes: $lote(array('Minha' => '0'))), 'sistema antigo');

// Excluir: só a aberta (a finalizada passa pela C029 214); desfaz o que restou, apaga a nota e devolve o último número.
$aberta = array('T007_Flag_Travar_Nota' => 'N');
$recusa('excluir', 'finalizada', $banco(), 'Habilite a edição');
[, $r, $falso] = $comando('excluir', $banco($aberta), array(16), array());
exigir(($r['confirmar'] ?? '') !== '' && $falso->passos === array(), 'pergunta antes de excluir: ' . json_encode($r));
[, $r, $falso] = $comando('excluir', $banco($aberta), array(16));
$sql = $gravado('excluir', $r, $falso);
foreach (array("DELETE FROM T001 WHERE T001_T007_Id = '900'", "DELETE FROM T002 WHERE T002_T007_Id = '900'", 'DELETE T008A FROM T008A', "DELETE FROM T008 WHERE T008_T007_Id = '900'",
    "DELETE FROM T007A WHERE T007A_T007_Id = '900'", "DELETE FROM T007 WHERE T007_Id = '900'", "C004_Ultimo_Numero_Nota_Fiscal_Eletronica = '41'") as $trecho) {
    exigir(str_contains($sql, $trecho), 'excluir sem ' . $trecho . ': ' . $sql);
}
exigir(($r['chave'] ?? null) === '' && !str_contains($sql, 'UPDATE T005'), 'a ficha fecha: ' . json_encode($r));
[, $r, $falso] = $comando('excluir', $banco(array('T007_Numero_Nota_Fiscal' => '40') + $aberta), array(16));
exigir(!str_contains($gravado('excluir do meio', $r, $falso), 'UPDATE C004') && str_contains($r['mensagem'], '40') && str_contains($r['mensagem'], 'nutiliz'), 'o número do meio fica vago: ' . json_encode($r));
[, $r, $falso] = $comando('excluir', $banco(array('T007_Numero_Nota_Fiscal' => '', 'T007_Flag_Travar_Nota' => 'N')), array(16));
exigir(!str_contains($gravado('excluir a aberta', $r, $falso), 'UPDATE C004'), 'sem número, a empresa não muda');
[, $r, $falso] = $comando('excluir', $banco(array('T007_T005_Id' => '500') + $aberta), array(16));
exigir(str_contains($gravado('excluir a do pedido', $r, $falso), "T005_Flag_Status = '3'"), 'o pedido volta a coletado');
foreach (array(
    'com protocolo' => array(array('T007_Numero_Protocolo_Nfe' => '142'), 'protocolo'),
    'cancelada' => array(array('T007_Flag_Cancelada' => 'S'), 'cancelada'),
    'com protocolo de cancelamento' => array(array('T007_Numero_Protocolo_Cancelamento_Nfe' => '9'), 'cancelamento'),
    'inutilizada' => array(array('T007_Flag_Inutilizado' => 'S'), 'inutilizada'),
    'com protocolo de inutilizacao' => array(array('T007_Protocolo_Inutilizacao' => '9'), 'inutilização'),
    'com chave' => array(array('T007_Chave_Acesso_Nfe' => $chave), 'chave de acesso'),
    'autorizada no portal' => array(array('NoPortal' => '1'), 'portal'),
    'denegada' => array(array('T007_Flag_Denegado' => 'S'), 'denegada'),
    'na fila' => array($agora, 'fila'),
) as $caso => [$nota, $motivo]) {
    $recusa('excluir', $caso, $banco($nota + $aberta), $motivo);
}
$recusa('excluir', 'titulo em remessa', $banco($aberta, array('T002_T035_Id > 0' => array(array('T002_Id' => '1')))), 'remessa');
foreach (array('DELETE FROM T001', 'DELETE FROM T007 WHERE', 'UPDATE C004') as $trecho) {
    $quebra = $banco($aberta);
    $quebra->recusar = array($trecho);
    $recusa('excluir', 'a falha em ' . $trecho, $quebra, 'Não foi possível');
}

// Pré-visualizar: a nota que o XML recusa diz o motivo; a autorizada usa o DANFE.
$recusa('previsualizar', 'sem itens', $banco(antes: array('SELECT T007.*, T007A.*' => array(array('T007_Flag_ACP' => '6')))), 'itens');
$recusa('previsualizar', 'autorizada', $banco(array('T007_Numero_Protocolo_Nfe' => '142')), 'DANFE');

// Editar: com protocolo, recibo ou chave, o cabeçalho e os itens recusam; a do pedido, aberta, grava.
$salvar = static fn (BancoFalso $falso): array => pedirJson('ven', 'notas', 'comando/aliquotas', '', array('chave' => '900'), true, array(16), $falso);
foreach (array('T007_Numero_Protocolo_Nfe' => 'protocolo', 'T007_Numero_Recibo_Nfe' => 'recibo', 'T007_Chave_Acesso_Nfe' => 'chave') as $coluna => $motivo) {
    [, $r, $falso] = $salvar($banco(array($coluna => '1', 'T007_Flag_Travar_Nota' => 'N')));
    exigir(($r['ok'] ?? null) === false && str_contains((string) $r['geral'], $motivo) && $falso->passos === array(), 'editar com ' . $motivo . ': ' . json_encode($r));
}
foreach (array('notas' => array(), 'notasitens' => array('T008_T007_Id' => '900', 'T008_Quantidade' => '2')) as $tela => $campos) {
    foreach (array('T007_Numero_Protocolo_Nfe' => 'protocolo', 'T007_Numero_Recibo_Nfe' => 'recibo', 'T007_Chave_Acesso_Nfe' => 'chave') as $coluna => $motivo) {
        [, $r, $falso] = pedirJson('ven', $tela, 'form', 'acaoId=900', $campos, true, array(16),
            $banco(array($coluna => '1', 'T007_Flag_Travar_Nota' => 'N'))->quando('SELECT', array(array('T007_Id' => '900', 'T007_C004_Id' => '3', 'T008_Id' => '900', 'T008_T007_Id' => '900'))));
        exigir(($r['ok'] ?? null) !== true && str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), $motivo) && $falso->passos === array(), 'gravar ' . $tela . ' com ' . $motivo . ': ' . json_encode($r, JSON_UNESCAPED_UNICODE));
    }
}
exigir(Fx\Prog\Ven\Notas\Regras::trava(new Fx\Framework\Contexto(banco: $banco(array('T007_T005_Id' => '500', 'T007_Flag_Travar_Nota' => 'N')), empresa: 3), '900') === null, 'a nota do pedido se edita');

echo "ok\n";
