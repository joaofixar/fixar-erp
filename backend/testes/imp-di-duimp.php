<?php

// comex/11: a consulta da DUIMP na ficha da D.I. (IMP006.php e apiDuimp.php de src/hardness3/bibliotecas). O Portal
// Único é trocado no pedido HTTP, e a resposta de exemplo é inventada.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Comex\PortalUnico;
use Fx\Framework\Contexto;
use Fx\Prog\Imp\Di\ConsultarDuimp;
use Fx\Prog\Imp\Di\Regras;

$dados = sys_get_temp_dir() . '/fx-duimp-teste-' . getmypid();
mkdir($dados, 0777, true);
register_shutdown_function(static function () use ($dados): void {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dados, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
    rmdir($dados);
});
$j = static fn (mixed $v): string => (string) json_encode($v, JSON_UNESCAPED_UNICODE);
$exemplo = json_decode((string) file_get_contents(__DIR__ . '/dados/duimp-exemplo.json'), true);

file_put_contents($dados . '/openssl.cnf', "[req]\ndistinguished_name = dn\n[dn]\n");
$config = array('config' => $dados . '/openssl.cnf', 'private_key_bits' => 2048);
$chave = openssl_pkey_new($config);
$pfx = static function (int $dias) use ($chave, $config): string {
    openssl_pkcs12_export(openssl_csr_sign(openssl_csr_new(array('commonName' => 'EMPRESA DE EXEMPLO'), $chave, $config), null, $chave, $dias, $config), $saida, $chave, 'senha-do-pfx');
    return base64_encode($saida);
};
$certificado = array('C004_Certificado_Digital' => $pfx(1), 'C004_Senha_Certificados' => 'senha-do-pfx');
$c031 = array('duimpPerfil' => 'IMPEXP', 'duimpAmbiente' => 'HOMOLOGACAO', 'duimpClientIdHomologacao' => 'id-de-teste', 'duimpClientSecretHomologacao' => 'segredo-de-teste',
    'duimpClientIdProducao' => 'id-de-producao', 'duimpClientSecretProducao' => 'segredo-de-producao');
$segredos = array('id-de-teste', 'segredo-de-teste', 'segredo-de-producao', 'senha-do-pfx', 'token-1', 'csrf-1', $certificado['C004_Certificado_Digital']);

// A D.I. 90 é da empresa 3, modelo 2, e tem um item digitado (80). A 91 é de outra empresa.
$base = static function (array $antes = array()) use ($certificado): BancoFalso {
    $banco = new BancoFalso(array(array('existe' => '1')), '500');
    foreach ($antes as $trecho => $linhas) {
        $banco->quando($trecho, $linhas);
    }
    return $banco
        ->quando("SELECT T075_Id FROM T075 WHERE T075_Id = '91'", array())
        ->quando("'fx_di_estoque", array())->quando("'fx_di_nota_existente'", array())
        ->quando('AS fx_situacao', array(array('Nota' => null, 'Estoque' => null)))
        ->quando("'fx_di_email", array())
        ->quando("'fx_di_xml_arquivo'", array(array('T075_Numero_DI' => '', 'TemXml' => 0)))
        ->quando("'fx_di_duimp_alvo'", array(array('T075_Numero_DI' => '26BR-0000000001-0', 'T075_Modelo_Calculos' => '2', 'TemCertificado' => 1)))
        ->quando("'fx_di_duimp_trava'", array(array('T075_Modelo_Calculos' => '2', 'T075_Numero_DI' => '26BR-0000000001-0')))
        ->quando("'fx_di_duimp_certificado'", array($certificado))
        ->quando("'fx_di_duimp_itens'", array(array('T055_Id' => '80', 'T055_D009_Id' => '5', 'Numero' => '0')))
        ->quando("'fx_di_duimp_produto'", array(array('D009_Id' => '900', 'D037_Id' => '1', 'D001_Codigo_Produto' => 'EXEMPLO1', 'D001_Descricao_Produto' => 'PARAFUSO DO CADASTRO', 'D001A_Largura' => '1.5', 'D001A_Altura' => null, 'D001A_Comprimento' => null)))
        ->quando(static fn (string $sql): bool => str_contains($sql, "'fx_di_ncm'") && str_contains($sql, "'73181500'"), array(array('D005_Id' => '20')))
        ->quando("'fx_di_ncm'", array())
        ->quando("'fx_di_icms'", array(array('D053_Aliquota_ICMS_Importacao' => '19.5', 'D053_Aliquota_ICMS_Presumido_Importacao' => null, 'D053_Percentual_Reducao_ICMS_Importacao' => null,
            'D053_Percentual_Reducao_ICMS_Presumido_Importacao' => null, 'D053_Aliquota_ICMS_PIS_COFINS_Importacao' => null, 'D053_Aliquota_ICMS_Credito_Presumido_Importacao' => null)))
        ->quando('SELECT T168_Tipo_Despesa', array(array('T168_Tipo_Despesa' => '6'), array('T168_Tipo_Despesa' => '1')));
};
$pelaRota = static fn (string $chave, array $antes = array(), array $conf = array(), array $permissoes = array(49), string $caminho = 'comando/consultarDuimp'): array
    => pedirJson('imp', 'di', $caminho, $caminho === 'form' ? 'acaoId=' . $chave : '', array('chave' => $chave), $caminho !== 'form', $permissoes, $base($antes), array('C031' => $conf + $c031), dados: $dados);

