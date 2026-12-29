<?php

// comex/10: as abas do processo da D.I., do imp003 do Hardness (src/hardness3/prog/imp/imp003): L.I. e o arquivo dela,
// checklist, documentos, e-mail e os títulos a pagar e a receber.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Comex\EmailDaDi;
use Fx\Framework\Contexto;
use Fx\Prog\Imp\Di\Email;
use Fx\Prog\Imp\Di\Regras as DaDi;

$pasta = sys_get_temp_dir() . '/fx-di-processo-' . getmypid();
$dados = $pasta . '/dados';
$entregas = $pasta . '/entregas';
@mkdir($dados, 0777, true);
@mkdir($entregas, 0777, true);
register_shutdown_function(static function () use ($pasta): void {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pasta, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
    rmdir($pasta);
});

$li = array('T270_Id' => '70', 'T270_Numero_LI' => '26/0000001-1', 'T270_Numero_Processo_Anuente' => '55', 'T270_Sigla_Orgao_Anuente' => 'INMETRO', 'T270_Regime_Acordo_Tributario' => '1',
    'T270_Fundamento_Legal_Regime' => '2', 'T270_Tipo_Acordo_Tarifario' => '3', 'T270_Codigo_Acordo_Alardi' => '4', 'T270_Numero_Dias_Limite_Pagamento' => '90', 'T270_Codigo_Orgao_Financeiro_Internacional' => '',
    'T270_Codigo_Motivo_Sem_Cobertura' => '0', 'T270_Numero_Destaque_NCM' => '999', 'T270_Informacoes_Complementares' => 'PARAFUSO & PORCA <M8>', 'T270_Drawback_Ato_Isencao' => null, 'T270_Drawback_Ato_Suspensao' => null,
    'T270_Cobertura_Cambial' => '1', 'T270_Modalidade_Pagamento' => 'ANTECIPADO', 'C004_Cnpj' => '11.222.333/0001-81', 'D030_Nome_Pais' => 'CHINA', 'D018_UF' => 'EX', 'D020_Nome_Cidade' => 'NINGBO',
    'D024_Flag_Pessoa_Fisica_Juridica' => 'F', 'D024_Nome_Empresa' => 'ACME & CO', 'D024_E_Mail' => 'sales@acme.test', 'D024_Nome_Contato' => 'LEE', 'D024_Endereco' => 'ROAD', 'D024_Numero' => '1', 'D024_Complemento' => '',
    'T075_Numero_Drawback_Importacao' => '', 'T075_Codigo_URF_Entrada' => '817800', 'T075_Codigo_URF_Despacho' => '817900', 'T075_Codigo_Moeda' => '220', 'T075_Codigo_Incoterms' => 'FOB', 'T075_Condicao_Mercadoria' => 'NOVA',
    'T075_Enquadramento_Material_Usado' => '', 'T075_Operacao_Enquadramento_Material_Usado' => '');
$itemDaLi = array('T055_T270_Id' => '70', 'D005_Classificacao_Fiscal' => '7318.15.00', 'D037_Unidade' => 'PC', 'T055_Peso_Kg_Liquido_Unitario' => '0.012000', 'T055_Quantidade' => '100.00000',
    'T055_Valor_Custo_Unitario' => '0.5000000', 'T055_Descricao_Produto' => 'PARAFUSO', 'D082_Marca' => 'ACME', 'T055_Item_Ac_Drawback' => '');

$cadastros = array(
    'FROM D024 WHERE D024_Id = 8' => array(array('D024_Nome_Empresa' => 'RECEITA')),
    'FROM D031' => array(array('D031_Id' => '5', 'D031_Portador' => 'BANCO')),
    'FROM D027' => array(array('D027_Id' => '5', 'D027_Portador' => 'BANCO')),
    'FROM D014' => array(array('D014_Id' => '40', 'D014_SubConta' => 'IMPOSTOS', 'D014_Grupo' => '', 'D014_Conta' => '', 'Nome' => 'IMPOSTOS')),
    'FROM D073' => array(),
    "T270_Id = '71' AND" => array(),
    "'fx_di_produto'" => array(array('D001_Codigo_Produto' => 'P10')),
);

