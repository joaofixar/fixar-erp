<?php

// Certificados (cad/cad007) em JSON: lista, ficha com arquivo ou link, a 186/187 com o
// pré-cadastro do produto, Abrir arquivo e a lista filha dos produtos (T303).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Tela as Rota;
use Fx\Framework\Tela\Regras as RegrasBase;
use Fx\Prog\Cad\Cad007\Regras;
use Fx\Prog\Cad\Cad007\Tela;

/** O certificado 42 tem o arquivo cert.pdf; $preCadastro é o flag do produto dele. */
function bancoCertificado(string $preCadastro = 'N'): BancoFalso
{
    return (new BancoFalso(array(), '42'))
        ->quando('AS flag FROM T140', array(array('flag' => $preCadastro)))
        ->quando('T140_Nome_Arquivo AS nome', array(array('nome' => 'cert.pdf')))
        ->quando('COUNT(*)', array(array('n' => 1)))
        ->quando('FROM T140 WHERE T140_Id', array(array('T140_Id' => '42', 'T140_Nome_Arquivo' => 'cert.pdf', 'T140_Link' => '')));
}

$dados = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-certificados-' . getmypid();
$origem = tempnam(sys_get_temp_dir(), 'fxc');
file_put_contents($origem, '%PDF falso');
register_shutdown_function(static function () use ($dados, $origem): void {
    @unlink($dados . '/certificados/42.pdf');
    @rmdir($dados . '/certificados');
    @rmdir($dados);
    @unlink($origem);
});
$envio = static fn (string $nome): array => array(Regras::CAMPO_ARQUIVO => array('nome' => $nome, 'origem' => $GLOBALS['origem']));

// Pedida pela janela do Hardness, a tela entrega o nó do React.
exigir(Rota::atender(true, modulo: 'cad', tela: 'cad007')['corpo'] === '<div data-fx-tela="/fx/cad/cad007/"></div>', 'a janela recebe o no do react');

// Lista: os produtos da T303 ou o antigo da T140, num GROUP BY por certificado.
[$status, $lista, $banco] = pedirJson('cad', 'cad007', query: 'D024_Nome_Fantasia=acme', banco: bancoCertificado());
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Id', 'Tipo', 'Certificadora', 'Emissão', 'Validade', 'Produtos', 'Fornecedor', 'Arquivo'), 'a lista leva as colunas do legado, sem as livres');
$select = $banco->ultima('LIMIT 0, 20');
exigir(str_contains($select, 'left join T303 on T140_Id=T303_T140_Id') && str_contains($select, "WHERE D024_Nome_Fantasia LIKE '%acme%'\nGROUP BY T140_Id"), 'o filtro entra antes do group by: ' . $select);

// Ficha: o arquivo é campo do desktop, com as extensões que a pasta aceita.
[$status, $ficha] = pedirJson('cad', 'cad007', 'form', 'acaoId=42', banco: bancoCertificado());
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('T140_D024_Id', 'T140_Data_Emissao', 'T140_Data_Validade', 'T140_Tipo_Certificado', 'T140_Certificadora', 'T140_Nome_Arquivo', 'T140_Link'), 'a ficha leva os campos do cad007form01');
$arquivo = $ficha['campos'][5];
exigir($arquivo['tipo'] === 'arquivo' && $arquivo['extensoes'] === Regras::EXTENSOES && !isset($arquivo['maiusculas']), 'o arquivo vai como campo arquivo');
exigir(($ficha['filhas'][0]['id'] ?? '') === 'produtos' && $ficha['filhas'][0]['edicao'] === 'aoLado', 'os produtos sao lista filha com o formulario ao lado');
exigir(array_column($ficha['comandos'] ?? array(), 'nome') === array(Tela::ABRIR, 'excluir'), 'a ficha abre o arquivo e exclui');

// Gravar: 186 ou 187 incluem; alterar segue o pré-cadastro do produto.
$campos = array('T140_Tipo_Certificado' => 'iso', 'T140_Certificadora' => 'acme', 'T140_Link' => '');
[, $resposta, $banco] = pedirJson('cad', 'cad007', 'form', post: $campos, envio: true, permissoes: array(9), banco: bancoCertificado());
exigir($banco->passos === array() && str_contains(json_encode($resposta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), Regras::MENSAGEM), 'sem 186 nem 187 nao inclui');
[, , $banco] = pedirJson('cad', 'cad007', 'form', 'acaoId=42', $campos, true, array(187), bancoCertificado('S'));
exigir(str_starts_with($banco->passos[0] ?? '', 'UPDATE T140 SET '), 'a 187 altera o certificado de produto em pre-cadastro');
[, , $banco] = pedirJson('cad', 'cad007', 'form', 'acaoId=42', $campos, true, array(186), bancoCertificado('S'));
exigir($banco->passos === array(), 'a 186 nao altera o de pre-cadastro');