// O Portal Único de mentira: anota os pedidos e responde o exemplo. $falhas: trecho da URL => resposta, uma vez cada.
$pedidos = array();
$falhas = array();
$portal = static function (string $metodo, string $url, array $cabecalhos, array $pem) use (&$pedidos, &$falhas, &$exemplo): array {
    $pedidos[] = array('pedido' => $metodo . ' ' . $url, 'cabecalhos' => $cabecalhos, 'pem' => $pem);
    foreach ($falhas as $trecho => $resposta) {
        if (str_contains($url, $trecho)) {
            unset($falhas[$trecho]);
            return $resposta + array('cabecalhos' => array(), 'corpo' => '');
        }
    }
    if (str_ends_with($url, '/portal/api/autenticar/chave-acesso')) {
        return array('status' => 200, 'cabecalhos' => array('set-token' => 'token-1', 'x-csrf-token' => 'csrf-1'), 'corpo' => '');
    }
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    $corpo = match (true) {
        str_ends_with($url, '/versoes') => $exemplo['versoes'],
        str_contains($url, '/catp/api/ext/produto?') => $exemplo['produtos'][$query['codigo']],
        preg_match('#/itens/(\d+)$#', $url, $m) === 1 => $exemplo['itens'][$m[1]],
        str_ends_with($url, '/duimp-api/api/ext/duimp/26BR00000000010/2') => $exemplo['duimp'],
        default => null,
    };
    exigir($corpo !== null, 'pedido que o portal não conhece: ' . $url);
    return array('status' => 200, 'cabecalhos' => array(), 'corpo' => (string) json_encode($corpo));
};
$consulta = static function (bool $confirmado, ?BancoFalso $banco = null, int $prazo = 60, array $conf = array()) use ($base, $portal, $c031, $dados, &$pedidos): array {
    $pedidos = array();
    $banco ??= $base();
    return array(ConsultarDuimp::consultar(new Contexto(banco: $banco, empresa: 3, usuario: 7, configuracoes: $conf + $c031, dados: $dados), '90', $confirmado, $portal, $prazo), $banco);
};
$urls = static function () use (&$pedidos): array {
    return array_map(static fn (array $p): string => (string) preg_replace('#https://[^/]+/[a-z-]+/api/#', '', $p['pedido']), $pedidos);
};
// Pasta oculta: só o PHP a lê.
$guardado = $dados . '/tmp/.duimp/90.json';