// A D.I. 90 (com a despesa 60, a L.I. 70, o documento 40 e o item de checklist 30) é da empresa 3; a 91 é de outra.
$base = static function (array $antes = array(), string $novo = '500') use ($li, $itemDaLi, $cadastros): BancoFalso {
    $banco = new BancoFalso(array(array('existe' => '1')), $novo);
    foreach ($antes + $cadastros as $trecho => $linhas) {
        $banco->quando($trecho, $linhas);
    }
    return $banco
        ->quando("SELECT T075_Id FROM T075 WHERE T075_Id = '91'", array())
        ->quando("SELECT T075_Id FROM T075 WHERE T075_Id = ''", array())
        ->quando("WHERE T168_Id = '61' AND T075_C004_Id", array())
        ->quando("'fx_di_estoque", array())->quando("'fx_di_nota_existente'", array())
        ->quando('AS fx_situacao', array(array('Nota' => null, 'Estoque' => null)))
        ->quando("'fx_di_li'", array($li))
        ->quando("'fx_di_li_itens'", array($itemDaLi))
        ->quando("'fx_di_li_opcoes'", array(array('T270_Id' => '70', 'T270_Numero_LI' => '26/0000001-1')))
        ->quando("'fx_di_item_do_checklist'", array(array('T161_Flag_Ok' => 'N', 'T161_Data' => null)))
        ->quando("'fx_di_documento'", array(array('T155_Nome_Arquivo' => 'invoice.pdf')))
        ->quando("'fx_di_email'", array(array('T075_Id' => '90', 'T075_Numero_DI' => '26/0001234-5', 'T075_D024_Id' => '55', 'D024_Nome_Empresa' => 'ACME', 'D119_Nome' => 'DESPACHO', 'D119_Email' => 'di@despacho.test', 'C004_Nome_Empresa' => 'EMPRESA', 'C004_Nome_Abreviado' => '')))
        ->quando("'fx_di_email_checklist'", array(
            array('D122_Descricao' => 'INVOICE', 'T161_Flag_Ok' => 'S', 'T161_Data' => '2026-12-05', 'T161_Observacao' => 'ORIGINAL'),
            array('D122_Descricao' => 'PACKING LIST', 'T161_Flag_Ok' => null, 'T161_Data' => null, 'T161_Observacao' => null),
        ))
        ->quando('FROM C007 WHERE C007_Id', array(array('C007_Email' => 'ana@empresa.test', 'C007_Primeiro_Nome' => 'ANA', 'C007_Email_SMTP_Usuario' => '', 'C007_Email_SMTP_Senha' => 'x', 'C007_Email_SMTP_Servidor' => 'smtp.empresa.test',
            'C007_Email_SMTP_Porta' => '465', 'C007_Email_SMTP_Seguranca' => '1', 'C007_Email_Assinatura' => '')));
};
$pede = static fn (string $caminho, array $post = array(), ?BancoFalso $banco = null, bool $envio = true, string $query = '', array $arquivos = array(), array $c031 = array(), array $permissoes = array(49), string $tela = 'di'): array
    => pedirJson('imp', $tela, $caminho, $query, $post, $envio, $permissoes, $banco ?? $base(), array('C031' => $c031), arquivos: $arquivos, entregas: $entregas, dados: $dados, usuario: 7);
$le = static fn (string $caminho, string $query = '', ?BancoFalso $banco = null, array $c031 = array(), array $permissoes = array(49), string $tela = 'di'): array
    => $pede($caminho, array(), $banco, false, $query, array(), $c031, $permissoes, $tela);
$j = static fn (mixed $v): string => (string) json_encode($v, JSON_UNESCAPED_UNICODE);
$passos = static fn (BancoFalso $banco): string => implode("\n", $banco->passos);
$rotulos = static fn (array $lista): array => array_column($lista['colunas'] ?? array(), 'rotulo');
$tem = static fn (array $esperados, array $lista): bool => array_diff($esperados, $rotulos($lista)) === array();

