<?php

// A tela cad/empresas (Configuração > Empresas, legado cad031) responde em JSON: a lista das
// empresas ativas (C004), a aba Inativas e a ficha nas seções do cad031TabCadastroEmpresas, com os
// obrigatórios de src/hardness3/configuracoes/C004.php.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'empresas', permissoes: array());
exigir($status === 403, 'sem a C029 57 a tela recusa');

[$status, $lista, $banco] = pedirJson('cad', 'empresas', permissoes: array(57));
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Id', 'Nome Empresa', 'Nome Abreviado', 'Cidade', 'UF', 'Cep', 'Cnpj', 'IE', 'Ordem acesso'), 'a lista leva as colunas do cad031GridEmpresas: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
exigir(str_contains($banco->ultima('FROM C004'), 'C004_Flag_Ativo="S"'), 'a lista é a das ativas');
exigir(array_column($lista['filtros'] ?? array(), 'rotulo') === array('Nome Empresa', 'Cidade', 'UF'), 'os filtros do legado');
exigir(array_column($lista['abas'] ?? array(), 'rotulo') === array('Empresas', 'Inativas'), 'as abas da lista: ' . json_encode($lista['abas'] ?? null));
exigir(array_column($lista['abas'], 'rota') === array('/fx/cad/empresasinativas/'), 'Inativas abre a tela dela');

[$status, $inativas, $banco] = pedirJson('cad', 'empresasinativas', permissoes: array(57));
exigir($status === 200 && str_contains($banco->ultima('FROM C004'), 'C004_Flag_Ativo="N"'), 'a aba Inativas lista as inativas');
exigir(array_column($inativas['colunas'], 'rotulo') === array_column($lista['colunas'], 'rotulo'), 'as inativas têm as mesmas colunas');

// A ficha: as seções do cad031TabCadastroEmpresas (tab.php:41-52) que este ticket traz.
[$status, $ficha] = pedirJson('cad', 'empresas', 'form', query: 'acaoId=3', permissoes: array(57), banco: new BancoFalso(array(array('C004_Id' => '3'))));
exigir($status === 200 && array_column($ficha['secoes'] ?? array(), 'rotulo') === array('Geral', 'Parâmetros', 'Impostos', 'Pedido de Venda', 'Configurações', 'Juros', 'Visual', 'CT-e'), 'a ficha tem as seções do legado: ' . json_encode(array_column($ficha['secoes'] ?? array(), 'rotulo')));
$ids = array_column($ficha['campos'], 'id');
$campo = static fn (string $id): array => $ficha['campos'][array_search($id, $ids, true)] ?? array();
foreach (array('C004_Nome_Empresa', 'C004_Cnpj', 'C004_Flag_Ativo', 'C004_Codigo_Regime_Tributario', 'C004_PEDVEN_Botao_Liberar_Separacao', 'C004_Ambiente_NFe', 'C004_D024_Id', 'C004_Senha_Portal_Postal', 'C004_Taxa_Juros', 'C004_Menu_Extra_Html', 'C004_RNTRC') as $id) {
    exigir(in_array($id, $ids, true), "a ficha leva {$id}");
}
foreach (array('C004_D172_Id', 'C004_Flag_Emitente', 'C004_Senha_Certificados', 'btnDownloadCertificado', 'C004_Meses_MMF') as $id) {
    exigir(!in_array($id, $ids, true), "{$id} fica fora (seção MDF-e, certificado ou escondido no form_editor)");
}
exigir(($campo('C004_D020_Id')['dependeDe'] ?? null) === 'C004_D018_Id', 'a cidade depende da UF (alteraEstadoEmpresas)');
exigir(($campo('C004_D024_Id')['tipo'] ?? null) === 'busca' && array_key_exists('rota', $campo('C004_D024_Id')['busca'] ?? array()), 'o cliente da empresa é uma busca (a rota de clientes vem com a C029 de lá)');
exigir(!array_key_exists('valor', $campo('C004_Senha_Portal_Postal')) || $campo('C004_Senha_Portal_Postal')['valor'] === '', 'a senha do portal postal não volta ao navegador');

