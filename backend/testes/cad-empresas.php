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
exigir(array_column($lista['abas'] ?? array(), 'rotulo') === array('Empresas', 'Inativas', 'Avisos', 'Avisos inativos'), 'as abas da lista (tab.php:16-20, Avisos com as inativas ao lado): ' . json_encode($lista['abas'] ?? null));
exigir(array_column($lista['abas'], 'rota') === array('/fx/cad/empresasinativas/', '/fx/cad/avisos/', '/fx/cad/avisosinativos/'), 'cada aba abre a tela dela: ' . json_encode($lista['abas']));

[$status, $inativas, $banco] = pedirJson('cad', 'empresasinativas', permissoes: array(57));
exigir($status === 200 && str_contains($banco->ultima('FROM C004'), 'C004_Flag_Ativo="N"'), 'a aba Inativas lista as inativas');
exigir(array_column($inativas['colunas'], 'rotulo') === array_column($lista['colunas'], 'rotulo'), 'as inativas têm as mesmas colunas');

// A ficha: as seções do cad031TabCadastroEmpresas (tab.php:41-52) que este ticket traz.
[$status, $ficha, $bancoDaFicha] = pedirJson('cad', 'empresas', 'form', query: 'acaoId=3', permissoes: array(57), banco: new BancoFalso(array(array('C004_Id' => '3', 'C004_D172_Id' => '5'))));
exigir($status === 200 && array_column($ficha['secoes'] ?? array(), 'rotulo') === array('Geral', 'Parâmetros', 'Impostos', 'Pedido de Venda', 'Configurações', 'Juros', 'Rodapé', 'Visual', 'MDF-e', 'CT-e'), 'a ficha tem as seções do legado: ' . json_encode(array_column($ficha['secoes'] ?? array(), 'rotulo')));
$ids = array_column($ficha['campos'], 'id');
$campo = static fn (string $id): array => $ficha['campos'][array_search($id, $ids, true)] ?? array();
foreach (array('C004_Nome_Empresa', 'C004_Cnpj', 'C004_Flag_Ativo', 'C004_Codigo_Regime_Tributario', 'C004_PEDVEN_Botao_Liberar_Separacao', 'C004_Ambiente_NFe', 'C004_D024_Id', 'C004_Senha_Portal_Postal', 'C004_Senha_Certificados', 'C004_Taxa_Juros', 'C004_Menu_Extra_Html', 'C004_RNTRC') as $id) {
    exigir(in_array($id, $ids, true), "a ficha leva {$id}");
}
foreach (array('btnDownloadCertificado', 'C004_Meses_MMF', 'C004_Tipo_Transporte_Padrao', 'C004_Tipo_Carga_Padrao') as $id) {
    exigir(!in_array($id, $ids, true), "{$id} fica fora (certificado ou escondido no legado)");
}
exigir(($campo('C004_D020_Id')['dependeDe'] ?? null) === 'C004_D018_Id', 'a cidade depende da UF (alteraEstadoEmpresas)');

// MDF-e (form.php:328-384): emitente, transportador, seguradora, apólice, veículo, ambiente e versão.
foreach (array('C004_Flag_Emitente', 'C004_Flag_Transportador', 'C004_D172_Id', 'C004_D173_Id', 'C004_D170_Id', 'C004_Ambiente_MDFe', 'C004_Versao_MDFe') as $id) {
    exigir(in_array($id, $ids, true), "a seção MDF-e leva {$id}");
}
exigir(($campo('C004_D173_Id')['dependeDe'] ?? null) === 'C004_D172_Id', 'a apólice segue a seguradora (carregaSeguradoraApolices)');
$apolices = $bancoDaFicha->ultima('FROM D173');
exigir(str_contains($apolices, "D173_D172_Id = '5'") && str_contains($apolices, "D173_Flag_Ativo = 'S'"), 'as apólices são as ativas da seguradora gravada: ' . $apolices);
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

