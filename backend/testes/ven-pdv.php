<?php

// PDV (legado ven015, permissão 252): abre a venda, retoma a NFC-e aberta do usuário
// e passa o item. Tickets 01 e 02 de .scratch/pdv. A entrada PDV saiu do menu (sistema-limpo 01);
// a tela já começada continua no código e não entra no menu.
//
//  POST comando/abrir/      retoma a venda aberta ou grava NFC-e com o cliente padrão do cupom
//  GET  consulta/produtos/  procura produto da empresa
//  POST comando/item/       incluir, alterar ou excluir item; devolve a venda com os totais
//  POST comando/documento/  CPF ou CNPJ no cabeçalho da NFC-e
//  POST comando/desconto/   desconto em reais no cabeçalho, dentro da alçada
//  POST comando/autorizar/  supervisor ou diretor libera o desconto acima da alçada
//  POST comando/vendedor/   troca o vendedor interno da nota
//  POST comando/cancelar/   apaga a venda ainda não finalizada e limpa o usuário

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Tela as Rota;

[$status] = pedirJson('ven', 'pdv', 'comando/abrir', post: array(), envio: true, permissoes: array(14));
exigir($status === 403, 'sem a C029 252 a rota recusa');
$html = Rota::atender(true, new BancoFalso(), permissoes: array(252), modulo: 'ven', tela: 'pdv', usuario: 7, hardness: array('empresaAtual' => 3));
exigir(str_contains($html['corpo'], 'data-fx-livre'), 'com a 252 a tela livre abre: ' . $html['corpo']);

$com = array(252);
$semCliente = array('C031' => array('codigoClienteCupomFiscal' => '0'));
$banco = (new BancoFalso())->quando('FROM C007', array(array('C007_T007_Id_PDV' => '0', 'T007_Id' => null)))
    ->quando('FROM C020', array(array('C020_Cupom_Fiscal_Cliente' => '0')));
[, $abriu, $b] = pedirJson('ven', 'pdv', 'comando/abrir', post: array(), envio: true, permissoes: $com, banco: $banco, hardness: $semCliente);
exigir(($abriu['ok'] ?? true) === false && str_contains((string) ($abriu['geral'] ?? ''), 'cliente padrão não parametrizado') && !str_contains(implode("\n", $b->passos), 'INSERT INTO T007'), 'sem cliente padrão recusa e não grava: ' . json_encode($abriu) . ' ' . implode("\n", $b->passos));

$partes = array(array(
    'D024_Id' => '6726', 'D024_Flag_Destino_Produto' => '3', 'D024_Flag_Pessoa_Fisica_Juridica' => 'F',
    'D024_Cnpj' => '', 'D024_Cpf' => '', 'D024_Nome_Empresa' => 'CONSUMIDOR', 'D024_Inscricao_Estadual' => '',
    'D024_Numero_Suframa' => '', 'D024_Endereco' => 'RUA A', 'D024_Numero' => '1', 'D024_Bairro' => 'CENTRO',
    'D024_Cep' => '80000000', 'D024_Complemento' => '', 'D024_DDD_Telefone_1' => '41', 'D024_Telefone_1' => '33333333',
    'D020_Nome_Cidade' => 'CURITIBA', 'D020_Codigo_IBGE' => '4106902', 'D018_UF' => 'PR', 'D018_Codigo_IBGE' => '41', 'D018_Id' => '18',
    'D030_Nome_Pais' => 'BRASIL', 'D030_Codigo_Pais' => '1058', 'C004_Ambiente_NFe' => '2', 'C004_Versao_NFe' => '4.00',
    'C004_Casas_Decimais_Preco' => '2', 'C004_Ultimo_Numero_Serie_NFCE' => '2', 'C004_Nome_Empresa' => 'FIXAR', 'C004_Logradouro' => 'RUA B', 'C004_Numero' => '10',
    'C004_Bairro' => 'CENTRO', 'C004_Cep' => '80000000', 'C004_Cnpj' => '00.000.000/0001-00', 'C004_Inscricao_Estadual' => '123',
    'C004_CNAE_Fiscal' => '123', 'C004_Codigo_Regime_Tributario' => '3', 'C004_DDD_Telefone' => '41', 'C004_Telefone' => '33333333',
    'C004_Fax' => '', 'empresaCidade' => 'CURITIBA', 'empresaIbgeCidade' => '4106902', 'empresaUf' => 'PR',
    'empresaEstado' => 'PARANA', 'empresaIbgeUf' => '41', 'empresaUfId' => '18',
));
$comCliente = array('C031' => array('codigoClienteCupomFiscal' => '6726'));
$banco = (new BancoFalso())->quando('FROM C007', array(array('C007_T007_Id_PDV' => '0', 'T007_Id' => null)))
    ->quando('FROM C020', array(array('C020_Cupom_Fiscal_Cliente' => '10')))
    ->quando('FROM D024 JOIN C004', $partes);