// O comando na ficha: visível, e desabilitado com o motivo.
$comando = static function (array $antes = array(), array $conf = array()) use ($pelaRota): ?array {
    [, $r] = $pelaRota('90', $antes, $conf, caminho: 'form');
    return array_column($r['comandos'] ?? array(), null, 'nome')['consultarDuimp'] ?? null;
};
exigir(($comando()['rotulo'] ?? null) === 'Consultar DUIMP' && ($comando()['permitido']['permitido'] ?? null) === true, 'a ficha oferece a consulta: ' . $j($comando()));
$semCertificado = array("'fx_di_duimp_alvo'" => array(array('T075_Numero_DI' => '26BR00000000010', 'T075_Modelo_Calculos' => '2', 'TemCertificado' => 0)));
$semNumero = array("'fx_di_duimp_alvo'" => array(array('T075_Numero_DI' => '', 'T075_Modelo_Calculos' => '2', 'TemCertificado' => 1)));
$comNota = array('AS fx_situacao' => array(array('Nota' => '4521', 'Estoque' => null)));
$recusas = array(
    array($semCertificado, array(), PortalUnico::SEM_CERTIFICADO),
    array($semNumero, array(), ConsultarDuimp::SEM_NUMERO),
    array(array(), array('duimpClientSecretHomologacao' => ''), PortalUnico::SEM_ACESSO),
    array(array(), array('duimpAmbiente' => 'PRODUCAO', 'duimpClientIdProducao' => ''), PortalUnico::SEM_ACESSO),
    array($comNota, array(), 'A DUIMP não pode ser consultada, já possui nota fiscal número 4521.'),
);
foreach ($recusas as [$antes, $conf, $motivo]) {
    exigir(($comando($antes, $conf)['permitido']['motivo'] ?? null) === $motivo, 'o botão diz o motivo: ' . $motivo . ' ' . $j($comando($antes, $conf)));
    [, $r, $banco] = $pelaRota('90', $antes, $conf);
    exigir(($r['ok'] ?? null) === false && ($r['geral'] ?? null) === $motivo && $banco->passos === array(), 'e a rota recusa: ' . $j($r));
}
[, $r] = $pelaRota('91');
exigir(($r['geral'] ?? null) === Regras::SEM_DI, 'a D.I. de outra empresa não: ' . $j($r));
[$status, $r] = $pelaRota('90', permissoes: array());
exigir($status === 403 || ($r['ok'] ?? null) !== true, 'sem a permissão 49 não consulta');

// O certificado que não abre ou venceu recusa antes de chamar o portal.
foreach (array(array('C004_Senha_Certificados' => 'errada') + $certificado, array('C004_Certificado_Digital' => $pfx(0)) + $certificado) as $i => $ruim) {
    if ($i === 1) {
        sleep(1);
    }
    [$r] = $consulta(false, $base(array("'fx_di_duimp_certificado'" => array($ruim))));
    exigir(($r['geral'] ?? null) === array(PortalUnico::CERTIFICADO_NAO_ABRE, PortalUnico::CERTIFICADO_VENCIDO)[$i] && $pedidos === array(), 'certificado ruim: ' . $j($r));
}

// Etapa 1: a versão vigente e o cabeçalho. Nada grava; a pergunta diz o que vem.
[$r, $banco] = $consulta(false);
exigir($banco->passos === array() && ($r['ok'] ?? null) === false && str_starts_with((string) ($r['confirmar'] ?? ''), 'DUIMP 26BR00000000010, versão 2, situação DESEMBARACADA_EXEMPLO, 3 itens.'), 'o cabeçalho vira pergunta: ' . $j($r));
exigir(str_contains($r['confirmar'], '1 item que não está nesta versão'), 'e avisa do item que já estava na D.I.: ' . $r['confirmar']);
exigir($urls() === array('POST autenticar/chave-acesso', 'GET ext/duimp/26BR00000000010/versoes', 'GET ext/duimp/26BR00000000010/2'), 'os pedidos da etapa 1: ' . $j($urls()));
exigir(str_starts_with($pedidos[1]['pedido'], 'GET https://val.portalunico.siscomex.gov.br/duimp-api/api/'), 'a homologação é o ambiente de validação: ' . $pedidos[1]['pedido']);
exigir(array_diff(array('Role-Type: IMPEXP', 'Client-Id: id-de-teste', 'Client-Secret: segredo-de-teste'), $pedidos[0]['cabecalhos']) === array()
    && array_diff(array('Authorization: token-1', 'X-CSRF-Token: csrf-1'), $pedidos[1]['cabecalhos']) === array(), 'o acesso vai nos cabeçalhos: ' . $j($pedidos[1]['cabecalhos']));
exigir(openssl_x509_check_private_key($pedidos[0]['pem']['certificado'], $pedidos[0]['pem']['chave']) && openssl_x509_parse($pedidos[0]['pem']['certificado'])['subject']['CN'] === 'EMPRESA DE EXEMPLO', 'com o certificado da empresa');