// Arquivo e link não andam juntos; a extensão fora da lista não grava.
[, $resposta, $banco] = pedirJson('cad', 'cad007', 'form', post: array('T140_Link' => 'http://x') + $campos, envio: true, permissoes: array(186), banco: bancoCertificado(), arquivos: $envio('cert.pdf'), dados: $dados);
exigir($banco->passos === array() && str_contains(json_encode($resposta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), Regras::CONFLITO_ARQUIVO), 'arquivo e link juntos recusam');
foreach (array('shell.php', 'pagina.html', 'sem-extensao') as $perigoso) {
    [, $resposta, $banco] = pedirJson('cad', 'cad007', 'form', post: $campos, envio: true, permissoes: array(186), banco: bancoCertificado(), arquivos: $envio($perigoso), dados: $dados);
    exigir($banco->passos === array() && str_contains(json_encode($resposta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), Regras::EXTENSAO_RECUSADA), "extensao recusada: {$perigoso}");
}

// O nome vai na coluna e o arquivo para dados_usuarios/{base}/certificados/{id}.{extensão}.
[, $resposta, $banco] = pedirJson('cad', 'cad007', 'form', post: $campos + array(Regras::CAMPO_ARQUIVO => 'digitado.exe'), envio: true, permissoes: array(186), banco: bancoCertificado(), arquivos: $envio('cert.pdf'), dados: $dados);
exigir(($resposta['ok'] ?? false) === true && str_contains($banco->passos[0], "'cert.pdf'") && !str_contains($banco->passos[0], 'digitado'), 'o insert leva o nome do arquivo enviado: ' . ($banco->passos[0] ?? ''));
exigir(file_get_contents($dados . '/certificados/42.pdf') === '%PDF falso' && in_array('COMMIT', $banco->passos, true), 'o arquivo fica na pasta dos certificados');
[, $resposta, $banco] = pedirJson('cad', 'cad007', 'form', post: $campos, envio: true, permissoes: array(186), banco: bancoCertificado(), arquivos: $envio('cert.pdf'));
exigir(str_contains(json_encode($resposta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), RegrasBase::FALHA_ARQUIVO) && in_array('ROLLBACK', $banco->passos, true), 'sem pasta de dados a copia falha e desfaz');

// Abrir arquivo: o que está guardado sai por endereço de uso único.
$entregas = $dados . '/entregas';
[, $aberto] = pedirJson('cad', 'cad007', 'comando/' . Tela::ABRIR, post: array('chave' => '42'), envio: true, banco: bancoCertificado(), entregas: $entregas, dados: $dados);
exigir(($aberto['ok'] ?? false) === true && preg_match('#^/fx/cad/cad007/arquivo/[a-f0-9]{32}/$#', $aberto['arquivo']['rota'] ?? '') === 1, 'abrir devolve o endereco: ' . json_encode($aberto));
$baixado = Rota::atender(true, new BancoFalso(), substr($aberto['arquivo']['rota'], strlen('/fx/cad/cad007/')), modulo: 'cad', tela: 'cad007', usuario: 7, diretorioEntregas: $entregas);
exigir($baixado['corpo'] === '%PDF falso' && $baixado['tipo'] === 'application/pdf', 'o endereco entrega o pdf');
@array_map('unlink', glob($entregas . '/*') ?: array());
@rmdir($entregas);
[, $semArquivo] = pedirJson('cad', 'cad007', 'comando/' . Tela::ABRIR, post: array('chave' => '42'), envio: true, banco: bancoCertificado(), dados: $dados . '/outra');
exigir(($semArquivo['geral'] ?? '') === Tela::SEM_ARQUIVO, 'sem o arquivo na pasta abrir avisa');

// Excluir pede o mesmo que alterar.
[, $resposta, $banco] = pedirJson('cad', 'cad007', 'comando/excluir', post: array('chave' => '42', 'confirmado' => 'S'), envio: true, permissoes: array(187), banco: bancoCertificado());
exigir(($resposta['geral'] ?? '') === Regras::MENSAGEM && $banco->passos === array(), 'a 187 nao exclui o certificado de produto ativo');

// Produtos: a T303 do certificado, com o produto pela busca.
[$status, $produtos, $banco] = pedirJson('cad', 'cad007', 'filha/produtos/42/', banco: bancoCertificado());
exigir($status === 200 && array_column($produtos['colunas'], 'rotulo') === array('Código', 'Descrição'), 'a lista filha mostra os produtos');
exigir(str_contains($banco->ultima('FROM T303'), "T303_T140_Id = '42'"), 'a lista filha so ve os produtos do certificado');
[$status, $item] = pedirJson('cad', 'cad007', 'filha/produtos/42/form', banco: bancoCertificado());
exigir($status === 200 && array_column($item['campos'], 'tipo') === array('busca', 'oculto'), 'o produto entra pela busca, com o certificado oculto');