// As abas da ficha (tab.php:71-125), só da D.I. da empresa e com a C029 49.
[, $ficha] = $le('form', 'acaoId=90');
exigir(array_column($ficha['filhas'] ?? array(), 'id') === array('produtos', 'despesas', 'lis', 'documentos', 'checklist', 'emails', 'pagar', 'receber'), 'as abas da ficha: ' . $j(array_column($ficha['filhas'] ?? array(), 'id')));
foreach (array('lis' => 'T270_T075_Id', 'documentos' => 'T155_T075_Id', 'checklist' => 'T161_T075_Id', 'emails' => 'T139_T075_Id', 'pagar' => 'T015_T075_Id', 'receber' => 'T002_T075_Id') as $aba => $coluna) {
    [$status, , $banco] = $le('filha/' . $aba . '/90');
    exigir($status === 200 && str_contains($banco->ultima('LIMIT'), $coluna . " = '90'"), $aba . ' mostra só o do processo: ' . $status . ' ' . $banco->ultima('LIMIT'));
    exigir($le('filha/' . $aba . '/91')[0] === 404, $aba . ' da D.I. de outra empresa');
    exigir($le('filha/' . $aba . '/90', permissoes: array(171))[0] === 403, $aba . ' sem a C029 49');
}

// L.I.: o cadastro. A T270_T055_Id é NOT NULL sem padrão, e as colunas inteiras recusam texto.
[$status, $r, $banco] = $pede('filha/lis/90/form', array('T270_Numero_LI' => '26/0000001-1', 'T270_Numero_Processo_Anuente' => '55', 'T270_Cobertura_Cambial' => '1'));
exigir(($r['ok'] ?? false) === true && str_contains($banco->passos[0], 'T270_T055_Id') && str_contains($banco->passos[0], "'90'") && str_contains($banco->passos[0], "'26/0000001-1'"), 'inclui a L.I.: ' . $j($r) . $passos($banco));
[, $r, $banco] = $pede('filha/lis/90/form', array('T270_Numero_LI' => '1', 'T270_Numero_Processo_Anuente' => 'ABC', 'T270_Numero_Destaque_NCM' => '99999999999'));
exigir(isset($r['erros']['T270_Numero_Processo_Anuente'], $r['erros']['T270_Numero_Destaque_NCM']) && $banco->passos === array(), 'as colunas inteiras: ' . $j($r));
[, $r, $banco] = $pede('form', array('T270_Numero_LI' => '1', 'T270_T075_Id' => '91'), tela: 'dilis');
exigir(($r['ok'] ?? true) === false && $banco->passos === array(), 'pela rota própria, não entra em D.I. de outra empresa: ' . $j($r));

// O item aponta a L.I. da D.I. dele (form.php:966), e só dela.
[, $form] = $le('filha/produtos/90/form');
$campo = array_column($form['campos'] ?? array(), null, 'id')['T055_T270_Id'] ?? array();
exigir(in_array('70', array_map('strval', array_column($campo['opcoes'] ?? array(), 'valor')), true), 'o item escolhe a L.I.: ' . $j($campo));
[, $r, $banco] = $pede('filha/produtos/90/form', array('T055_D009_Id' => '900', 'T055_Quantidade' => '1', 'T055_T270_Id' => '71'));
exigir(isset($r['erros']['T055_T270_Id']) && $banco->passos === array(), 'L.I. de outra D.I.: ' . $j($r));