// Etapa 2: um item por vez, porque o prazo é zero.
[$r, $banco] = $consulta(true, prazo: 0);
exigir($banco->passos === array() && ($r['confirmar'] ?? null) === 'Vieram 1 de 3 itens da DUIMP 26BR00000000010. Continuar?', 'o prazo parte a consulta: ' . $j($r));
exigir($urls() === array('GET ext/duimp/26BR00000000010/2/itens/1', 'GET ext/produto?cpfCnpjRaiz=11222333&codigo=11&versao=1'), 'só o item e o catálogo dele, com o token guardado: ' . $j($urls()));

// O serviço cai no segundo item: o que veio fica.
$falhas = array('/itens/2' => array('status' => 503, 'corpo' => '{"message":"Fora do ar para id-de-teste segredo-de-teste token-1"}'));
[$r, $banco] = $consulta(true);
exigir($banco->passos === array() && !isset($r['confirmar']) && str_starts_with((string) ($r['geral'] ?? ''), 'A consulta parou em 1 de 3 itens') && str_contains($r['geral'], 'HTTP 503') && str_contains($r['geral'], 'Fora do ar'), 'a falha diz onde parou: ' . $j($r));
$vazou = static fn (string $texto): array => array_values(array_filter($segredos, static fn (string $s): bool => str_contains($texto, $s)));
exigir($vazou($j($r)) === array(), 'o segredo que o portal devolve não chega à tela: ' . $r['geral']);
exigir($vazou((string) file_get_contents($guardado)) === array(), 'nem fica no andamento guardado');

// Retomada: o clique novo confere a versão e guarda os itens que já vieram.
[$r] = $consulta(false);
exigir(str_contains((string) ($r['confirmar'] ?? ''), 'Já vieram 1 de 3 itens'), 'a pergunta diz o que já veio: ' . $j($r));
[$r, $banco] = $consulta(true);
exigir(($r['ok'] ?? null) === true, 'a consulta termina: ' . $j($r));
exigir($urls() === array('GET ext/duimp/26BR00000000010/2/itens/2', 'GET ext/produto?cpfCnpjRaiz=11222333&codigo=12&versao=3', 'GET ext/duimp/26BR00000000010/2/itens/3'), 'só o que faltava, e o produto do catálogo uma vez: ' . $j($urls()));
exigir(!is_file($guardado) && $vazou($j($r)) === array(), 'o andamento acaba com a consulta');
exigir(str_starts_with($r['mensagem'], 'DUIMP 26BR00000000010, versão 2: 3 itens, 1 sem produto.') && str_contains($r['mensagem'], '73181600'), 'o resumo diz o que falta: ' . $r['mensagem']);

