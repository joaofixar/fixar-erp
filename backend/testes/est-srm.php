<?php

// O S.R.M. (est/srm): a lista de fornecedores com notas recebidas, a do srm001GridFornecedores
// (src/hardness3/prog/srm/srm001/grid.php:2036-2226), pela C029 181.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Tela as Rota;

[$status] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array());
exigir($status === 403, 'sem a C029 181 nao le: ' . $status);

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM T013', array(array(
        'D024_Id' => '55', 'D024_Nome_Empresa' => 'ACO FORTE LTDA', 'Cidade' => 'JOINVILLE/SC',
        'D024_Cnpj' => '12345678000199', 'Total' => '10.500,00',
    )));
$query = 'pagina=1&' . rawurlencode('D024_Nome_Empresa, D024_Nome_Fantasia') . '=aco'
    . '&T013_Data_Emissao[0]=01/11/2026&T013_Data_Emissao[1]=30/11/2026';
[$status, $lista] = pedirJson('est', 'srm', '', $query, permissoes: array(181), banco: $banco);
exigir($status === 200, 'com a 181 le: ' . $status . ' ' . json_encode($lista));
exigir(array_column($lista['colunas'], 'rotulo') === array('Código', 'Razão social', 'Cidade/UF', 'CNPJ', 'Total R$'), 'as colunas do srm001GridFornecedores: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
exigir($lista['linhas'][0]['chave'] === '55' && $lista['linhas'][0]['celulas'][4] === '10.500,00', 'a linha vem pronta: ' . json_encode($lista['linhas'][0]));

$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T013_Numero_Nota_Fiscal != ''") && str_contains($sql, "T013_Flag_Cancelada != 'S'"), 'so notas numeradas e nao canceladas (grid.php:2073-2074): ' . $sql);
exigir(str_contains($sql, 'GROUP BY D024_Id') && str_contains($sql, 'ORDER BY D024_Nome_Empresa'), 'um fornecedor por linha, pela razao social');
exigir(str_contains($sql, "(D024_Nome_Empresa LIKE '%aco%' OR D024_Nome_Fantasia LIKE '%aco%')"), 'o filtro fornecedor cobre razao e fantasia');
exigir(str_contains($sql, "T013_Data_Emissao >= '2026-11-01'") && str_contains($sql, "T013_Data_Emissao < '2026-12-01'"), 'o periodo filtra a emissao da nota');
exigir(str_contains($sql, 'T013_C004_Id = 3'), 'so as notas da empresa da sessao: ' . $sql);
exigir(!str_contains($sql, 'C007_Id ='),'fora do perfil 26 ve todos os fornecedores');

// Perfil 26 (vendedor) vê só os fornecedores dele (grid.php:2061-2072).
$banco = new BancoFalso();
// O pedirJson não passa o perfil: a rota direto.
Rota::atender(true, $banco, '', 'pagina=1&' . rawurlencode('D024_Nome_Empresa, D024_Nome_Fantasia') . '=aco', permissoes: array(181), modulo: 'est', tela: 'srm', perfil: 26, usuario: 7, hardness: array('empresaAtual' => 3), formato: 'json');
exigir(str_contains($banco->ultima('LIMIT'), 'C007_Id = 7'), 'o perfil 26 ve so os fornecedores do proprio vendedor: ' . $banco->ultima('LIMIT'));

// Filtro obrigatório (grid.php:2039): sem filtro, a lista não consulta a T013.
$banco = new BancoFalso();
[$status, $lista] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array(181), banco: $banco);
exigir($status === 200 && $banco->ultima('FROM T013') === '', 'sem filtro nao le a base: ' . json_encode($lista));

// A linha abre a visão do fornecedor (srm001ContentPrincipalSRM) na ficha genérica do modelo F.
exigir($lista['edicao'] === 'ficha', 'a linha abre a ficha: ' . json_encode($lista['edicao'] ?? null));
exigir($lista['incluir']['permitido'] === false, 'o S.R.M. nao inclui fornecedor: ' . json_encode($lista['incluir']));