// Incluir é só da conta 63 (grid.php:58-63); a empresa nova nasce semeada (CAD031::inserirAposC004).
$mdfe = array('C004_D172_Id' => '5', 'C004_D173_Id' => '9', 'C004_D170_Id' => '2');
[, $recusa] = pedirJson('cad', 'empresas', 'form', query: 'acaoId=3', post: $mdfe + $valida, envio: true, permissoes: array(57), banco: $base()->quando('FROM D173', array()));
exigir(isset($recusa['erros']['C004_D173_Id']), 'apólice de outra seguradora é recusada: ' . json_encode($recusa));
[, $recusa] = pedirJson('cad', 'empresas', 'form', query: 'acaoId=3', post: $mdfe + $valida, envio: true, permissoes: array(57), banco: $base()->quando('FROM D172', array()));
exigir(isset($recusa['erros']['C004_D172_Id']), 'seguradora de outra empresa é recusada: ' . json_encode($recusa));
[, $recusa] = pedirJson('cad', 'empresas', 'form', query: 'acaoId=3', post: $mdfe + $valida, envio: true, permissoes: array(57), banco: $base()->quando('FROM D170', array()));
exigir(isset($recusa['erros']['C004_D170_Id']), 'veículo de outra empresa é recusado: ' . json_encode($recusa));
[, $ok, $banco] = pedirJson('cad', 'empresas', 'form', query: 'acaoId=3', post: $mdfe + $valida, envio: true, permissoes: array(57), banco: $base());
exigir(($ok['ok'] ?? null) === true && str_contains($banco->passos[0] ?? '', "C004_D173_Id = '9'"), 'seguradora, apólice e veículo da empresa gravam: ' . json_encode($ok));
[, $recusa] = pedirJson('cad', 'empresas', 'form', query: 'acaoId=3', post: array('C004_Flag_Emitente' => '') + $valida, envio: true, permissoes: array(57, 242), banco: $base());
exigir(isset($recusa['erros']['C004_Flag_Emitente']), 'com a C029 242 o tipo de emitente é obrigatório (C004.php:44): ' . json_encode($recusa));
[, $ok] = pedirJson('cad', 'empresas', 'form', query: 'acaoId=3', post: array('C004_Flag_Emitente' => '') + $valida, envio: true, permissoes: array(57), banco: $base());
exigir(($ok['ok'] ?? null) === true, 'sem a 242 o tipo de emitente pode ficar vazio');
$conferencia = $banco->ultima('FROM D173');
exigir(str_contains($conferencia, "D173_Id = '9'") && str_contains($conferencia, "D173_D172_Id = '5'"), 'a conferência da apólice olha a seguradora enviada: ' . $conferencia);

