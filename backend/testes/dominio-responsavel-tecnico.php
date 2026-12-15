<?php

// O responsável técnico da NF-e e o CSRT (ADR 0046): a configuração vem do ambiente do serviço nfe; nota
// do PR sem CSRT fica com o emissor do legado; fora do PR, sem configuração, vai a própria empresa.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Fiscal\Nfe\ResponsavelTecnico;
use Fx\Dominio\Fiscal\Nfe\XmlDaNota;

$empresa = array('C004_Cnpj' => '11.222.333/0001-81', 'C004_Nome_Empresa' => 'Fixar', 'C004_E_Mail' => 'nfe@fixar.com.br',
    'C004_DDD_Telefone' => '41', 'C004_Telefone' => '3333-4444');
$pr = $empresa + array('T007_Ambiente_NFe' => '2', 'T007_Empresa_Usuaria_Codigo_Estado_IBGE' => '41');
$sp = array('T007_Empresa_Usuaria_Codigo_Estado_IBGE' => '35') + $pr;

exigir(ResponsavelTecnico::doAmbiente(array()) === array(), 'sem variáveis, configuração vazia');
$config = ResponsavelTecnico::doAmbiente(array('FX_NFE_RESP_CNPJ' => '99.888.777/0001-66', 'FX_NFE_RESP_CONTATO' => ' Jhon ',
    'FX_NFE_CSRT_ID_HOMOLOGACAO' => '01', 'FX_NFE_CSRT_HOMOLOGACAO' => 'G8063VRTNDMO886SFNK5LDUDEI24XJ22YIPO', 'FX_NFE_CSRT_PRODUCAO' => false));
exigir($config['cnpj'] === '99888777000166' && $config['contato'] === 'Jhon' && !isset($config['CSRT_1']), 'lê, limpa e descarta vazio');

$semCsrt = ResponsavelTecnico::infRespTec(array(), $pr);
exigir(is_string($semCsrt) && str_contains($semCsrt, XmlDaNota::NAO_ATENDE), 'PR sem CSRT fica com o legado');
$soHomologacao = ResponsavelTecnico::infRespTec($config, array('T007_Ambiente_NFe' => '1') + $pr);
exigir(is_string($soHomologacao) && str_contains($soHomologacao, XmlDaNota::NAO_ATENDE), 'PR em produção sem o CSRT de produção fica com o legado');

$comCsrt = ResponsavelTecnico::infRespTec($config, $pr);
exigir(is_array($comCsrt) && $comCsrt['CNPJ'] === '99888777000166' && $comCsrt['idCSRT'] === '01'
    && $comCsrt['CSRT'] === 'G8063VRTNDMO886SFNK5LDUDEI24XJ22YIPO' && $comCsrt['xContato'] === 'Jhon'
    && $comCsrt['email'] === 'nfe@fixar.com.br' && $comCsrt['fone'] === '4133334444', 'PR com CSRT: responsável da config, resto da empresa');

$fora = ResponsavelTecnico::infRespTec(array(), $sp);
exigir(is_array($fora) && $fora['CNPJ'] === '11222333000181' && !isset($fora['CSRT']), 'fora do PR sem config: a própria empresa');
$pronto = array('CNPJ' => '1', 'xContato' => 'T', 'email' => 'e', 'fone' => '1');
exigir(ResponsavelTecnico::infRespTec($pronto, $pr) === $pronto, 'infRespTec pronto passa direto');

echo "ok\n";
