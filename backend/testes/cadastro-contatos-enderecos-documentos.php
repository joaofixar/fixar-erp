<?php

// As listas da ficha de Clientes e Fornecedores (cad/contatos, cad/enderecos e cad/documentos):
// presas ao cadastro, com as travas 232, 233 e 237 do cad001, a D013A ao lado do contato, o CNPJ
// ou CPF do endereço pela pessoa e o arquivo do documento na pasta do cliente.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Cad\Contatos\Regras as Contatos;
use Fx\Prog\Cad\Documentos\Regras as Documentos;
use Fx\Prog\Cad\Documentos\Tela as TelaDocumentos;
use Fx\Prog\Cad\Enderecos\Regras as Enderecos;

/** O cliente 15, com o contato 20, o endereço 30 e o documento 40 (doc.pdf). */
function bancoCliente(string $novoId = '50'): BancoFalso
{
    return (new BancoFalso(array(), $novoId))
        ->quando('COUNT(*)', array(array('n' => 1)))
        ->quando('FROM D024 WHERE D024_Id', array(array('D024_Id' => '15', 'D024_Nome_Empresa' => 'ACME', 'D024_Flag_Cliente' => 'S', 'D024_Flag_Fornecedor' => 'N', 'D024_Flag_Ativo' => 'S')))
        ->quando('D087_D024_Id, D087_Nome_Arquivo FROM D087', array(array('D087_D024_Id' => '15', 'D087_Nome_Arquivo' => 'doc.pdf')))
        ->quando('FROM D087 WHERE D087_Id', array(array('D087_Id' => '40', 'D087_D024_Id' => '15', 'D087_Nome_Arquivo' => 'doc.pdf')))
        ->quando('FROM D013 WHERE D013_Id', array(array('D013_Id' => '20', 'D013_D024_Id' => '15', 'D013_Nome_Contato' => 'MARIA')))
        ->quando('FROM D148 WHERE D148_Id', array(array('D148_Id' => '30', 'D148_D024_Id' => '15')));
}

$cliente = array(1);
$json = static fn (array $dados): string => json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

// A ficha do cliente leva as três listas.
[$status, $ficha] = pedirJson('cad', 'clientes', 'form', 'acaoId=15', permissoes: $cliente, banco: bancoCliente());
exigir($status === 200 && array_column($ficha['filhas'] ?? array(), 'id') === array('contatos', 'enderecos', 'documentos'), 'a ficha leva contatos, enderecos e documentos: ' . $json($ficha['filhas'] ?? array()));
exigir(array_column($ficha['filhas'], 'edicao') === array('aoLado', 'janela', 'aoLado'), 'contatos e documentos editam ao lado, enderecos em janela');

// Contatos: só os do cliente; gravar marca a D013A; a 232 trava.
[$status, $lista, $banco] = pedirJson('cad', 'clientes', 'filha/contatos/15/', permissoes: $cliente, banco: bancoCliente());
exigir($status === 200 && str_contains($banco->ultima('FROM D013'), "D013_D024_Id = '15'"), 'a lista so ve os contatos do cliente: ' . $banco->ultima('FROM D013'));
exigir(array_column($lista['colunas'], 'rotulo') === array('Nome', 'Email', 'Telefone', 'Telefone 2', 'Celular', 'Nascimento', 'Tipo', 'Ativo', 'Env. Cert'), 'a lista leva as colunas do cad001GridContatos');
$contato = array('D013_Nome_Contato' => 'Maria', 'D013_Flag_Ativo' => 'S', 'D013_Flag_Ecommerce' => 'N');
[, $resposta, $banco] = pedirJson('cad', 'clientes', 'filha/contatos/15/form', post: $contato, envio: true, permissoes: $cliente, banco: bancoCliente());
exigir(($resposta['ok'] ?? false) === true && str_starts_with($banco->passos[0], 'INSERT INTO D013 ') && str_contains($banco->passos[0], "'15'"), 'grava o contato no cliente: ' . $json($resposta));
exigir(str_contains($banco->passos[1] ?? '', "INSERT INTO D013A (D013A_D013_Id, D013A_Data_Inclusao) VALUES ('50', NOW()) ON DUPLICATE KEY UPDATE"), 'a inclusao marca a D013A: ' . ($banco->passos[1] ?? ''));
[, , $banco] = pedirJson('cad', 'clientes', 'filha/contatos/15/form', 'acaoId=20', $contato, true, $cliente, bancoCliente());
exigir(str_contains(implode("\n", $banco->passos), 'D013A_Data_Ultima_Alteracao = NOW()'), 'a alteracao marca a D013A');
[, $resposta, $banco] = pedirJson('cad', 'clientes', 'filha/contatos/15/form', post: $contato, envio: true, permissoes: array(1, Contatos::TRAVA), banco: bancoCliente());
exigir($banco->passos === array() && str_contains($json($resposta), Contatos::MENSAGEM), 'a 232 nao grava contato');
[, $resposta, $banco] = pedirJson('cad', 'clientes', 'filha/contatos/15/comando/excluir', post: array('chave' => '20', 'confirmado' => 'S'), envio: true, permissoes: array(1, Contatos::TRAVA), banco: bancoCliente());
exigir($banco->passos === array() && ($resposta['geral'] ?? '') === Contatos::MENSAGEM, 'a 232 nao exclui contato: ' . $json($resposta));
[, $resposta, $banco] = pedirJson('cad', 'clientes', 'filha/contatos/15/comando/excluir', post: array('chave' => '20', 'confirmado' => 'S'), envio: true, permissoes: $cliente, banco: bancoCliente());
exigir(str_contains(implode("\n", $banco->passos), "DELETE FROM D013A WHERE D013A_D013_Id = '20'"), 'excluir leva a D013A junto: ' . $json($resposta) . implode("\n", $banco->passos));

