<?php

// O XML da NF-e de devolução (finalidade 4): a referência por item e o IPI devolvido (nfe4.class.php:4722-4816), montado e
// validado contra o esquema oficial, sem banco. As recusas rodam sempre; o XML, onde a sped-nfe do composer.lock está instalada (o CI).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Fiscal\Nfe\Autorizacao;
use Fx\Dominio\Fiscal\Nfe\PortaDaSefaz;
use Fx\Dominio\Fiscal\Nfe\Sefaz;
use Fx\Dominio\Fiscal\Nfe\XmlDaNota;
use NFePHP\NFe\Make;

const RESPONSAVEL = array('CNPJ' => '11222333000181', 'xContato' => 'Teste', 'email' => 'teste@example.com', 'fone' => '1144445555');
$origem = '35261144555666000100550010000002001000002005';

// Toda coluna que o montador lê existe e vem vazia; o que a nota tem está abaixo.
preg_match_all('/\b(?:T007A?|T008A?|T132|C004|C020|D\d{3})_\w+/', (string) file_get_contents(dirname(__DIR__) . '/dominio/Fiscal/Nfe/XmlDaNota.php'), $colunas);
$vazia = array_fill_keys($colunas[0], '');
$nota = array('T007_Id' => '900', 'T007_Flag_ACP' => '6', 'T007_Flag_Finalidade_NFe' => '4', 'T007_Flag_Entrada_Saida' => 'S', 'T007_Flag_Destino_Operacao' => '1', 'T007_Flag_Indicador_Presenca' => '9',
    'T007_Flag_Intermediador_Transacao' => '0', 'T007_Serie' => '1', 'T007_Numero_Nota_Fiscal' => '43', 'T007_Data_Emissao' => '2026-12-28', 'T007_Hora_Emissao' => '10:00:00',
    'T007_Fuso_Horario_Emissao' => '-03:00', 'T007_Data_Saida' => '0000-00-00', 'T007_Ambiente_NFe' => '2', 'T007_Empresa_Usuaria_Nome' => 'EMPRESA TESTE', 'T007_Empresa_Usuaria_Cnpj' => '11.222.333/0001-81',
    'T007_Empresa_Usuaria_Inscricao_Estadual' => '110042490114', 'T007_Empresa_Usuaria_Endereco' => 'RUA A', 'T007_Empresa_Usuaria_Numero' => '1', 'T007_Empresa_Usuaria_Bairro' => 'CENTRO',
    'T007_Empresa_Usuaria_Codigo_Cidade_IBGE' => '3550308', 'T007_Empresa_Usuaria_Codigo_Estado_IBGE' => '35', 'T007_Empresa_Usuaria_Cidade' => 'SAO PAULO', 'T007_Empresa_Usuaria_Uf' => 'SP',
    'T007_Empresa_Usuaria_Cep' => '01001-000', 'T007_Empresa_Usuaria_CRT' => '3', 'D024_Flag_Pessoa_Fisica_Juridica' => 'J', 'D024_Flag_Contribuinte' => '2', 'T007_Cliente_Razao' => 'FORNECEDOR',
    'T007_Cliente_CNPJ_CPF' => '44.555.666/0001-00', 'T007_Cliente_Inscricao_Estadual' => '110042490114', 'T007_Cliente_Endereco' => 'RUA B', 'T007_Cliente_Endereco_Numero' => '2',
    'T007_Cliente_Bairro' => 'CENTRO', 'T007_Cliente_Codigo_Cidade_IBGE' => '3550308', 'T007_Cliente_Cidade' => 'SAO PAULO', 'T007_Cliente_Estado' => 'SP', 'T007_Cliente_CEP' => '01001-000',
    'T007_Cliente_Codigo_Pais' => '1058', 'T007_Cliente_Pais' => 'BRASIL', 'T007_Flag_Frete' => '9', 'T007_Valor_Total' => '44.00', 'C004_Id' => '3');
$item = array('T008_Codigo_Produto' => 'P10', 'T008_Descricao_Produto' => 'PARAFUSO', 'T008_Classificacao_Fiscal' => '7318.15.00', 'T008_Codigo_CFOP' => '5.202', 'T008_Unidade' => 'UN', 'UnidadeTributavel' => 'UN',
    'T008_Quantidade' => '5', 'T008_Valor_Preco_Unitario' => '8', 'T008_Valor_Total_Preco' => '40', 'T008_Valor_Preco_Sem_Desconto_Unitario' => '8', 'T008_Valor_Total_Preco_Sem_Desconto' => '40',
    'T008_Flag_Situacao_Tributaria' => '000', 'T008_D059_Id' => '1', 'D059_Codigo_ST' => '00', 'T008_Modalidade_ICMS' => '3', 'T008_Valor_Base_ICMS' => '40', 'T008_Aliquota_ICMS' => '12', 'T008_Valor_ICMS' => '4.8',
    'T008_Situacao_Tributaria_PIS' => '08', 'T008_Situacao_Tributaria_COFINS' => '08', 'D006_Descricao' => 'DEVOLUCAO DE COMPRA', 'T008_Valor_IPI_Devolucao' => '4',
    'T008A_Chave_Acesso_DFe_Referenciado' => $origem, 'T008A_Item_DFe_Referenciado' => '2');