// Gerar XML da L.I. entrega o arquivo (GerarXMLLI, IMP003.php:1549), sem gravar nem mandar nada.
$conteudo = static function (array $r) use ($entregas): string {
    $chave = basename(rtrim((string) ($r['arquivo']['rota'] ?? 'x'), '/'));
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($entregas, FilesystemIterator::SKIP_DOTS)) as $f) {
        if (str_contains($f->getPathname(), $chave) && str_contains((string) file_get_contents($f->getPathname()), '<lote-li')) {
            return (string) file_get_contents($f->getPathname());
        }
    }
    return '';
};
[, $r, $banco] = $pede('comando/gerarLi', array('chave' => '90'));
exigir(($r['ok'] ?? false) === true && ($r['arquivo']['nome'] ?? '') === 'xml-li-90.xml' && $banco->passos === array(), 'entrega o arquivo: ' . $j($r));
$xml = $conteudo($r);
$dom = new DOMDocument();
exigir($dom->loadXML($xml) && $dom->documentElement?->nodeName === 'lote-li' && $dom->documentElement->getAttribute('idArquivoLote') === 'A00001', 'o lote: ' . $xml);
$valor = static fn (string $nome): ?string => $dom->getElementsByTagName($nome)->item(0)?->textContent;
foreach (array('identificador-li' => '26/0000001-1', 'identificacao-importador' => '11.222.333/0001-81', 'tipo-importador' => '1', 'tipo-fornecedor' => '2', 'fornecedor-estrangeiro-nome' => 'ACME & CO', 'fabricante-responsavel' => 'LEE',
    'subitem-ncm' => '7318.15.00', 'codigo-urf-despacho' => '817900', 'numero-destaque-ncm' => '999', 'sigla-orgao-anuente' => 'INMETRO', 'numero-sequencial-produto' => '1', 'descricao-produto' => 'PARAFUSO',
    'texto-informacoes-complementares' => 'PARAFUSO & PORCA <M8>', 'modalidade-pagamento' => 'ANTECIPADO') as $nome => $esperado) {
    exigir($valor($nome) === $esperado, $nome . ': ' . $j($valor($nome)));
}
exigir($dom->getElementsByTagName('li')->length === 1, 'uma L.I. por registro');
// O que deixaria o arquivo errado é avisado antes.
[, $r] = $pede('comando/gerarLi', array('chave' => '90'), $base(array("'fx_di_li_itens'" => array($itemDaLi, array('D005_Classificacao_Fiscal' => '7318.16.00') + $itemDaLi))));
exigir(str_contains($r['confirmar'] ?? '', 'mais de uma NCM') && !isset($r['arquivo']), 'mais de uma NCM: ' . $j($r));
[, $r] = $pede('comando/gerarLi', array('chave' => '90'), $base(array("'fx_di_li_itens'" => array())));
exigir(str_contains($r['confirmar'] ?? '', 'sem item'), 'L.I. sem item: ' . $j($r));
[, $r] = $pede('comando/gerarLi', array('chave' => '90', 'confirmado' => 'S'), $base(array("'fx_di_li_itens'" => array())));
exigir(($r['ok'] ?? false) === true && isset($r['arquivo']), 'confirmado, gera assim mesmo: ' . $j($r));
[, $r] = $pede('comando/gerarLi', array('chave' => '90'), $base(array("'fx_di_li'" => array())));
exigir(($r['ok'] ?? true) === false && str_contains($r['geral'] ?? '', 'L.I.'), 'sem L.I. não há arquivo: ' . $j($r));
[, $ficha] = $le('form', 'acaoId=90', $base(array("'fx_di_li'" => array())));
$comandos = array_column($ficha['comandos'], null, 'nome');
exigir(($comandos['gerarLi']['permitido']['permitido'] ?? true) === false && ($comandos['gerarLi']['permitido']['motivo'] ?? '') !== '', 'o botão diz por que não: ' . $j($comandos['gerarLi'] ?? null));

// Checklist (T161): marcar grava a data de hoje quando ela não veio, e a observação.
[, $lista] = $le('filha/checklist/90');
exigir($tem(array('Descrição', 'OK', 'Data', 'Observação'), $lista) && array_column($lista['comandos'] ?? array(), 'nome') === array('trazer'), 'a lista do checklist: ' . $j($rotulos($lista)));
$hoje = 'UPDATE T161 SET T161_Data = CURDATE() WHERE T161_Id = 30';
[, $r, $banco] = $pede('filha/checklist/90/form', array('T161_Flag_Ok' => 'S', 'T161_Observacao' => 'ORIGINAL'), query: 'acaoId=30');
exigir(($r['ok'] ?? false) === true && str_contains($passos($banco), "T161_Flag_Ok = 'S'") && str_contains($passos($banco), "'ORIGINAL'")
    && str_contains($passos($banco), $hoje), 'marca: ' . $j($r) . $passos($banco));