[, $abriu, $b] = pedirJson('ven', 'pdv', 'comando/abrir', post: array(), envio: true, permissoes: $com, banco: $banco, hardness: $comCliente);
$passos = implode("\n", $b->passos);
exigir(($abriu['ok'] ?? false) === true && ($abriu['chave'] ?? '') === '1', 'venda nova abre: ' . json_encode($abriu));
exigir(str_contains($passos, 'INSERT INTO T007') && str_contains($passos, "'8'") && str_contains($passos, "'S'") && str_contains($passos, "'3'") && str_contains($passos, "'6726'") && str_contains($passos, 'T007_Serie') && str_contains($passos, "'2'") && str_contains($passos, 'T007_Numero_Controle'), 'grava NFC-e da empresa, PDV, cliente da C031, serie e controle: ' . $passos);

$soC020 = array('C031' => array('codigoClienteCupomFiscal' => '0'));
$banco = (new BancoFalso())->quando('FROM C007', array(array('C007_T007_Id_PDV' => '0', 'T007_Id' => null)))
    ->quando('FROM C020', array(array('C020_Cupom_Fiscal_Cliente' => '6726')))
    ->quando('FROM D024 WHERE D024_Id', array(array('D024_Id' => '6726')))
    ->quando('FROM D024 JOIN C004', $partes);