/** @param list<array<string, string>> $itens */
$banco = static function (array $muda = array(), array $itens = array(array()), array|\Closure $cabecalho = array()) use ($vazia, $nota, $item): BancoFalso {
    return (new BancoFalso())->quando('SELECT T007.*, T007A.*', array($muda + $nota + $vazia))
        ->quando('SELECT T008.*, T008A.*', array_map(static fn (array $i): array => $i + $item + $vazia, $itens))
        ->quando('FROM T132', $cabecalho);
};
$recusa = static function (string $caso, BancoFalso $falso, string $motivo): void {
    $r = XmlDaNota::montar($falso, '900', RESPONSAVEL);
    exigir(is_string($r) && str_contains($r, $motivo) && !str_contains($r, XmlDaNota::NAO_ATENDE), $caso . ': ' . json_encode($r, JSON_UNESCAPED_UNICODE));
};

// As recusas do Hardness (nfe4.class.php:4773-4806): ficam com erro na nota, não com o emissor antigo.
$recusa('chave curta', $banco(itens: array(array('T008A_Chave_Acesso_DFe_Referenciado' => '3526'))), '44 dígitos');
$recusa('sem o item de origem', $banco(itens: array(array('T008A_Item_DFe_Referenciado' => '0'))), 'item da nota de origem');
$recusa('o mesmo item duas vezes', $banco(itens: array(array(), array())), 'duas vezes');
$recusa('referência no cabeçalho e no item', $banco(cabecalho: array(array('T132_Tipo' => 'NFe', 'T132_Chave_Acesso' => $origem, 'T132_Cupom_Modelo' => ''))), 'cabeçalho');
$recusa('sem ler as referências', $banco(cabecalho: static fn (): bool => false), XmlDaNota::FALHA);
// Crédito e débito com referência por item têm regra própria no Hardness: continuam com o emissor antigo.
$r = XmlDaNota::montar($banco(array('T007_Flag_Finalidade_NFe' => '6')), '900', RESPONSAVEL);
exigir(is_string($r) && str_contains($r, XmlDaNota::NAO_ATENDE), 'a nota de débito fica com o emissor antigo: ' . json_encode($r));

if (!method_exists(Make::class, 'tagDFeReferenciado')) {
    echo "ok (sem a sped-nfe do composer.lock: o XML não foi montado)\n";
    exit(0);
}

// O certificado de teste, com a configuração mínima que o PHP do Windows não acha sozinho (como em cad-empresas.php).
$pasta = sys_get_temp_dir() . '/fx-devolucao-' . getmypid();
@mkdir($pasta, 0777, true);
file_put_contents($pasta . '/openssl.cnf', "[req]\ndistinguished_name = dn\n[dn]\n");
$config = array('config' => $pasta . '/openssl.cnf', 'private_key_bits' => 2048);
$chave = openssl_pkey_new($config);
$certificado = openssl_csr_sign(openssl_csr_new(array('commonName' => 'EMPRESA TESTE:11222333000181'), $chave, $config), null, $chave, 30, $config);
exigir(openssl_pkcs12_export($certificado, $pfx, $chave, 'teste'), 'o teste gera um .pfx');
unlink($pasta . '/openssl.cnf');
rmdir($pasta);