// Desmarcado com data antiga, marcar de novo é de hoje; a data informada e a de quem já estava marcado ficam.
foreach (array(
    array('N', '2026-12-01', array(), true), array('N', '2026-12-01', array('T161_Data' => '01/12/2026'), true), array('N', '2026-12-01', array('T161_Data' => '20/12/2026'), false), array('S', '2026-12-01', array('T161_Data' => '01/12/2026'), false),
) as [$ok, $data, $envio, $muda]) {
    [, $r, $banco] = $pede('filha/checklist/90/form', array('T161_Flag_Ok' => 'S') + $envio, $base(array("'fx_di_item_do_checklist'" => array(array('T161_Flag_Ok' => $ok, 'T161_Data' => $data)))), query: 'acaoId=30');
    exigir(($r['ok'] ?? false) === true && str_contains($passos($banco), $hoje) === $muda, 'a data ao marcar: ' . $j(array($ok, $data, $envio)) . $passos($banco));
}
[, $r, $banco] = $pede('filha/checklist/90/form', array('T161_Flag_Ok' => 'S'));
exigir(($r['ok'] ?? true) === false && $banco->passos === array(), 'item avulso não se inclui: ' . $j($r));
[, $r, $banco] = $pede('filha/checklist/90/comando/trazer');
exigir(($r['ok'] ?? false) === true && str_contains($passos($banco), 'INSERT INTO T161') && str_contains($passos($banco), 'NOT EXISTS'), 'traz os itens do cadastro que faltam: ' . $j($r) . $passos($banco));
[, $r, $banco] = $pede('comando/trazer', array('pai' => '91'), tela: 'dichecklist');
exigir(($r['ok'] ?? true) === false && $banco->passos === array(), 'não traz para a D.I. de outra empresa: ' . $j($r));
exigir(str_contains(implode("\n", (new DaDi())->depoisDeIncluir(new Contexto(empresa: 3), '90')), 'INSERT INTO T161'), 'a D.I. nova nasce com o checklist');

// Documentos (T155): o arquivo em {dados}/di/{id}.{extensão}, como no Hardness (form.php:1306-1310).
$envia = static function (string $conteudo) use ($pasta): array {
    file_put_contents($pasta . '/invoice.pdf', $conteudo);
    return array('T155_Nome_Arquivo' => array('nome' => 'invoice.pdf', 'origem' => $pasta . '/invoice.pdf'));
};
[, $r, $banco] = $pede('filha/documentos/90/form', array('T155_Descricao' => 'INVOICE'), $base(novo: '40'));
exigir(isset($r['erros']['T155_Nome_Arquivo']) && $banco->passos === array(), 'sem arquivo não inclui: ' . $j($r));
[, $r, $banco] = $pede('filha/documentos/90/form', array('T155_Descricao' => 'INVOICE'), $base(novo: '40'), arquivos: $envia('%PDF invoice'));
exigir(($r['ok'] ?? false) === true && str_contains($banco->passos[0], "'invoice.pdf'") && str_contains($banco->passos[0], "'90'") && str_contains($passos($banco), 'T155_C007_Id = 7'), 'anexa: ' . $j($r) . $passos($banco));
exigir(@file_get_contents($dados . '/di/40.pdf') === '%PDF invoice', 'o arquivo fica em di/40.pdf');
[, $r] = $pede('filha/documentos/90/comando/abrir', array('chave' => '40'));
exigir(($r['ok'] ?? false) === true && isset($r['arquivo']['rota']), 'abre o documento: ' . $j($r));
[, $r] = $pede('comando/abrir', array('chave' => '41'), $base(array("WHERE T155_Id = '41' AND T075_C004_Id" => array())), tela: 'didocumentos');
exigir(($r['ok'] ?? true) === false && !isset($r['arquivo']), 'o documento de outra empresa não abre: ' . $j($r));
[, , $banco] = $le('filha/documentos/90', c031: array('MostrarDocDispesaNaDI' => 'N'));
exigir(str_contains($banco->ultima('LIMIT'), 'IFNULL(T155_T168_Id, 0) = 0'), 'a C031 esconde os das despesas (grid.php:855-858): ' . $banco->ultima('LIMIT'));
[, , $banco] = $le('filha/documentos/90');
exigir(!str_contains($banco->ultima('LIMIT'), 'IFNULL(T155_T168_Id, 0) = 0'), 'sem ela, aparecem: ' . $banco->ultima('LIMIT'));