$valida = array(
    'C004_Nome_Empresa' => 'FIXAR', 'C004_Nome_Abreviado' => 'FIXAR', 'C004_D018_Id' => '16', 'C004_D020_Id' => '1', 'C004_Cnpj' => '11222333000181',
    'C004_Inscricao_Estadual' => '123', 'C004_Matriz' => '1', 'C004_Logradouro' => 'RUA A', 'C004_Numero' => '10', 'C004_Bairro' => 'CENTRO',
    'C004_Cep' => '80000-000', 'C004_Telefone' => '33334444', 'C004_Casas_Decimais_Preco' => '2', 'C004_Flag_Natureza_Pessoa_Juridica' => '00',
    'C004_Flag_Tipo_Atividade' => '1', 'C004_Flag_Incidencia_Tributaria' => '1', 'C004_Flag_Metodo_Apropriacao_Credito' => '0', 'C004_Flag_Tipo_Contribuicao' => '1',
    'C004_Flag_Escrituracao_Contribuicao' => '9', 'C004_Codigo_Regime_Tributario' => '3', 'C004_Flag_Empresa_Simples' => '2', 'C004_Flag_Isento_ICMS' => '2',
    'C004_Flag_Isento_ISS' => '2', 'C004_Flag_Isento_IPI' => '2', 'C004_PEDVEN_Botao_Liberar_Separacao' => 'N', 'C004_Caminho_Sistema' => '/x', 'C004_Banco_Dados' => 'fixar',
    'C004_Banco_Configuracao' => 'fixar', 'C004_Responsavel_Contato' => 'CONTADOR', 'C004_Ambiente_NFe' => '1', 'C004_Flag_Usar_DANFE_RTC' => 'N', 'C004_Tipo_DANFE' => 'V',
);
$base = static fn () => new BancoFalso(array(array('C004_Id' => '3', 'existe' => '1')));

[, $recusa, $banco] = pedirJson('cad', 'empresas', 'form', query: 'acaoId=3', post: array('C004_Cnpj' => '11222333000100') + $valida, envio: true, permissoes: array(57), banco: $base());
exigir(($recusa['ok'] ?? null) === false && array_key_exists('C004_Cnpj', $recusa['erros'] ?? array()) && $banco->ultima('UPDATE C004') === '', 'CNPJ inválido não grava: ' . json_encode($recusa));

[, $recusa, $banco] = pedirJson('cad', 'empresas', 'form', query: 'acaoId=3', post: array('C004_Nome_Empresa' => '') + $valida, envio: true, permissoes: array(57), banco: $base());
exigir(($recusa['ok'] ?? null) === false && array_key_exists('C004_Nome_Empresa', $recusa['erros'] ?? array()) && $banco->ultima('UPDATE C004') === '', 'sem o nome não grava');

[, $recusa] = pedirJson('cad', 'empresas', 'form', query: 'acaoId=3', post: array('C004_Tipo_DANFE' => 'X') + $valida, envio: true, permissoes: array(57), banco: $base());
exigir(($recusa['erros']['C004_Tipo_DANFE'] ?? null) === 'Selecione Retrato ou Paisagem para o DANFE RTC.', 'a orientação do DANFE RTC é Retrato ou Paisagem (C004.php:112): ' . json_encode($recusa));

[$status, $ok, $banco] = pedirJson('cad', 'empresas', 'form', query: 'acaoId=3', post: $valida, envio: true, permissoes: array(57), banco: $base());
exigir($status === 200 && ($ok['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'UPDATE C004 SET ') && str_ends_with($banco->passos[0], "WHERE C004_Id = '3'"), 'a ficha altera a C004: ' . json_encode(array($ok, $banco->passos)));
exigir(!str_contains($banco->passos[0] ?? '', 'C004_Senha_Portal_Postal'), 'a senha vazia mantém a da base');

[, $recusa, $banco] = pedirJson('cad', 'empresas', 'form', post: $valida, envio: true, permissoes: array(57), banco: $base());
exigir(($recusa['ok'] ?? null) === false && $banco->ultima('INSERT INTO C004') === '', 'a tela não inclui empresa (fica com a conta 63 no legado): ' . json_encode($recusa));

[, $ok, $banco] = pedirJson('cad', 'empresasinativas', 'form', query: 'acaoId=3', post: array('C004_Flag_Ativo' => 'S') + $valida, envio: true, permissoes: array(57), banco: $base());
exigir(($ok['ok'] ?? null) === true && str_contains($banco->passos[0] ?? '', "C004_Flag_Ativo = 'S'"), 'a ficha da inativa reativa a empresa: ' . json_encode($ok));

// A Ordem acesso se edita na célula da lista (grid.php:28): a regra do DANFE não trava o campo sozinho.
[, $r, $banco] = pedirJson('cad', 'empresas', 'celula', post: array('chave' => '3', 'campo' => 'C004_Ordem_Empresa', 'valor' => '2'), envio: true, permissoes: array(57), banco: $base());
exigir(($r['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'UPDATE C004 SET C004_Ordem_Empresa'), 'a ordem de acesso grava na célula: ' . json_encode(array($r, $banco->passos)));