// Etapa 3: tudo numa transação.
$inclusoes = array_values(array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T055 ')));
exigir(count($inclusoes) === 3 && in_array('COMMIT', $banco->passos, true), 'os três itens entram: ' . count($inclusoes));
$colunas = static function (string $sql): array {
    exigir(preg_match('/\((.+?)\) VALUES \((.+)\)$/s', $sql, $m) === 1, 'inclusão legível: ' . $sql);
    return array_combine(explode(', ', $m[1]), array_map(static fn (string $v): ?string => $v === 'NULL' ? null : trim($v, "'"), str_getcsv(str_replace(', ', ',', $m[2]), ',', "'", '')));
};
$um = $colunas($inclusoes[0]);
$espera = array('T055_T075_Id' => '90', 'T055_D009_Id' => '900', 'T055_D005_Id' => '20', 'T055_Codigo_Produto' => 'EXEMPLO1', 'T055_Descricao_Produto' => 'PARAFUSO DO CADASTRO', 'T055_Flag_Calculo_Manual' => 'I',
    'T055_Valor_Adicao' => '1', 'T055_Adicao_Item' => '1', 'T055_Quantidade' => 1000.0, 'T055_Valor_Custo_Unitario' => 0.5, 'T055_Peso_Kg_Liquido_Unitario' => 0.02, 'T055_Aliquota_Imposto_Importacao' => 16.0,
    'T055_Valor_Base_Imposto_Importacao' => 2610.0, 'T055_Valor_Imposto_Importacao' => 417.6, 'T055_Valor_IPI' => 196.79, 'T055_Valor_PIS' => 54.81, 'T055_Valor_COFINS' => 251.87,
    'T055_Valor_Total_Frete' => 100.0, 'T055_Valor_Frete' => 0.1, 'T055_Valor_Total_Seguro' => 10.0, 'T055_Aliquota_ICMS' => 19.5);
foreach ($espera as $coluna => $valor) {
    $veio = $um[$coluna] ?? null;
    exigir(is_float($valor) ? abs((float) $veio - $valor) < 0.000001 : $veio === $valor, 'item 1, ' . $coluna . ': ' . $j($veio));
}
[$dois, $tres] = array($colunas($inclusoes[1]), $colunas($inclusoes[2]));
exigir((float) $dois['T055_Quantidade'] === 200.0 && (float) $dois['T055_Valor_Custo_Unitario'] === 2.25 && $dois['T055_D009_Id'] === '0' && $dois['T055_D005_Id'] === null && $dois['T055_Adicao_Item'] === '2'
    && $dois['T055_Descricao_Produto'] === 'PORCA DE EXEMPLO', 'item sem produto e sem NCM no cadastro: ' . $j($dois));
exigir($tres['T055_Valor_Adicao'] === '2' && $tres['T055_Adicao_Item'] === '1', 'a sequência recomeça na adição: ' . $j($tres));
$cabecalho = implode('', array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'UPDATE T075 SET T075_Numero_DI')));
foreach (array("T075_Numero_DI = '26BR00000000010'", "T075_CNPJ_Importador = '11.222.333/0001-81'", "T075_Data_Emissao_DI = '2026-12-01'", "T075_Valor_Frete = '40.0000'", "T075_Valor_Seguro = '4.0000'",
    "T075_Valor_SISCOMEX = '214.5000'", "T075_Valor_Imposto_Importacao = '900.5000'", "T075_Valor_IPI = '0.0000'", "T075_Valor_PIS = '104.1400'", "T075_Peso_Liquido = '35.0000'", "T075_Duimp_Versao = '2'",
    "T075_Duimp_Situacao = 'DESEMBARACADA_EXEMPLO'") as $trecho) {
    exigir(str_contains($cabecalho, $trecho), 'o cabeçalho leva ' . $trecho . ': ' . $cabecalho);
}
$despesas = implode("\n", array_filter($banco->passos, static fn (string $sql): bool => str_contains($sql, ' T168 ')));
exigir(str_contains($despesas, 'Seguro DUIMP') && str_contains($despesas, 'Siscomex DUIMP') && !str_contains($despesas, 'Frete DUIMP'), 'só as despesas que faltam entram: ' . $despesas);
exigir(preg_match("/T168_Valor = '200\.0000'.*T168_Valor_Confirmado = '200\.0000'.*T168_Tipo_Despesa = '?6'?/", $despesas) === 1, 'o frete em reais é a soma dos itens: ' . $despesas);

exigir(str_contains(implode("\n", $banco->passos), 'D009_Quantidade_OC_3'), 'a OC dos produtos se refaz');

// Consultar de novo altera o item que veio dela; sem produto no catálogo, o produto associado à mão fica.
$consulta(false);
[$r, $banco] = $consulta(true, $base(array("'fx_di_duimp_itens'" => array(array('T055_Id' => '81', 'T055_D009_Id' => '0', 'Numero' => '1'), array('T055_Id' => '82', 'T055_D009_Id' => '77', 'Numero' => '2', 'Produto' => '12'), array('T055_Id' => '83', 'T055_D009_Id' => '900', 'Numero' => '3')))));
$altera = static function (string $id) use (&$banco): string {
    return implode('', array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'UPDATE T055 SET T055_') && str_contains($sql, "T055_Id = '" . $id . "'")));
};
exigir(($r['ok'] ?? null) === true && !str_contains(implode("\n", $banco->passos), 'INSERT INTO T055 ') && str_contains($altera('81'), "T055_D009_Id = '900'") && str_contains($r['mensagem'], ': 3 itens. NCM'), 'a nova consulta altera: ' . $j($banco->passos));
exigir($altera('82') !== '' && !str_contains($altera('82'), 'T055_D009_Id') && !str_contains($altera('82'), 'T055_Codigo_Produto') && !str_contains($altera('82'), 'T055_Descricao_Produto'), 'o produto associado à mão fica: ' . $altera('82'));