// Os documentos de cada despesa (imp003FormDocumentosDespesa): ficam também na D.I.
[, , $banco] = $le('filha/documentos/60', c031: array('MostrarDocDispesaNaDI' => 'N'), tela: 'didespesas');
exigir(str_contains($banco->ultima('LIMIT'), "T155_T168_Id = '60'") && !str_contains($banco->ultima('LIMIT'), 'IFNULL(T155_T168_Id, 0) = 0'), 'os da despesa: ' . $banco->ultima('LIMIT'));
[, $r, $banco] = $pede('filha/documentos/60/form', array('T155_Descricao' => 'RECIBO'), $base(novo: '42'), arquivos: $envia('%PDF recibo'), tela: 'didespesas');
exigir(($r['ok'] ?? false) === true && str_contains($banco->passos[0], "'60'") && str_contains($passos($banco), 'T155_T075_Id = (SELECT T168_T075_Id FROM T168 WHERE T168_Id = T155_T168_Id)'), 'anexa à despesa: ' . $j($r) . $passos($banco));
[, $r, $banco] = $pede('form', array('T155_Descricao' => 'X', 'T155_T168_Id' => '62'), query: 'acaoId=42', tela: 'didespesadocumentos');
exigir(($r['ok'] ?? false) === true && str_contains($passos($banco), 'T155_T075_Id = (SELECT T168_T075_Id'), 'trocar de despesa leva o documento para a D.I. dela: ' . $j($r) . $passos($banco));
[, $r, $banco] = $pede('form', array('T155_Descricao' => 'X', 'T155_T168_Id' => '61'), $base(), arquivos: $envia('x'), tela: 'didespesadocumentos');
exigir(($r['ok'] ?? true) === false && $banco->passos === array(), 'despesa de outra empresa: ' . $j($r));

// E-mail: o modelo da D.I., com a situação do checklist, para o despachante; o envio é o injetado.
$contexto = static fn (BancoFalso $banco, int $empresa = 3): Contexto => new Contexto(banco: $banco, permissoes: array(49), empresa: $empresa, usuario: 7);
$rascunho = (new EmailDaDi())->rascunho($contexto($base()), 90);
exigir(is_array($rascunho) && $rascunho['para'] === array('di@despacho.test') && $rascunho['assunto'] === 'Declaração de Importação [90]' && $rascunho['anexos'] === array(), 'o rascunho: ' . $j($rascunho));
exigir($rascunho['itens']['linhas'] === array(array('INVOICE', 'OK', '05/12/2026', 'ORIGINAL'), array('PACKING LIST', 'Pendente', '', '')), 'a situação do checklist: ' . $j($rascunho['itens']));
exigir((new EmailDaDi())->rascunho($contexto($base(array("'fx_di_email'" => array()))), 91) === EmailDaDi::NAO_ACHADO, 'a D.I. de outra empresa não tem e-mail');
$comandos = array_column($le('form', 'acaoId=90')[1]['comandos'], null, 'nome');
exigir(array_column($comandos['email']['campos'] ?? array(), 'valor', 'id')['para'] === 'di@despacho.test', 'o comando da ficha: ' . $j($comandos['email'] ?? null));
$enviado = null;
$carteiro = static function (array $caixa, array $mensagem) use (&$enviado): ?string {
    $enviado = $mensagem;
    return null;
};
$banco = $base();
$r = Email::enviar($contexto($banco), '90', array('para' => 'di@despacho.test; equipe@empresa.test', 'assunto' => 'Situação', 'mensagem' => 'Segue <b>'), $carteiro);
exigir(($r['ok'] ?? false) === true && $enviado['para'] === array('di@despacho.test', 'equipe@empresa.test') && str_contains($enviado['html'], 'PACKING LIST') && str_contains($enviado['html'], 'Segue &lt;b&gt;'), 'envia: ' . $j($r));
exigir(str_contains($passos($banco), 'INSERT INTO T139') && str_contains($passos($banco), 'T139_T075_Id') && str_contains($passos($banco), 'fx_email_envio'), 'fica nos e-mails da D.I.: ' . $passos($banco));
$banco = $base();
$r = Email::enviar($contexto($banco), '90', array('para' => 'a@b.test', 'assunto' => 'X'), static fn (): ?string => 'recusado');
exigir(($r['ok'] ?? true) === false && !str_contains($passos($banco), 'INSERT INTO T139'), 'a falha não entra nos enviados: ' . $j($r));
[, $r] = $pede('comando/email', array('chave' => '90', 'para' => '', 'assunto' => ''));
exigir(isset($r['erros']['para'], $r['erros']['assunto']), 'pela rota, confere antes: ' . $j($r));
// O e-mail enviado se solta da D.I. excluída, em vez de travar a exclusão para sempre.
$colunas = array('INFORMATION_SCHEMA' => array(array('TABLE_NAME' => 'T139', 'COLUMN_NAME' => 'T139_T075_Id', 'TABLE_COMMENT' => '')));
[, $r] = $pede('comando/excluir', array('chave' => '90'), $base($colunas));
exigir(isset($r['confirmar']), 'e-mail não trava a exclusão: ' . $j($r));
$colunas = array('INFORMATION_SCHEMA' => array(array('TABLE_NAME' => 'T015', 'COLUMN_NAME' => 'T015_T075_Id', 'TABLE_COMMENT' => '')));
[, $r] = $pede('comando/excluir', array('chave' => '90'), $base($colunas));
exigir(str_contains($r['geral'] ?? '', 'T015'), 'o título ainda trava: ' . $j($r));