// O cabeçalho do fornecedor: srm001InfoCliente e srm001Observacoes (outro.php:8-113 e 318-340).
// O srm001DadosFinanceiro fica de fora: o HTML dele está comentado (outro.php:262-305).
$banco = (new BancoFalso())->quando('FROM D024', array(array(
    'D024_Id' => '55', 'D024_Nome_Empresa' => 'ACO FORTE LTDA', 'D024_Nome_Fantasia' => 'ACO FORTE',
    'D024_Endereco' => 'RUA A', 'D024_Numero' => '10', 'D024_Bairro' => 'CENTRO', 'D020_Nome_Cidade' => 'JOINVILLE',
    'D018_UF' => 'SC', 'C007_Primeiro_Nome' => 'ANA', 'D024_DDD_Telefone_1' => '47', 'D024_Telefone_1' => '30001000',
    'D024_Cnpj' => '12345678000199', 'D024_Cpf' => '', 'D024_Inscricao_Estadual' => '', 'D024_E_Mail' => 'compras@aco.com',
    'D024_Nome_Contato' => 'JOAO', 'D024_Observacao_Comercial' => 'Entrega so de manha', 'D024_Observacao_Financeiro' => 'Boleto 28 dias',
)));
[$status, $fornecedor] = pedirJson('est', 'srm', 'consulta/fornecedor', 'id=55', permissoes: array(181), banco: $banco);
exigir($status === 200 && $fornecedor['razao'] === 'ACO FORTE LTDA' && $fornecedor['fantasia'] === 'ACO FORTE', 'o cadastro do fornecedor: ' . json_encode($fornecedor));
exigir($fornecedor['documento'] === array('tipo' => 'CNPJ', 'numero' => '12345678000199'), 'CNPJ, ou CPF sem CNPJ (outro.php:16-20)');
exigir($fornecedor['cidade'] === 'JOINVILLE/SC' && $fornecedor['vendedor'] === 'ANA' && $fornecedor['telefone'] === '47-30001000' && $fornecedor['ie'] === '', 'cidade, vendedor, telefone e IE vazia (o legado mostra FALTA)');
exigir($fornecedor['observacoes'] === array('comercial' => 'Entrega so de manha', 'financeiro' => 'Boleto 28 dias'), 'as observacoes so para leitura');
exigir(str_contains($banco->ultima('FROM D024'), "WHERE D024_Id = '55'"), 'le o fornecedor pedido');

// A ficha: o cadastro só para ler, o cabeçalho e as listas do fornecedor em abas; gravar é recusado.
[$status, $ficha] = pedirJson('est', 'srm', 'form', 'acaoId=55', permissoes: array(181, 21, 170, 171, 22, 139, 133), banco: $banco);
exigir($status === 200, 'a ficha abre: ' . $status . ' ' . json_encode($ficha));
exigir(($ficha['gravar']['permitido'] ?? true) === false, 'a ficha nao grava: ' . json_encode($ficha['gravar'] ?? null));
exigir(($ficha['cabecalho']['titulo'] ?? '') === 'ACO FORTE LTDA', 'o cabecalho leva a razao social: ' . json_encode($ficha['cabecalho'] ?? null));
exigir(array_column($ficha['filhas'] ?? array(), 'rotulo') === array('Notas Recebidas', 'Produtos das notas', 'Recebidas por e-mail', 'Cotações', 'Produtos das cotações', 'Ordens', 'Produtos das ordens', 'Conhecimentos', 'Pagar', 'E-mail'),
    'as listas do fornecedor: ' . json_encode(array_column($ficha['filhas'] ?? array(), 'rotulo')));
[$status] = pedirJson('est', 'srm', 'consulta/fornecedor', 'id=55 OR 1', permissoes: array(181));
exigir($status === 404, 'id invalido nao chega ao SQL: ' . $status);
[$status] = pedirJson('est', 'srm', 'consulta/fornecedor', 'id=55', permissoes: array());
exigir($status === 403, 'sem a 181 nao le o fornecedor');

// Os recentes: as abas de fornecedor do srm001TabPrincipal (tab.php:7-22), com o nome do campo da C031 SRMNomeTab.
$banco = (new BancoFalso())->quando('FROM T240', array(
    array('D024_Id' => '55', 'D024_Nome_Empresa' => 'ACO FORTE LTDA', 'D024_Nome_Fantasia' => 'ACO FORTE'),
    array('D024_Id' => '60', 'D024_Nome_Empresa' => 'PARAFUSOS SUL SA', 'D024_Nome_Fantasia' => ''),
));
[$status, $recentes] = pedirJson('est', 'srm', 'consulta/recentes', '', permissoes: array(181), banco: $banco);
exigir($status === 200 && $recentes['fornecedores'] === array(array('id' => '55', 'nome' => 'ACO FORTE'), array('id' => '60', 'nome' => '')), 'o nome padrao e a fantasia: ' . json_encode($recentes));
$sql = $banco->ultima('FROM T240');
exigir(str_contains($sql, "T240_C007_Id = '7'") && str_contains($sql, "T240_Status = 'A'") && str_contains($sql, 'ORDER BY T240_Ordem LIMIT 7'), 'os 7 abertos do usuario, pela ordem: ' . $sql);
[, $recentes] = pedirJson('est', 'srm', 'consulta/recentes', '', permissoes: array(181), banco: $banco, hardness: array('C031' => array('SRMNomeTab' => 'D024_Nome_Empresa')));
exigir($recentes['fornecedores'][1]['nome'] === 'PARAFUSOS SUL SA', 'a C031 escolhe a razao social');