// Endereços: CNPJ para a jurídica, CPF para a física; a 233 trava.
$endereco = array('D148_Nome' => 'DEPOSITO', 'D148_Rua' => 'RUA A', 'D148_Numero' => '1', 'D148_Bairro' => 'CENTRO', 'D148_Cep' => '01001-000',
    'D148_DDD_Telefone' => '11', 'D148_Telefone' => '5555', 'D148_D018_Id' => '20', 'D148_D020_Id' => '4075', 'D148_D030_Id' => '271');
[, $resposta, $banco] = pedirJson('cad', 'clientes', 'filha/enderecos/15/form', post: $endereco + array(Fx\Prog\Cad\Enderecos\Formulario::PESSOA => 'J'), envio: true, permissoes: $cliente, banco: bancoCliente());
exigir($banco->passos === array() && ($resposta['erros']['D148_Cnpj'] ?? '') === Enderecos::PREENCHA, 'a juridica pede o CNPJ: ' . $json($resposta));
[, $resposta, $banco] = pedirJson('cad', 'clientes', 'filha/enderecos/15/form', post: $endereco + array(Fx\Prog\Cad\Enderecos\Formulario::PESSOA => 'F', 'D148_Cpf' => '529.982.247-25'), envio: true, permissoes: $cliente, banco: bancoCliente());
exigir(($resposta['ok'] ?? false) === true && str_starts_with($banco->passos[0], 'INSERT INTO D148 '), 'a fisica com CPF grava: ' . $json($resposta));
[, $resposta, $banco] = pedirJson('cad', 'clientes', 'filha/enderecos/15/form', post: $endereco, envio: true, permissoes: array(1, Enderecos::TRAVA), banco: bancoCliente());
exigir($banco->passos === array() && str_contains($json($resposta), Enderecos::MENSAGEM), 'a 233 nao grava endereco');

// Documentos: o arquivo é obrigatório na inclusão e fica em documentos/D024_00015/{id}.{ext}.
$dados = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-documentos-' . getmypid();
$origem = tempnam(sys_get_temp_dir(), 'fxd');
file_put_contents($origem, '%PDF doc');
$pasta = $dados . '/documentos/D024_00015';
register_shutdown_function(static function () use ($dados, $origem, $pasta): void {
    @array_map('unlink', glob($pasta . '/*') ?: array());
    @rmdir($pasta);
    @array_map('unlink', glob($dados . '/entregas/*') ?: array());
    @rmdir($dados . '/entregas');
    @rmdir($dados . '/documentos');
    @rmdir($dados);
    @unlink($origem);
});
[$status, $form] = pedirJson('cad', 'clientes', 'filha/documentos/15/form', permissoes: $cliente, banco: bancoCliente());
exigir($status === 200 && ($form['campos'][0]['tipo'] ?? '') === 'arquivo', 'o documento leva o campo arquivo');
[, $resposta, $banco] = pedirJson('cad', 'clientes', 'filha/documentos/15/form', post: array('D087_Descricao' => 'CONTRATO'), envio: true, permissoes: $cliente, banco: bancoCliente('40'), dados: $dados);
exigir($banco->passos === array() && ($resposta['erros'][Documentos::CAMPO_ARQUIVO] ?? '') === Documentos::SEM_ARQUIVO, 'sem arquivo nao inclui: ' . $json($resposta));
$arquivo = array(Documentos::CAMPO_ARQUIVO => array('nome' => 'doc.pdf', 'origem' => $origem));
[, $resposta, $banco] = pedirJson('cad', 'clientes', 'filha/documentos/15/form', post: array('D087_Descricao' => 'CONTRATO'), envio: true, permissoes: $cliente, banco: bancoCliente('40'), arquivos: $arquivo, dados: $dados);
exigir(($resposta['ok'] ?? false) === true && str_contains($banco->passos[0], "'doc.pdf'"), 'o documento grava com o nome do arquivo: ' . $json($resposta));
exigir(str_contains($banco->passos[1] ?? '', 'UPDATE D087 SET D087_C007_Id = ') && str_contains($banco->passos[1], 'D087_Data_Hora_UpLoad = NOW()'), 'quem enviou e quando: ' . ($banco->passos[1] ?? ''));
exigir(file_get_contents($pasta . '/40.pdf') === '%PDF doc', 'o arquivo fica na pasta do cliente');
[, $aberto] = pedirJson('cad', 'clientes', 'filha/documentos/15/comando/' . TelaDocumentos::ABRIR, post: array('chave' => '40'), envio: true, permissoes: $cliente, banco: bancoCliente(), entregas: $dados . '/entregas', dados: $dados);
exigir(($aberto['ok'] ?? false) === true && isset($aberto['arquivo']['rota']), 'abrir entrega o documento: ' . $json($aberto));
[, $semArquivo] = pedirJson('cad', 'clientes', 'filha/documentos/15/comando/' . TelaDocumentos::ABRIR, post: array('chave' => '40'), envio: true, permissoes: $cliente, banco: bancoCliente(), dados: $dados . '/outra');
exigir(($semArquivo['geral'] ?? '') === TelaDocumentos::SEM_ARQUIVO, 'sem o arquivo abrir avisa');
[, $resposta, $banco] = pedirJson('cad', 'clientes', 'filha/documentos/15/form', post: array('D087_Descricao' => 'X'), envio: true, permissoes: array(1, Documentos::TRAVA), banco: bancoCliente(), arquivos: $arquivo, dados: $dados);
exigir($banco->passos === array() && str_contains($json($resposta), Documentos::MENSAGEM), 'a 237 nao grava documento');

echo "ok\n";