[, $recusa, $banco] = pedirJson('cad', 'empresas', 'form', post: $valida, envio: true, permissoes: array(57), banco: $base());
exigir(($recusa['ok'] ?? null) === false && $banco->ultima('INSERT INTO C004') === '', 'só a conta 63 inclui empresa: ' . json_encode($recusa));
[, $ok, $banco] = pedirJson('cad', 'empresas', 'form', post: $valida, envio: true, permissoes: array(57), banco: $base(), usuario: 63);
exigir(($ok['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO C004 '), 'a conta 63 inclui: ' . json_encode(array($ok, $banco->passos)));
$semeadura = implode("\n", $banco->passos);
foreach (array(
    'INSERT INTO D009 (D009_C004_Id, D009_D049_Id, D009_Data_Cadastro, D009_Flag_Ativo) SELECT' => 'os produtos da empresa (D009)',
    'INSERT INTO D053 (D053_C004_Id, D053_D018_Id, D053_UF) SELECT' => 'as UFs da empresa (D053)',
    'INSERT INTO C020 (C020_C004_Id, C020_Versao_NFe) SELECT' => 'a configuração de NF-e (C020)',
    'INSERT INTO D149 (D149_D005_Id, D149_C004_Id) SELECT' => 'as NCMs da empresa (D149)',
) as $trecho => $o) {
    exigir(str_contains($semeadura, $trecho), "a inclusão semeia {$o}");
}
exigir(strpos($semeadura, 'INSERT INTO D149') < strpos($semeadura, 'COMMIT'), 'a semeadura vai na mesma transação');

[, $ok, $banco] = pedirJson('cad', 'empresasinativas', 'form', query: 'acaoId=3', post: array('C004_Flag_Ativo' => 'S') + $valida, envio: true, permissoes: array(57), banco: $base());
exigir(($ok['ok'] ?? null) === true && str_contains($banco->passos[0] ?? '', "C004_Flag_Ativo = 'S'"), 'a ficha da inativa reativa a empresa: ' . json_encode($ok));

// A Ordem acesso se edita na célula da lista (grid.php:28): a regra do DANFE não trava o campo sozinho.
[, $r, $banco] = pedirJson('cad', 'empresas', 'celula', post: array('chave' => '3', 'campo' => 'C004_Ordem_Empresa', 'valor' => '2'), envio: true, permissoes: array(57), banco: $base());
exigir(($r['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'UPDATE C004 SET C004_Ordem_Empresa'), 'a ordem de acesso grava na célula: ' . json_encode(array($r, $banco->passos)));

// O certificado digital (form.php:267-268 e 640-690): o .pfx com a senha, conferido pelo openssl.
$pasta = sys_get_temp_dir() . '/fx-empresas-' . getmypid();
@mkdir($pasta, 0777, true);
// Configuração mínima do openssl: o PHP do Windows nem sempre acha o openssl.cnf dele.
file_put_contents($pasta . '/openssl.cnf', "[req]\ndistinguished_name = dn\n[dn]\n");
$config = array('config' => $pasta . '/openssl.cnf', 'private_key_bits' => 2048);
$chave = openssl_pkey_new($config);
$certificado = openssl_csr_sign(openssl_csr_new(array('commonName' => 'FIXAR TESTE'), $chave, $config), null, $chave, 1, $config);
exigir(openssl_pkcs12_export($certificado, $pfx, $chave, 'segredo1'), 'o teste gera um .pfx');
file_put_contents($pasta . '/enviado.pfx', $pfx);
$enviar = static fn (array $post, string $nome = 'certificado.pfx', int $usuario = 7, array $permissoes = array(57)) => pedirJson(
    'cad', 'empresas', 'comando/certificado', post: array('chave' => '3') + $post, envio: true, permissoes: $permissoes, banco: $base(), usuario: $usuario,
    arquivos: array('certificado' => array('nome' => $nome, 'origem' => $pasta . '/enviado.pfx')), dados: $pasta . '/dados',
);

$comandos = array_column($ficha['comandos'] ?? array(), null, 'nome');
exigir(isset($comandos['certificado'], $comandos['baixarCertificado']), 'a ficha oferece enviar e baixar o certificado: ' . json_encode(array_keys($comandos)));
$campos = array_column($comandos['certificado']['campos'] ?? array(), null, 'id');
exigir(($campos['certificado']['tipo'] ?? null) === 'arquivo' && ($campos['certificado']['extensoes'] ?? null) === array('pfx') && ($campos['senha']['segredo'] ?? null) === true, 'o envio pede o .pfx e a senha, escondida');

[, $r, $banco] = $enviar(array('senha' => 'segredo1'), 'certificado.p12');
exigir(isset($r['erros']['certificado']) && $banco->ultima('UPDATE C004') === '', 'só .pfx: ' . json_encode($r));

[, $r, $banco] = $enviar(array('senha' => 'errada'));
exigir(($r['erros']['senha'] ?? null) === 'Senha do certificado é inválida!' && $banco->ultima('UPDATE C004') === '', 'a senha errada não grava: ' . json_encode($r));

[, $r] = $enviar(array('senha' => 'segredo1'), usuario: 7, permissoes: array());
exigir(($r['ok'] ?? null) !== true, 'sem a C029 57 não envia');

$inexistente = (new BancoFalso(array(array('existe' => '1'))))->quando('SELECT C004_Id AS id FROM C004', array());
[, $r, $banco] = pedirJson('cad', 'empresas', 'comando/certificado', post: array('chave' => '99', 'senha' => 'segredo1'), envio: true, permissoes: array(57), banco: $inexistente,
    arquivos: array('certificado' => array('nome' => 'certificado.pfx', 'origem' => $pasta . '/enviado.pfx')), dados: $pasta . '/dados');
exigir(($r['ok'] ?? null) === false && $banco->ultima('UPDATE C004') === '' && !is_file($pasta . '/dados/nfe/cert/99.pfx'), 'empresa que não existe não recebe certificado: ' . json_encode($r));

[, $r, $banco] = $enviar(array('senha' => 'segredo1'));
$cert = $pasta . '/dados/nfe/cert/';
exigir(($r['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'UPDATE C004 SET C004_Certificado_Digital'), 'o certificado grava na C004: ' . json_encode(array($r, $banco->passos)));
exigir(str_contains($banco->passos[0], base64_encode($pfx)) && str_contains($banco->passos[0], "C004_Senha_Certificados = 'segredo1'") && str_contains($banco->passos[0], 'C004_Localizacao_Certificados = ') && str_ends_with($banco->passos[0], "WHERE C004_Id = '3'"), 'grava o .pfx em base64, a senha e a pasta, como o legado');
exigir(file_get_contents($cert . '3.pfx') === $pfx && str_contains((string) file_get_contents($cert . '3_key.pem'), 'PRIVATE KEY') && is_file($cert . '3.pem') && str_contains((string) file_get_contents($cert . '3_cert.pem'), 'CERTIFICATE'), 'os arquivos ficam onde o legado os põe (nfe/cert/{id}.pfx e os .pem)');
exigir(glob($cert . '*.tmp') === array(), 'nenhum arquivo temporário fica para trás');
exigir(!str_contains(json_encode($r), 'segredo1'), 'a senha não volta na resposta');

// Baixar devolve o .pfx guardado na C004, pela entrega de uso único da tela (não por URL fixa).
$guardado = (new BancoFalso(array(array('C004_Id' => '3', 'existe' => '1'))))->quando('C004_Certificado_Digital AS pfx', array(array('pfx' => base64_encode($pfx))));
[, $r] = pedirJson('cad', 'empresas', 'comando/baixarCertificado', post: array('chave' => '3'), envio: true, permissoes: array(57), banco: $guardado, entregas: $pasta . '/entregas');
exigir(($r['ok'] ?? null) === true && preg_match('#^/fx/cad/empresas/arquivo/[a-f0-9]{32}/$#', $r['arquivo']['rota'] ?? '') === 1, 'baixar devolve o endereço de uso único: ' . json_encode($r));
$semCertificado = (new BancoFalso(array(array('C004_Id' => '3'))))->quando('C004_Certificado_Digital AS pfx', array(array('pfx' => '')));
[, $r] = pedirJson('cad', 'empresas', 'comando/baixarCertificado', post: array('chave' => '3'), envio: true, permissoes: array(57), banco: $semCertificado, entregas: $pasta . '/entregas');
exigir(($r['ok'] ?? null) === false, 'sem certificado guardado não baixa');

array_map('unlink', array_merge(glob($cert . '*') ?: array(), glob($pasta . '/entregas/*') ?: array(), array($pasta . '/enviado.pfx', $pasta . '/openssl.cnf')));

// Rodapé (cad031FormCadastroObservacoes): os dois textos formatados do orçamento e do pedido.
exigir(($campo('C004_Observacao_Rodape_Orcamento')['tipo'] ?? null) === 'html' && ($campo('C004_Observacao_Rodape_Pedido')['tipo'] ?? null) === 'html', 'o rodapé do orçamento e o do pedido são texto formatado');
[, $ok, $banco] = pedirJson('cad', 'empresas', 'form', query: 'acaoId=3', post: array('C004_Observacao_Rodape_Pedido' => '<p>Obrigado</p><script>x()</script>') + $valida, envio: true, permissoes: array(57), banco: $base());
exigir(($ok['ok'] ?? null) === true && str_contains($banco->passos[0] ?? '', '<p>Obrigado</p>') && !str_contains($banco->passos[0], '<script'), 'o rodapé grava o HTML limpo: ' . json_encode($banco->passos[0] ?? ''));

// Logo e LogoB2B (cad031FormCadastroLogomarca e cad031FormCadastroLogoB2B): imagens em dados_usuarios/{base}/imagens/logo.
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
file_put_contents($pasta . '/logo.png', $png);
file_put_contents($pasta . '/falso.png', '<html>não é imagem</html>');
$logo = $pasta . '/dados/imagens/logo/';
$enviarImagem = static fn (string $comando, array $arquivos, array $permissoes = array(57)) => pedirJson(
    'cad', 'empresas', 'comando/' . $comando, post: array('chave' => '3'), envio: true, permissoes: $permissoes, banco: $base(), arquivos: $arquivos, dados: $pasta . '/dados',
);
exigir(isset($comandos['logo'], $comandos['logoB2B'], $comandos['celularB2B']), 'a ficha oferece enviar a logo e a logo do B2B');

[, $r, $banco] = $enviarImagem('logo', array('logo' => array('nome' => 'marca.png', 'origem' => $pasta . '/falso.png')));
exigir(($r['ok'] ?? null) === false && isset($r['erros']['logo']) && $banco->ultima('UPDATE C004') === '', 'só imagem de verdade entra: ' . json_encode($r));

[, $r] = $enviarImagem('logo', array('logo' => array('nome' => 'marca.png', 'origem' => $pasta . '/logo.png')), array());
exigir(($r['ok'] ?? null) !== true, 'sem a C029 57 não troca a logo');

[, $r, $banco] = $enviarImagem('logo', array('logo' => array('nome' => 'marca.png', 'origem' => $pasta . '/logo.png')));
exigir(($r['ok'] ?? null) === true && ($banco->passos[0] ?? '') === "UPDATE C004 SET C004_Logo_Marca = 'marca.png' WHERE C004_Id = '3'", 'a logo grava o nome na C004: ' . json_encode(array($r, $banco->passos)));
exigir(file_get_contents($logo . '3.png') === $png && file_get_contents($pasta . '/dados/imagens/3_nfe.png') === $png, 'a logo fica em imagens/logo/{id}.{ext}, que o DANFE e o PDF leem, e em imagens/{id}_nfe.{ext}, que o pré-DANFE e o DAMDFE do Hardness leem');
[, $r] = $enviarImagem('logo', array('logo' => array('nome' => 'marca.gif', 'origem' => $pasta . '/logo.png')));
exigir(($r['ok'] ?? null) === true && is_file($logo . '3.png') && !is_file($logo . '3.gif'), 'a extensão sai do conteúdo da imagem, não do nome enviado');

[, $r, $banco] = $enviarImagem('celularB2B', array('celular' => array('nome' => 'cel.png', 'origem' => $pasta . '/logo.png')));
exigir(($r['ok'] ?? null) === true && ($banco->passos[0] ?? '') === "UPDATE C004 SET C004_Imagem_Celular_B2B = 'B2B_Celular_3.png' WHERE C004_Id = '3'" && file_get_contents($logo . 'B2B_Celular_3.png') === $png, 'a imagem do celular entra sozinha: ' . json_encode(array($r, $banco->passos)));
[, $r, $banco] = $enviarImagem('logoB2B', array('logo' => array('nome' => 'b2b.png', 'origem' => $pasta . '/logo.png')));
exigir(($r['ok'] ?? null) === true && ($banco->passos[0] ?? '') === "UPDATE C004 SET C004_Logo_Marca_B2B = 'B2B_3.png' WHERE C004_Id = '3'" && file_get_contents($logo . 'B2B_3.png') === $png, 'a logo do B2B fica em B2B_{id}.{ext}: ' . json_encode(array($r, $banco->passos)));

array_map('unlink', array_merge(glob($logo . '*') ?: array(), glob($pasta . '/dados/imagens/*_nfe.*') ?: array(), array($pasta . '/logo.png', $pasta . '/falso.png')));