// Lembrar um fornecedor: o adicionarFornecedor (form_func-ajax.php:26-53).
$banco = (new BancoFalso())->quando('COUNT(*)', array(array('quantos' => '2', 'ultima' => '4')));
[$status, $feito] = pedirJson('est', 'srm', 'comando/lembrar', '', array('id' => '55'), true, permissoes: array(181), banco: $banco);
exigir($status === 200 && $feito['ok'] === true, 'lembra o fornecedor: ' . json_encode($feito));
exigir(in_array("UPDATE T240 SET T240_Status = 'F' WHERE T240_C007_Id = '7' AND T240_D024_Id = '55' AND T240_Status = 'A'", $banco->passos, true), 'o que ja estava aberto vai para o fim: ' . json_encode($banco->passos));
exigir(in_array("INSERT INTO T240 (T240_D024_Id, T240_C007_Id, T240_Data, T240_Status, T240_Ordem) VALUES ('55', '7', CURDATE(), 'A', '5')", $banco->passos, true), 'entra depois do ultimo: ' . json_encode($banco->passos));
exigir(str_contains($banco->ultima('COUNT(*)'), "T240_D024_Id != '55'"), 'o proprio fornecedor nao conta no limite');
$banco = (new BancoFalso())->quando('COUNT(*)', array(array('quantos' => '0', 'ultima' => null)));
pedirJson('est', 'srm', 'comando/lembrar', '', array('id' => '55'), true, permissoes: array(181), banco: $banco);
exigir(in_array("INSERT INTO T240 (T240_D024_Id, T240_C007_Id, T240_Data, T240_Status, T240_Ordem) VALUES ('55', '7', CURDATE(), 'A', '0')", $banco->passos, true), 'o primeiro entra na ordem 0: ' . json_encode($banco->passos));
$banco = (new BancoFalso())->quando('COUNT(*)', array(array('quantos' => '7', 'ultima' => '6')));
[, $feito] = pedirJson('est', 'srm', 'comando/lembrar', '', array('id' => '55'), true, permissoes: array(181), banco: $banco);
exigir($feito === array('ok' => false, 'geral' => 'Limite de tabs. Feche uma tab para abrir outra.') && $banco->passos === array(), 'com 7 abertos recusa sem gravar: ' . json_encode($feito));

$banco = (new BancoFalso())->quando('COUNT(*)', array(array('quantos' => '1', 'ultima' => '0')));
$banco->recusar = array('INSERT INTO T240');
[, $feito] = pedirJson('est', 'srm', 'comando/lembrar', '', array('id' => '55'), true, permissoes: array(181), banco: $banco);
exigir($feito['ok'] === false && end($banco->passos) === 'ROLLBACK', 'a falha ao gravar desfaz o fechamento: ' . json_encode($banco->passos));

// Esquecer: o removerFornecedor (form_func-ajax.php:54-57), só do usuário.
$banco = new BancoFalso();
[, $feito] = pedirJson('est', 'srm', 'comando/esquecer', '', array('id' => '55'), true, permissoes: array(181), banco: $banco);
exigir($feito['ok'] === true && in_array("UPDATE T240 SET T240_Status = 'F' WHERE T240_C007_Id = '7' AND T240_D024_Id = '55' AND T240_Status = 'A'", $banco->passos, true), 'esquece so o do usuario: ' . json_encode($banco->passos));

// O menu: notas, conhecimentos e análise saem do Hardness, e o S.R.M. antigo sai junto.
$fonte = require dirname(__DIR__) . '/menu/entradas.php';
$menu = array_column(array_map(static fn ($e) => array($e['grupo'] . '|' . $e['nome'], $e), $fonte), 1, 0);
exigir(($menu['Estoque|Notas Fiscais Recebidas']['tela'] ?? '') === 'est/notasrecebidas' && ($menu['Estoque|Notas Fiscais Recebidas']['c029'] ?? null) === 21, 'o menu abre as notas');
exigir(($menu['Estoque|Conhecimentos']['tela'] ?? '') === 'est/conhecimentos' && ($menu['Estoque|Conhecimentos']['c029'] ?? null) === 22, 'o menu abre os conhecimentos');
exigir(($menu['Estoque|Análise de Ordem de compra']['tela'] ?? '') === 'est/ordemanalise' && ($menu['Estoque|Análise de Ordem de compra']['c029'] ?? null) === 173, 'o menu abre a analise');
exigir(($menu['Estoque|S.R.M.']['tela'] ?? '') === 'est/srm' && ($menu['Estoque|S.R.M.']['codigo'] ?? '') === 'SRM' && !isset($menu['Estoque|S.R.M. (novo)']), 'o S.R.M. do menu e o novo');
exigir(!str_contains(var_export($fonte, true), 'srm001ContentPrincipal') && !str_contains(var_export($fonte, true), 'est004ContentPrincipal') && !str_contains(var_export($fonte, true), 'est005ContentPrincipal') && !str_contains(var_export($fonte, true), 'est016ContentPrincipalAnalise'), 'o Hardness dessas telas saiu do menu');

[, $ficha] = pedirJson('est', 'srm', 'form', 'acaoId=55', permissoes: array(181, 21, 170, 171, 22, 139, 133), banco: new BancoFalso());
foreach ($ficha['filhas'] ?? array() as $filha) {
    exigir(str_starts_with((string) ($filha['rota'] ?? ''), '/fx/'), 'a visao do fornecedor abre tela nova: ' . json_encode($filha));
}

echo "ok\n";