[, $abriu, $b] = pedirJson('ven', 'pdv', 'comando/abrir', post: array(), envio: true, permissoes: $com, banco: $banco, hardness: $soC020);
exigir(($abriu['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "'6726'"), 'sem C031 o cliente da C020 abre a venda: ' . json_encode($abriu) . ' ' . implode("\n", $b->passos));
exigir(str_contains($passos, "T007A_Flag_Conversao_Unidade") && str_contains($passos, "'N'") && str_contains($passos, 'C007_T007_Id_PDV'), 'PDV sem conversao e amarra a venda no usuario: ' . $passos);

$aberta = array(array('C007_T007_Id_PDV' => '50', 'T007_Id' => '50', 'T007_C004_Id' => '3'));
$banco = (new BancoFalso())->quando('FROM C007', $aberta);
[, $abriu, $b] = pedirJson('ven', 'pdv', 'comando/abrir', post: array(), envio: true, permissoes: $com, banco: $banco, hardness: $comCliente);
exigir(($abriu['ok'] ?? false) === true && ($abriu['chave'] ?? '') === '50' && !str_contains(implode("\n", $b->passos), 'INSERT INTO T007'), 'reabrir retoma a venda: ' . json_encode($abriu) . ' ' . implode("\n", $b->passos));

$outra = array(array('C007_T007_Id_PDV' => '50', 'T007_Id' => '50', 'T007_C004_Id' => '9'));
$banco = (new BancoFalso())->quando('FROM C007', $outra);
[, $abriu, $b] = pedirJson('ven', 'pdv', 'comando/abrir', post: array(), envio: true, permissoes: $com, banco: $banco);
exigir(($abriu['ok'] ?? true) === false && ($abriu['geral'] ?? '') === 'A nota não é desta empresa.' && !str_contains(implode("\n", $b->passos), 'INSERT INTO T007'), 'nota de outra empresa recusa: ' . json_encode($abriu));

$nota = array(array(
    'T007_Id' => '50', 'T007_C004_Id' => '3', 'T007_D024_Id' => '6726', 'T007_Flag_ACP' => '8', 'T007_Flag_PDV' => 'S',
    'T007_Cliente_Razao' => 'CONSUMIDOR', 'T007_Valor_Total_Produtos' => '20.00', 'T007_Valor_Total' => '20.00',
    'T007_Numero_Protocolo_Nfe' => '', 'T007_Flag_Travar_Nota' => 'N', 'T007_Casas_Decimais_Preco' => '2',
));
$produto = array(array(
    'D009_Id' => '15', 'D009_C004_Id' => '3', 'D001_Codigo_Produto' => 'M8', 'D001_Descricao_Produto' => 'Parafuso',
    'D037_Id' => '3', 'D037_Unidade' => 'UN', 'D009_Preco_1' => '10.00', 'D009_Preco_Loja' => '10.00',
    'D009_Valor_Custo_Unitario' => '4.00', 'D001_Codigo_Barras' => '789', 'D001_D005_Id' => '9',
    'D005_Id' => '9', 'D005_Classificacao_Fiscal' => '73181500', 'Aliquota_IPI' => '0', 'Percentual_Reducao_IPI' => '0',
    'D009_Quantidade_Estoque_Liquido' => '10',
));
$itemLinha = array(array(
    'T008_Id' => '1', 'T008_D009_Id' => '15', 'T008_Codigo_Produto' => 'M8', 'T008_Descricao_Produto' => 'Parafuso',
    'T008_Quantidade' => '2.000', 'T008_Valor_Preco_Sem_Desconto_Unitario' => '10.00', 'T008_Valor_Total_Preco' => '20.00',
    'T008_T007_Id' => '50', 'T008_T006_Id' => '0', 'T008_D006_Id' => '5',
));
$cabSimular = array(array(
    'empresa' => '3', 'cliente' => '6726', 'acp' => '8', 'data' => '2026-12-23',
    'D024_D018_Id' => '18', 'D024_Flag_Revenda_Consumidor' => 'C', 'D018_UF' => 'PR',
    'C004_D018_Id' => '18', 'C004_Percentual_PIS' => '1.65', 'C004_Percentual_COFINS' => '7.6',
));
$cfopLinha = array(array('D006_Id' => '5', 'D006_Codigo_CFOP' => '5102', 'D006_Flag_Isento_ICMS' => 'N', 'D059_Id' => '1', 'D059_Codigo_ST' => '00'));
$bancoItem = static function (array $itens = array()) use ($aberta, $nota, $produto, $cabSimular, $cfopLinha): BancoFalso {
    return (new BancoFalso())
        ->quando('FROM C007', $aberta)
        ->quando('retornaCFOP', array(array('D006_Id' => '5', 'D006_Codigo_CFOP' => '5102', 'qtdeRegras' => '1', 'D137_Flag_Inativar' => 'N', 'D006_Flag_Inativo' => 'N')))
        ->quando('stRetido', array())
        ->quando('D009_IPI_3', $produto)
        ->quando('INNER JOIN D024 ON D024_Id', $cabSimular)
        ->quando('FROM D006', $cfopLinha)
        ->quando('FROM D165', array())
        ->quando('FROM D009', $produto)
        ->quando('FROM T008', $itens)
        ->quando('FROM T007', $nota)
        ->quando('FROM T066', array(array('T066_Id' => '77')));
};

$banco = $bancoItem();
[, $incluiu, $b] = pedirJson('ven', 'pdv', 'comando/item', post: array('acao' => 'incluir', 'produto' => '15', 'quantidade' => '2', 'preco' => '10'), envio: true, permissoes: $com, banco: $banco);
$passos = implode("\n", $b->passos);
exigir(($incluiu['ok'] ?? false) === true, 'incluir o item: ' . json_encode($incluiu));
exigir(str_contains($passos, 'INSERT INTO T008') && str_contains($passos, 'T008_T066_Id') && str_contains($passos, "'77'") && str_contains($passos, 'CALL T008_Gravar_Totalizacao_4') && str_contains($passos, 'CALL T007_Gravar_Totalizacao_4'), 'incluir grava a locacao LOJA e totaliza item e nota: ' . $passos);
[, $venda] = pedirJson('ven', 'pdv', 'consulta/venda', permissoes: $com, banco: $bancoItem($itemLinha));
exigir(($venda['ok'] ?? false) === true && ($venda['totais']['total'] ?? '') === '20.00' && ($venda['itens'][0]['codigo'] ?? '') === 'M8', 'a venda mostra o item e o total: ' . json_encode($venda));

$banco = $bancoItem($itemLinha);
[, $alterou, $b] = pedirJson('ven', 'pdv', 'comando/item', post: array('acao' => 'alterar', 'item' => '1', 'quantidade' => '3', 'preco' => '10'), envio: true, permissoes: $com, banco: $banco);
$passos = implode("\n", $b->passos);
exigir(($alterou['ok'] ?? false) === true && str_contains($passos, 'UPDATE T008') && str_contains($passos, 'CALL T007_Gravar_Totalizacao_4'), 'alterar o item totaliza: ' . json_encode($alterou) . ' ' . $passos);

$banco = $bancoItem($itemLinha);
[, $excluiu, $b] = pedirJson('ven', 'pdv', 'comando/item', post: array('acao' => 'excluir', 'item' => '1'), envio: true, permissoes: $com, banco: $banco);
$passos = implode("\n", $b->passos);
exigir(($excluiu['ok'] ?? false) === true && str_contains($passos, 'DELETE FROM T008') && str_contains($passos, 'CALL T007_Gravar_Totalizacao_4'), 'excluir o item totaliza: ' . json_encode($excluiu) . ' ' . $passos);

[, $outraNota] = pedirJson('ven', 'pdv', 'comando/item', post: array('acao' => 'incluir', 'produto' => '15', 'quantidade' => '1', 'preco' => '10'), envio: true, permissoes: $com, banco: (new BancoFalso())->quando('FROM C007', $outra)->quando('FROM T007', array(array('T007_Id' => '99', 'T007_C004_Id' => '9'))));
exigir(($outraNota['ok'] ?? true) === false && ($outraNota['geral'] ?? '') === 'A nota não é desta empresa.', 'item em nota de outra empresa recusa: ' . json_encode($outraNota));

// Ticket 02: CPF no cabeçalho (ven015/form.php:288-323).
$notaCpf = $nota;
$notaCpf[0]['T007_Cliente_CNPJ_CPF'] = '';
$banco = (new BancoFalso())->quando('FROM C007', $aberta)->quando('FROM T007', $notaCpf);
[, $cpf, $b] = pedirJson('ven', 'pdv', 'comando/documento', post: array('documento' => '529.982.247-25'), envio: true, permissoes: $com, banco: $banco);
$passos = implode("\n", $b->passos);
exigir(($cpf['ok'] ?? false) === true && str_contains($passos, 'UPDATE T007') && str_contains($passos, 'T007_Cliente_CNPJ_CPF') && str_contains($passos, '52998224725'), 'CPF grava no cabecalho: ' . json_encode($cpf) . ' ' . $passos);

// CNPJ só com permiteGerarNFCPessoaJuridica (ven015/tab.php:38-40).
$semPj = array('C031' => array('permiteGerarNFCPessoaJuridica' => 'N', 'codigoClienteCupomFiscal' => '6726'));
$banco = (new BancoFalso())->quando('FROM C007', $aberta)->quando('FROM T007', $notaCpf);
[, $cnpj, $b] = pedirJson('ven', 'pdv', 'comando/documento', post: array('documento' => '11.222.333/0001-81'), envio: true, permissoes: $com, banco: $banco, hardness: $semPj);
exigir(($cnpj['ok'] ?? true) === false && str_contains((string) ($cnpj['geral'] ?? ''), 'pessoa jurídica') && !str_contains(implode("\n", $b->passos), 'UPDATE T007'), 'CNPJ recusa sem a opcao da empresa: ' . json_encode($cnpj) . ' ' . implode("\n", $b->passos));

$comPj = array('C031' => array('permiteGerarNFCPessoaJuridica' => 'S', 'codigoClienteCupomFiscal' => '6726'));
$banco = (new BancoFalso())->quando('FROM C007', $aberta)->quando('FROM T007', $notaCpf);
[, $cnpj, $b] = pedirJson('ven', 'pdv', 'comando/documento', post: array('documento' => '11.222.333/0001-81'), envio: true, permissoes: $com, banco: $banco, hardness: $comPj);
$passos = implode("\n", $b->passos);
exigir(($cnpj['ok'] ?? false) === true && str_contains($passos, 'UPDATE T007') && str_contains($passos, '11222333000181'), 'CNPJ grava com a opcao da empresa: ' . json_encode($cnpj) . ' ' . $passos);

// Desconto dentro da alçada à vista (ven015/form_func-ajax.php:288-331).
$alcada = array('C031' => array(
    'codigoClienteCupomFiscal' => '6726',
    'permiteGerarNFCPessoaJuridica' => 'S',
    'alcadaVendaSupervisor_descontoMinimoSupervisorAVista' => '34.00',
    'alcadaVendaSupervisor_descontoMaximoSupervisorAVista' => '38.50',
));
$notaDesc = $nota;
$notaDesc[0]['T007_Valor_Total_Produtos_Sem_Desconto'] = '20.00';
$notaDesc[0]['T007_Valor_Desconto'] = '0.00';
$banco = (new BancoFalso())->quando('FROM C007', $aberta)->quando('FROM T007', $notaDesc)->quando('FROM C035', array());
[, $desc, $b] = pedirJson('ven', 'pdv', 'comando/desconto', post: array('valor' => '4,00'), envio: true, permissoes: $com, banco: $banco, hardness: $alcada);
$passos = implode("\n", $b->passos);
exigir(($desc['ok'] ?? false) === true && str_contains($passos, 'UPDATE T007') && str_contains($passos, 'T007_Valor_Desconto') && str_contains($passos, '4'), 'desconto dentro da alcada grava: ' . json_encode($desc) . ' ' . $passos);

$banco = (new BancoFalso())->quando('FROM C007', $aberta)->quando('FROM T007', $notaDesc)->quando('FROM C035', array());
[, $acima, $b] = pedirJson('ven', 'pdv', 'comando/desconto', post: array('valor' => '10,00'), envio: true, permissoes: $com, banco: $banco, hardness: $alcada);
$passos = implode("\n", $b->passos);
exigir(($acima['ok'] ?? true) === false && str_contains((string) ($acima['geral'] ?? ''), 'maior que') && str_contains((string) ($acima['geral'] ?? ''), '34') && !str_contains($passos, 'UPDATE T007'), 'desconto acima da alcada pede autorizacao e nao grava: ' . json_encode($acima) . ' ' . $passos);

// 35% passa do mínimo 34 e cabe no máximo do supervisor 38,50 (autoriza.php:99-164).
$senhaSuper = password_hash('segredo12', PASSWORD_BCRYPT);
$supervisor = array(array(
    'C007_Id' => '9', 'C007_Login' => 'super', 'C007_Senha' => $senhaSuper,
    'C007_Flag_Vendedor' => 'S', 'C007_Ativo' => 'S',
));
$banco = (new BancoFalso())
    ->quando('C007_T007_Id_PDV', $aberta)
    ->quando('C007_Login', $supervisor)
    ->quando('FROM T007', $notaDesc);
[, $autorizou, $b] = pedirJson('ven', 'pdv', 'comando/autorizar', post: array('login' => 'super', 'senha' => 'segredo12', 'valor' => '7,00'), envio: true, permissoes: $com, banco: $banco, hardness: $alcada);
$passos = implode("\n", $b->passos);
exigir(($autorizou['ok'] ?? false) === true && str_contains($passos, 'INSERT INTO C035') && str_contains($passos, "'T007'") && str_contains($passos, "'50'") && str_contains($passos, "'9'"), 'supervisor autoriza o desconto: ' . json_encode($autorizou) . ' ' . $passos);

$banco = (new BancoFalso())
    ->quando('C007_T007_Id_PDV', $aberta)
    ->quando('FROM T007', $notaDesc)
    ->quando('FROM C035', array(array('C035_Valor' => '35.00')));
[, $desc, $b] = pedirJson('ven', 'pdv', 'comando/desconto', post: array('valor' => '7,00'), envio: true, permissoes: $com, banco: $banco, hardness: $alcada);
$passos = implode("\n", $b->passos);
exigir(($desc['ok'] ?? false) === true && str_contains($passos, 'T007_Valor_Desconto') && str_contains($passos, '7'), 'com autorizacao o desconto acima da alcada grava: ' . json_encode($desc) . ' ' . $passos);

// Vendedor da nota (ven015/form.php:540-584).
$vendedor = array(array('C007_Id' => '12', 'C007_Ativo' => 'S', 'C007_Flag_Vendedor' => 'V', 'C007_Primeiro_Nome' => 'ANA'));
$banco = (new BancoFalso())
    ->quando('C007_T007_Id_PDV', $aberta)
    ->quando('FROM T007', $notaDesc)
    ->quando('C007_Flag_Vendedor', $vendedor);
[, $trocou, $b] = pedirJson('ven', 'pdv', 'comando/vendedor', post: array('vendedor' => '12'), envio: true, permissoes: $com, banco: $banco);
$passos = implode("\n", $b->passos);
exigir(($trocou['ok'] ?? false) === true && str_contains($passos, 'UPDATE T007') && str_contains($passos, 'T007_C007_Id_Vendedor_Interno') && str_contains($passos, "'12'"), 'trocar o vendedor grava na nota: ' . json_encode($trocou) . ' ' . $passos);

// Cancelar venda aberta (ven015/form_func-ajax.php:10-18 e VEN003.php:17477-17709).
$banco = (new BancoFalso())
    ->quando('C007_T007_Id_PDV', $aberta)
    ->quando('FROM T007', $notaDesc)
    ->quando('FROM T002', array())
    ->quando('FROM T127', array())
    ->quando('FROM T008', $itemLinha);
[, $cancelou, $b] = pedirJson('ven', 'pdv', 'comando/cancelar', post: array(), envio: true, permissoes: $com, banco: $banco);
$passos = implode("\n", $b->passos);
exigir(($cancelou['ok'] ?? false) === true && str_contains($passos, 'DELETE FROM T007') && str_contains($passos, 'C007_T007_Id_PDV'), 'cancelar apaga a nota aberta e limpa a venda do usuario: ' . json_encode($cancelou) . ' ' . $passos);

$menu = require dirname(__DIR__) . '/menu/entradas.php';
$pdv = array_values(array_filter($menu, static fn (array $e): bool => ($e['codigo'] ?? '') === 'PDV' || ($e['tela'] ?? '') === 'ven/pdv' || ($e['atalho'] ?? '') === 'F8'));
exigir($pdv === array(), 'o PDV saiu do menu, o F8 deixa de abrir o Hardness e a tela já começada não entra: ' . json_encode($pdv));

echo "ok\n";
