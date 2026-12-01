"""Regressao do preparo OFX real, sem configurar ERP ou acessar MySQL.

Executar: python3 scripts/tests/importacao-ofx-ampersand.py
O PHP captura o XML antes do parser; ElementTree valida e confere os campos.
"""
import json
from pathlib import Path
import subprocess
import xml.etree.ElementTree as ET


ROOT = Path(__file__).resolve().parents[2]
PHP = r"""
namespace hardness;
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) {
    throw new \ErrorException($message, 0, $severity, $file, $line);
});
function definirClasse($classe) {}
class XmlPreparado extends \RuntimeException {}
function simplexml_load_string($xml) { throw new XmlPreparado($xml); }
require 'bibliotecas/classes/FIN003.php';
$arquivos = json_decode(file_get_contents('php://stdin'), true);
$resultado = array();
foreach ($arquivos as $conteudo) {
    $tmp = tmpfile();
    try {
        fwrite($tmp, $conteudo);
        fflush($tmp);
        $dados = stream_get_meta_data($tmp);
        try {
            (new FIN003_())->importarExtratoBancario(
                array('name' => 'teste.ofx', 'tmp_name' => $dados['uri']), 1
            );
            throw new \RuntimeException('Importador nao chegou ao parser XML');
        } catch (XmlPreparado $xml) {
            $resultado[] = $xml->getMessage();
        }
        if (file_get_contents($dados['uri']) !== $conteudo) {
            throw new \RuntimeException('Arquivo original alterado');
        }
    } finally {
        fclose($tmp);
    }
}
echo json_encode($resultado);
"""


def preparar(arquivos):
    processo = subprocess.run(
        ['php', '-r', PHP], input=json.dumps(arquivos), text=True,
        capture_output=True, check=True, cwd=ROOT,
    )
    return json.loads(processo.stdout)


def ofx(historico, fechado, quebra):
    def campo(tag, valor):
        return '<' + tag + '>' + valor + ('</' + tag + '>' if fechado else '')

    return quebra.join([
        'OFXHEADER:100', 'DATA:OFXSGML', 'VERSION:102', '', '<OFX>',
        '<BANKMSGSRSV1>', '<STMTTRNRS>', '<STMTRS>', '<BANKACCTFROM>',
        campo('BANKID', '0341'), campo('ACCTID', '123456'), '</BANKACCTFROM>',
        '<BANKTRANLIST>', campo('DTSTART', '20261125000000'),
        campo('DTEND', '20261125000000'), '<STMTTRN>',
        campo('TRNTYPE', 'DEBIT'), campo('DTPOSTED', '20261125000000'),
        campo('TRNAMT', '-123.45'), campo('FITID', 'TESTE-1'),
        campo('MEMO', historico), '</STMTTRN>', '</BANKTRANLIST>',
        '<LEDGERBAL>', campo('BALAMT', '987.65'),
        campo('DTASOF', '20261126000000'), '</LEDGERBAL>',
        '</STMTRS>', '</STMTTRNRS>', '</BANKMSGSRSV1>', '</OFX>', '',
    ])


casos = [
    ('EMPRESA & SOCIOS', 'EMPRESA & SOCIOS'),
    ('EMPRESA &amp; SOCIOS', 'EMPRESA & SOCIOS'),
    ('&amp; &lt; &gt; &quot; &apos; &#38; &#x26; &#X26;', '& < > " \' & & &#X26;'),
    ('&nbsp; &AMP; && &', '&nbsp; &AMP; && &'),
    ('Crédito & ações', 'Crédito & ações'),
    ('Sem caracteres especiais', 'Sem caracteres especiais'),
]
arquivos = [ofx(texto, fechado, quebra)
            for texto, _ in casos for fechado in (False, True) for quebra in ('\n', '\r\n')]
preparados = preparar(arquivos)
checks = 0
for indice, xml in enumerate(preparados):
    arvore = ET.fromstring(xml)
    esperados = {
        './/MEMO': casos[indice // 4][1], './/BANKID': '0341', './/ACCTID': '123456',
        './/DTSTART': '20261125000000', './/DTEND': '20261125000000',
        './/TRNTYPE': 'DEBIT', './/DTPOSTED': '20261125000000',
        './/TRNAMT': '-123.45', './/FITID': 'TESTE-1',
        './/LEDGERBAL/BALAMT': '987.65', './/LEDGERBAL/DTASOF': '20261126000000',
    }
    assert len(arvore.findall('.//STMTTRN')) == 1
    checks += 1
    for caminho, esperado in esperados.items():
        assert arvore.findtext(caminho) == esperado, (indice, caminho)
        checks += 1
assert preparar(preparados) == preparados, 'Segundo preparo nao pode duplicar escapes'
checks += 1
print(f'OK: {checks} verificacoes; {len(arquivos)} arquivos SGML/XML, LF/CRLF; sem MySQL.')