// Outra mercadoria no mesmo número: o produto de antes não serve, e o item volta a ficar sem produto.
$consulta(false);
[$r, $banco] = $consulta(true, $base(array("'fx_di_duimp_itens'" => array(array('T055_Id' => '82', 'T055_D009_Id' => '77', 'Numero' => '2', 'Produto' => '99')))));
exigir(str_contains($altera('82'), "T055_D009_Id = '0'") && str_contains($r['mensagem'], '1 sem produto'), 'a mercadoria mudou: ' . $altera('82'));

// O catálogo sem o produto não prende a consulta.
$antigo = $exemplo;
$exemplo['produtos']['12'] = array();
$consulta(false);
[$r] = $consulta(true);
exigir(($r['ok'] ?? null) === true, 'o catálogo vazio deixa o item sem produto: ' . $j($r));
$exemplo = $antigo;

// O número mudou enquanto os itens vinham: a gravação relê e recusa.
$consulta(false);
[$r, $banco] = $consulta(true, $base(array("'fx_di_duimp_trava'" => array(array('T075_Modelo_Calculos' => '2', 'T075_Numero_DI' => '26BR99999999999')))));
exigir(($r['geral'] ?? null) === ConsultarDuimp::MUDOU && !in_array('COMMIT', $banco->passos, true), 'o número novo não é sobrescrito: ' . $j($r));
unlink($guardado);

// A versão nova joga fora os itens da antiga.
$consulta(false);
$consulta(true, prazo: 0);
exigir(is_file($guardado), 'a consulta ficou no meio');
$antigo = $exemplo;
$exemplo['versoes'] = array('versao' => 3);
$exemplo['duimp']['identificacao']['versao'] = '3';
$falhas = array('/26BR00000000010/3' => array('status' => 200, 'corpo' => (string) json_encode($exemplo['duimp'])));
[$r] = $consulta(false);
exigir(str_contains((string) ($r['confirmar'] ?? ''), 'versão 3') && !str_contains($r['confirmar'], 'Já vieram'), 'a versão nova recomeça: ' . $j($r));
$exemplo = $antigo;

// O número da ficha mudou depois da pergunta: a consulta recomeça pelo cabeçalho.
$consulta(false);
[$r] = $consulta(true, $base(array("'fx_di_duimp_alvo'" => array(array('T075_Numero_DI' => '26BR00000000010', 'T075_Modelo_Calculos' => '2', 'TemCertificado' => 1)))), conf: array('duimpAmbiente' => 'PRODUCAO'));
exigir(str_starts_with((string) ($r['confirmar'] ?? ''), 'DUIMP 26BR00000000010, versão 2') && str_contains($pedidos[0]['pedido'], 'https://portalunico.siscomex.gov.br/portal/api/autenticar'), 'o ambiente novo não aproveita o antigo: ' . $j($r));

// Recusado logo depois de autenticar, a recusa aparece; com o token guardado, autentica de novo.
$falhas = array('/versoes' => array('status' => 401));
[$r] = $consulta(false);
exigir(str_contains((string) ($r['geral'] ?? ''), 'HTTP 401'), 'a recusa aparece: ' . $j($r));
$falhas = array('/versoes' => array('status' => 401));
[$r] = $consulta(false);
exigir(isset($r['confirmar']) && in_array('POST autenticar/chave-acesso', $urls(), true), 'o 401 autentica de novo: ' . $j($urls()));

// O banco recusa: nada grava, e o que veio fica para tentar de novo.
$banco = $base();
$banco->recusar = array('INSERT INTO T055A');
[$r] = $consulta(true, $banco);
exigir(($r['geral'] ?? null) === ConsultarDuimp::FALHA && in_array('ROLLBACK', $banco->passos, true) && !in_array('COMMIT', $banco->passos, true) && is_file($guardado), 'a recusa do banco desfaz e guarda: ' . $j($r));
[$r] = $consulta(true);
exigir(($r['ok'] ?? null) === true && $pedidos === array(), 'e o segundo clique grava sem o portal: ' . $j(array($r, $urls())));

echo "ok\n";