/** Transmite pela Autorizacao com uma Sefaz de mentira: a assinatura e o esquema são os de verdade. @return string o XML que foi */
$transmitir = static function (BancoFalso $falso) use ($pfx): string {
    // Sem a Reforma ligada na empresa: é a referência por item que pede o esquema novo.
    $falso->quando('AS ReferenciaPorItem', array(array('T007_Id' => '900', 'T007_Numero_Nota_Fiscal' => '43', 'T007_Serie' => '1', 'T007_Flag_ACP' => '6', 'T007_Flag_Cancelada' => 'N', 'T007_Flag_Travar_Nota' => 'S',
        'T007_Numero_Protocolo_Nfe' => '', 'T007_Chave_Acesso_Nfe' => '', 'T007_Numero_Recibo_Nfe' => '', 'T007_TX_Resposta_Extra' => '', 'T007_Ambiente_NFe' => '2', 'C004_Id' => '3', 'C004_Nome_Empresa' => 'EMPRESA TESTE',
        'C004_Cnpj' => '11222333000181', 'C004_Certificado_Digital' => base64_encode($pfx), 'C004_Senha_Certificados' => 'teste', 'C004_Flag_Tipo_Preenchimento_Reforma_Tributaria' => '0', 'T007_Empresa_Usuaria_Uf' => 'SP',
        'ReferenciaPorItem' => '1')));
    $enviado = new \ArrayObject();
    $porta = static fn (array $empresa): PortaDaSefaz => new class (Sefaz::ferramentas($empresa, $empresa['pfx'], $empresa['senha']), $enviado) extends PortaDaSefaz {
        public function __construct(\NFePHP\NFe\Tools $ferramentas, private \ArrayObject $enviado)
        {
            parent::__construct($ferramentas);
        }

        public function enviar(string $xmlAssinado, string $lote): string
        {
            $this->enviado[] = $xmlAssinado;
            preg_match('#<DigestValue>([^<]+)</DigestValue>#', $xmlAssinado, $d);
            preg_match('#Id="NFe(\d{44})"#', $xmlAssinado, $c);
            return '<retEnviNFe xmlns="http://www.portalfiscal.inf.br/nfe" versao="4.00"><tpAmb>2</tpAmb><cStat>104</cStat><xMotivo>Lote processado</xMotivo><protNFe versao="4.00"><infProt><tpAmb>2</tpAmb>'
                . '<verAplic>T</verAplic><chNFe>' . $c[1] . '</chNFe><dhRecbto>2026-12-28T10:00:00-03:00</dhRecbto><nProt>135260000000001</nProt><digVal>' . $d[1]
                . '</digVal><cStat>100</cStat><xMotivo>Autorizado o uso da NF-e</xMotivo></infProt></protNFe></retEnviNFe>';
        }
    };
    $r = Autorizacao::transmitir($falso, '900', $porta, '', RESPONSAVEL, 0);
    exigir($r['ok'] && str_contains(implode("\n", $falso->passos), "T007_Numero_Protocolo_Nfe = '135260000000001'"), 'a devolução é autorizada aqui: ' . json_encode($r, JSON_UNESCAPED_UNICODE));
    return $enviado[0];
};
$recusa('desconto só no cabeçalho', $banco(array('T007_Valor_Total' => '40.00')), 'não bate com a soma dos itens (44,00)');
// A desoneração abate só no item que a deduz, em qualquer ordem: 80 + 8 de IPI - 5.
$desonerado = array('T008_D059_Id' => '5', 'D059_Codigo_ST' => '40', 'T008_Valor_ICMS_Desonerado' => '5', 'T008_Motivo_Desoneracao_ICMS' => '9', 'D006_Deduz_ICMS_Desonerado_Valor_Total' => 'S', 'T008A_Item_DFe_Referenciado' => '5');
foreach (array(array($desonerado, array()), array(array(), $desonerado)) as $itens) {
    $xml = $transmitir($banco(array('T007_Valor_Total' => '83.00'), $itens));
    exigir(str_contains($xml, '<vICMSDeson>5.00</vICMSDeson>') && str_contains($xml, '<vNF>83.00</vNF>'), 'a desoneração de um item só: ' . $xml);
}
// O pagamento antecipado (PA) não é referência: não vira NFref nem conflita com a do item.
$xml = $transmitir($banco(cabecalho: array(array('T132_Tipo' => 'NFe', 'T132_Chave_Acesso' => $origem, 'T132_Cupom_Modelo' => 'PA'))));
exigir(!str_contains($xml, '<NFref>') && str_contains($xml, '<DFeReferenciado>'), 'PA fora das referências: ' . $xml);
$xml = $transmitir($banco(array('T007_Valor_Total' => '84.00'), array(array(), array('T008A_Item_DFe_Referenciado' => '5', 'T008_Valor_IPI_Devolucao' => '0'))));
foreach (array('<finNFe>4</finNFe>', '<impostoDevol><pDevol>100.00</pDevol><IPI><vIPIDevol>4.00</vIPIDevol></IPI></impostoDevol>', '<DFeReferenciado><chaveAcesso>' . $origem . '</chaveAcesso><nItem>2</nItem></DFeReferenciado>',
    '<nItem>5</nItem>', '<vProd>80.00</vProd>', '<vNF>84.00</vNF>', '<tPag>90</tPag>') as $trecho) {
    exigir(str_contains($xml, $trecho), 'o XML sem ' . $trecho . ': ' . $xml);
}
exigir(substr_count($xml, '<impostoDevol>') === 1 && !str_contains($xml, '<NFref>') && !str_contains($xml, '<IBSCBS>'), 'o IPI só no item que o tem, sem grupo da Reforma: ' . $xml);

echo "ok\n";
