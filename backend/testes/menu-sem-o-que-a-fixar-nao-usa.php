<?php

// O menu deixa de oferecer o que a Fixar não usa e as ferramentas só do usuário 63.
// Ticket 01 de .scratch/sistema-limpo. A leitura é a fonte do menu e o Ir para.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__) . '/publico/menu.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Ir;

$fonte = require dirname(__DIR__) . '/menu/entradas.php';

// Perfil que hoje veria tudo: permissões das entradas, alçada 4 e o usuário 63.
$permissoes = array();
foreach ($fonte as $entrada) {
    foreach ((array) ($entrada['c029'] ?? array()) as $id) {
        $permissoes[(int) $id] = true;
    }
}
foreach (array(46, 48, 104, 152, 184, 196, 203, 205, 223, 224, 247, 252, 256, 273) as $id) {
    $permissoes[$id] = true;
}
$vistas = \hardness\fxEntradasDoPerfil($fonte, array(
    'permissoes' => $permissoes,
    'usuario' => 63,
    'nivel' => 4,
));

$nomes = array();
$codigos = array();
$telas = array();
$atalhos = array();
foreach ($vistas as $entrada) {
    $nomes[] = ($entrada['grupo'] ?? '') . '|' . ($entrada['nome'] ?? '');
    if (isset($entrada['codigo'])) {
        $codigos[] = (string) $entrada['codigo'];
    }
    if (isset($entrada['tela'])) {
        $telas[] = (string) $entrada['tela'];
    }
    if (isset($entrada['atalho'])) {
        $atalhos[] = (string) $entrada['atalho'];
    }
}

$sairam = array(
    'Vendas|C.R.M.',
    'Vendas|PDV',
    'Gerencial|BI Dashboards',
    'Configuração|BI',
    'Configuração|Suporte Técnico',
    'Estoque|P.C.P.',
    'Contábil|Contábil',
    'Fiscal|Exportar Sintegra',
    'Fiscal|Exportar TXT NF-e',
    'Outros|Log Erros',
    'Outros|Importação CSV',
    'Outros|Exportar Dados PDV',
    'Outros|Contratos Clientes',
    'Outros|Email - Whitelist',
    'Gerencial|BI Hardness',
    'Gerencial|BI Link',
    'Outros|Atualização BD (Completo)',
    'Outros|Atualização BD (Rotinas)',
    'Outros|MySQL',
    'Outros|Teclas de Atalho',
    'Outros|Log Geral',
    'Outros|Sistema',
    'Outros|Copiar Tabelas',
    'Outros|Log erros PHP',
    'Outros|Correção NFC-e',
    'Outros|Processos Banco Dados',
    'Configuração|Personalizações',
    'Configuração|IDE',
    'Configuração|Exportar Personalizações',
    'Configuração|Fast Crud',
);
foreach ($sairam as $chave) {
    exigir(!in_array($chave, $nomes, true), 'saiu do menu: ' . $chave . ' ainda aparece em ' . json_encode($nomes));
}

exigir(in_array('Vendas|Orçamentos', $nomes, true), 'Orçamentos permanece no menu: ' . json_encode($nomes));
exigir(in_array('Vendas|Pedidos', $nomes, true), 'Pedidos permanece no menu: ' . json_encode($nomes));
exigir(in_array('Configuração|P.C.P.', $nomes, true), 'Configuração > P.C.P. permanece: ' . json_encode($nomes));

$orc = null;
$ped = null;
foreach ($vistas as $entrada) {
    if (($entrada['codigo'] ?? '') === 'VEN') {
        $orc = $entrada;
    }
    if (($entrada['codigo'] ?? '') === 'PED') {
        $ped = $entrada;
    }
}
exigir(is_array($orc) && ($orc['c029'] ?? null) === 14 && !empty($orc['doVendedor']) && ($orc['tela'] ?? '') === 'ven/crm', 'Orçamentos continua permissão 14, visível ao vendedor de fato: ' . json_encode($orc));
exigir(is_array($ped) && ($ped['c029'] ?? null) === 14 && !empty($ped['doVendedor']) && ($ped['tela'] ?? '') === 'ven/pedidos', 'Pedidos continua permissão 14, visível ao vendedor de fato: ' . json_encode($ped));

$doVendedor = array();
foreach (\hardness\fxEntradasDoPerfil($fonte, array(
    'permissoes' => array(1 => true, 14 => true, 104 => true, 252 => true),
    'usuario' => 7,
    'vendedor' => 'V',
)) as $entrada) {
    $doVendedor[] = ($entrada['grupo'] ?? '') . '|' . ($entrada['nome'] ?? '');
}
exigir(in_array('Vendas|Orçamentos', $doVendedor, true) && in_array('Vendas|Pedidos', $doVendedor, true), 'o vendedor de fato continua vendo Orçamentos e Pedidos: ' . json_encode($doVendedor));
exigir(!in_array('Vendas|C.R.M.', $doVendedor, true) && !in_array('Vendas|PDV', $doVendedor, true), 'o vendedor de fato não vê C.R.M. nem PDV: ' . json_encode($doVendedor));

exigir(!in_array('crm/crm', $telas, true), 'a bancada nova do C.R.M. não entra no menu: ' . json_encode($telas));
exigir(!in_array('ven/pdv', $telas, true), 'o PDV já começado não entra no menu: ' . json_encode($telas));
exigir(!in_array('F8', $atalhos, true), 'o atalho F8 deixa de abrir o Hardness: ' . json_encode($atalhos));

$recusados = array(
    'CRM', 'PDV', 'BID', 'CBI', 'SUP', 'PCP', 'CTB', 'SIN', 'TNF', 'LER', 'CSV', 'EPD', 'CON', 'EWL',
    'BIH', 'BIL', 'ABD', 'ABR', 'SQL', 'TEC', 'LOG', 'SIS', 'CPT', 'LEP', 'NFC', 'PBD', 'PSN', 'IDE', 'EPS', 'FCR',
);
foreach ($recusados as $codigo) {
    exigir(!in_array($codigo, $codigos, true), 'o código ' . $codigo . ' saiu do menu: ' . json_encode($codigos));
}

$achar = static fn (): ?string => null;
foreach ($recusados as $codigo) {
    $foi = Ir::resolver($vistas, $codigo, $achar);
    $abriu = ($foi['dados']['codigo'] ?? '') === $codigo
        && (isset($foi['dados']['tela']) || isset($foi['dados']['acao']));
    exigir(!$abriu, 'o Ir para recusa ' . $codigo . ': ' . json_encode($foi));
}
$foi = Ir::resolver($vistas, 'VEN', $achar);
exigir(($foi['status'] ?? 0) === 200 && ($foi['dados']['tela'] ?? '') === 'ven/crm', 'o Ir para VEN continua abrindo Orçamentos: ' . json_encode($foi));
$foi = Ir::resolver($vistas, 'PED', $achar);
exigir(($foi['status'] ?? 0) === 200 && ($foi['dados']['tela'] ?? '') === 'ven/pedidos', 'o Ir para PED continua abrindo Pedidos: ' . json_encode($foi));

echo "ok\n";