// Contas a pagar e a receber: só os títulos do processo, e o lançado daqui nasce ligado à D.I. (form.php:2034 e 2223).
$titulo = array('duplicata' => 'DI-1', 'emissao' => '14/12/2026', 'vencimento' => '05/01/2027', 'valor' => '100,00', 'portador' => '5', 'plano' => '40');
foreach (array('pagar' => array('T015', 'fornecedor', 'fornecedoresdadi'), 'receber' => array('T002', 'cliente', 'clientesdadi')) as $aba => [$tabela, $quem, $lupa]) {
    exigir($le('', tela: $lupa)[0] === 200, 'a lupa abre só com a C029 49: ' . $lupa);
    [, $lista, $banco] = $le('filha/' . $aba . '/90');
    exigir(array_column($lista['comandos'] ?? array(), 'nome') === array('incluirTitulo') && str_contains($banco->ultima('LIMIT'), $tabela . '_C004_Id = 3'), $aba . ' lista e inclui: ' . $j($lista['comandos'] ?? null));
    exigir(str_contains($j($lista['comandos']), $lupa), $aba . ' busca pela lupa da Importação: ' . $j($lista['comandos']));
    [, $r, $banco] = $pede('filha/' . $aba . '/90/comando/incluirTitulo', $titulo + array($quem => '8'));
    $insere = implode("\n", array_filter($banco->passos, static fn (string $s): bool => str_contains($s, 'INSERT INTO ' . $tabela . ' (')));
    exigir(($r['ok'] ?? false) === true && str_contains($insere, $tabela . '_T075_Id') && str_contains($insere, "'90'"), $aba . ' nasce ligado: ' . $j($r) . $insere);
    [, $r, $banco] = $pede('comando/incluirTitulo', $titulo + array($quem => '8', 'pai' => '91'), tela: 'di' . $aba);
    exigir(($r['ok'] ?? true) === false && $banco->passos === array(), $aba . ' não lança em D.I. de outra empresa: ' . $j($r));
    [, , $banco] = $le('', tela: 'di' . $aba);
    exigir(str_contains($banco->ultima('LIMIT'), $tabela . '_T075_Id > 0'), $aba . ' pela rota própria só vê títulos de D.I.: ' . $banco->ultima('LIMIT'));
}

echo "ok\n";
