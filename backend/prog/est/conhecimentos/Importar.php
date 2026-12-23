<?php

namespace Fx\Prog\Est\Conhecimentos;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Arquivo;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Literal;

/**
 * Importar o XML do CT-e (EST005::ImportarXML, bibliotecas/classes/EST005.php:313) e abrir o
 * arquivo guardado (est005/grid_func-ajax.php:15).
 *
 * shortcut: o papel da empresa fica em remetente ou destinatário da empresa da sessão. Tomador
 * (tipo 3) e expedidor (tipo 4) de EST005.php:547-596 ficam de fora, assim como o cadastro
 * automático da transportadora (EST005.php:878) e as cidades de origem e destino (EST005.php:1059).
 * O XML é copiado depois das recusas e antes da transação.
 */
final class Importar
{
    public const SEM_ARQUIVO = 'Selecione o arquivo';
    public const FORMATO = 'O arquivo deve ser no formato XML.';
    public const INCOMPLETO = 'Este arquivo XML não está completo, favor verificar.';
    public const SEM_PROTOCOLO = 'Este arquivo XML não possui protocolo de autorização, favor verificar.';
    public const SEM_TRANSPORTADORA = 'A transportadora do CT-e não está cadastrada.';
    public const XML_INEXISTENTE = 'XML inexistente';
    public const FALHA = 'Não foi possível gravar na base local.';

    /**
     * @param array{nome?: string, origem?: string} $arquivo
     * @return array{ok: bool, chave?: string, geral?: string}
     */
    public static function receber(Contexto $contexto, array $arquivo): array
    {
        $nome = (string) ($arquivo['nome'] ?? '');
        $origem = (string) ($arquivo['origem'] ?? '');
        if ($nome === '' || !is_file($origem)) {
            return self::erro(self::SEM_ARQUIVO);
        }
        if (strtolower(pathinfo($nome, PATHINFO_EXTENSION)) !== 'xml') {
            return self::erro(self::FORMATO);
        }
        $banco = $contexto->banco;
        if ($banco === null) {
            return self::erro(self::FALHA);
        }
        $xml = file_get_contents($origem);
        if ($xml === false || $xml === '') {
            return self::erro(self::SEM_ARQUIVO);
        }
        $cte = self::ler($xml);
        if (is_string($cte)) {
            return self::erro($cte);
        }
        $empresa = $banco->consultar(
            "SELECT 'fx_cte_empresa' AS fx_origem, C004_Cnpj FROM C004 WHERE C004_Id = " . $contexto->empresa
        );
        $cnpjEmpresa = is_array($empresa) ? (string) ($empresa[0]['C004_Cnpj'] ?? '') : '';
        $destinatario = self::cnpj((string) $cte['dest']);
        $remetente = self::cnpj((string) $cte['rem']);
        if ($destinatario !== '' && $destinatario === $cnpjEmpresa) {
            $tipo = 'RECEBIDA';
            $pessoa = $remetente;
            $papel = 'remetente';
        } elseif ($remetente !== '' && $remetente === $cnpjEmpresa) {
            $tipo = 'EMITIDA';
            $pessoa = $destinatario;
            $papel = 'destinatário';
        } else {
            return self::erro('O CNPJ do remetente: ' . $remetente . ' e destinatário: ' . $destinatario . ' não conferem com o da empresa: ' . $cnpjEmpresa);
        }
        $cadastro = $banco->consultar(
            "SELECT 'fx_cte_cadastro' AS fx_origem, D024_Id FROM D024 WHERE D024_Cnpj = " . Literal::texto($pessoa)
            . " AND D024_Flag_Ativo = 'S'"
        );
        $fornecedor = is_array($cadastro) ? (string) ($cadastro[0]['D024_Id'] ?? '') : '';
        if ($fornecedor === '') {
            $rotulo = $papel === 'remetente' ? 'O remetente' : 'O destinatário';
            return self::erro($rotulo . ' com CNPJ ' . $pessoa . ' não está cadastrado ou está inativo. Favor Verificar.');
        }
        $digitosCfop = self::digitos((string) $cte['cfop']);
        $cfop = strlen($digitosCfop) >= 4 ? $digitosCfop[0] . '.' . substr($digitosCfop, 1, 3) : $digitosCfop;
        $naturezas = $banco->consultar(
            "SELECT 'fx_cte_cfop' AS fx_origem, D006_Id, D006_D073_Id FROM D006 WHERE D006_C004_Id = " . $contexto->empresa
            . " AND (REPLACE(REPLACE(REPLACE(D006_Codigo_CFOP, '.', ''), ',', ''), '-', '') = " . Literal::texto($digitosCfop)
            . " OR LOCATE(" . Literal::texto($digitosCfop) . ", REPLACE(REPLACE(D006_Codigo_CFOP_Contra_Partida, '.', ''), '-', '')) > 0)"
            . " AND D006_Flag_Inativo = 'N'"
        );
        $natureza = is_array($naturezas) ? ($naturezas[0] ?? array()) : array();
        if ((int) ($natureza['D006_Id'] ?? 0) <= 0) {
            return self::erro('A CFOP ' . $cfop . ' não está cadastrada e nem relacionada no campo "contra partida". Cadastre e tente novamente. CFOP:');
        }
        $cnpjTransportadora = self::cnpj((string) $cte['emit']);
        $transportadoras = $banco->consultar(
            "SELECT 'fx_cte_transp' AS fx_origem, D022_Id FROM D022 WHERE D022_Cnpj = " . Literal::texto($cnpjTransportadora)
        );
        $transportadora = is_array($transportadoras) ? (string) ($transportadoras[0]['D022_Id'] ?? '') : '';
        if ($transportadora === '') {
            return self::erro(self::SEM_TRANSPORTADORA);
        }
        $repetido = $banco->consultar(
            "SELECT 'fx_cte_ja' AS fx_origem, T084_Id FROM T084 WHERE T084_Numero_Conhecimento = " . Literal::texto((string) $cte['numero'])
            . ' AND T084_Chave_Acesso_Cte = ' . Literal::texto((string) $cte['chave'])
            . ' AND T084_D022_Id = ' . Literal::texto($transportadora) . ' AND T084_C004_Id = ' . $contexto->empresa
        );
        if (is_array($repetido) && $repetido !== array()) {
            return self::erro('O conhecimento ' . $cte['numero'] . ' já foi lançado para essa transportadora. Importação cancelada!');
        }
        if ($contexto->dados !== '') {
            $caminho = rtrim($contexto->dados, "/\\") . '/cte/xml/recebido/' . $cte['chave'] . '-' . $cte['protocolo'] . '.xml';
            if (!Arquivo::guardar($origem, $caminho)) {
                return self::erro('Nao foi possivel completar o upload do arquivo. Arquivo: ' . $origem . ' Caminho: ' . $caminho);
            }
        }
        $emissao = substr((string) $cte['emissao'], 0, 10);
        $dias = (int) $contexto->configuracao('diasGerarDataVencimento');
        $vencimento = $emissao === '' ? '' : date('Y-m-d', strtotime($emissao . ' + ' . $dias . ' days'));
        $toma = (string) $cte['toma'];
        $tomadora = ($tipo === 'RECEBIDA' && $toma === '3') || ($tipo === 'EMITIDA' && $toma === '0') ? 'S' : 'N';
        if (!$banco->iniciar()) {
            return self::erro(self::FALHA);
        }
        $id = self::inserir($banco, 'T084', array(
            'T084_C004_Id' => (string) $contexto->empresa,
            'T084_D022_Id' => $transportadora,
            'T084_D024_Id' => $fornecedor,
            'T084_D006_Id' => (string) $natureza['D006_Id'],
            'T084_D073_Id' => (string) ($natureza['D006_D073_Id'] ?? ''),
            'T084_Tipo_Nota' => $tipo,
            'T084_Numero_Conhecimento' => (string) $cte['numero'],
            'T084_Data_Lancamento' => 'current_date()',
            'T084_Data_Emissao' => $emissao,
            'T084_Data_Vencimento' => (string) $vencimento,
            'T084_Valor_Base_ICMS' => (string) $cte['base'],
            'T084_Valor_Conhecimento' => (string) $cte['valor'],
            'T084_Aliquota_ICMS' => (string) $cte['aliquota'],
            'T084_Valor_ICMS' => (string) $cte['icms'],
            'T084_Valor_ICMS_ST' => (string) $cte['st'],
            'T084_Chave_Acesso_Cte' => (string) $cte['chave'],
            'T084_Numero_Protocolo_Cte' => (string) $cte['protocolo'],
            'T084_C007_Id' => (string) $contexto->usuario,
            'T084_Modelo' => (string) $cte['modelo'],
            'T084_Serie' => (string) $cte['serie'],
            'T084_Tipo_Conhecimento' => (string) $cte['tipo'],
            'T084_Situacao' => '00',
            'T084_Indicador_Tipo_Frete' => ($toma === '0' || $toma === '3') ? '1' : '',
            'T084_Flag_Entrada_Saida' => 'E',
            'T084_Cnpj_Transportadora' => $cnpjTransportadora,
        ));
        $extensao = $id === false ? false : self::inserir($banco, 'T084A', array(
            'T084A_T084_Id' => $id,
            'T084A_Cte_Original_Id' => '0',
            'T084A_Chave_Acesso_Cte_Original' => '',
            'T084A_Peso_Base_Calculo' => '',
            'T084A_Peso_Cubado' => '',
            'T084A_Peso_Real' => '',
            'T084A_Flag_Empresa_Tomadora' => $tomadora,
        ));
        if ($id === false || $extensao === false || !$banco->confirmar()) {
            $banco->desfazer();
            return self::erro(self::FALHA);
        }
        self::auditar($contexto, 'I', 'T084', $id, 'importar conhecimento');
        return array('ok' => true, 'chave' => $id);
    }

    /**
     * O XML de cte/xml/recebido/{chave}-{protocolo}.xml. Outra empresa não entrega o arquivo.
     *
     * @return array{ok: bool, chave?: string, geral?: string, arquivo?: array{nome: string, tipo: string, conteudo: string}}
     */
    public static function abrir(Contexto $contexto, string $id): array
    {
        if ($contexto->banco === null || !ctype_digit($id) || !(new Regras())->pertence($contexto, $id)) {
            return self::erro(Escrita::NAO_ENCONTRADO);
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_cte_xml' AS fx_origem, T084_Chave_Acesso_Cte, T084_Numero_Protocolo_Cte FROM T084 WHERE T084_Id = " . $id
            . ' AND T084_C004_Id = ' . $contexto->empresa
        );
        $chave = is_array($linhas) ? trim((string) ($linhas[0]['T084_Chave_Acesso_Cte'] ?? '')) : '';
        $protocolo = is_array($linhas) ? trim((string) ($linhas[0]['T084_Numero_Protocolo_Cte'] ?? '')) : '';
        $caminho = $chave === '' || $protocolo === '' || $contexto->dados === ''
            ? ''
            : rtrim($contexto->dados, "/\\") . '/cte/xml/recebido/' . $chave . '-' . $protocolo . '.xml';
        $conteudo = $caminho !== '' && is_file($caminho) ? file_get_contents($caminho) : false;
        if ($conteudo === false) {
            return self::erro(self::XML_INEXISTENTE);
        }
        return array('ok' => true, 'chave' => $id, 'arquivo' => array(
            'nome' => $protocolo . '.xml',
            'tipo' => 'application/xml',
            'conteudo' => $conteudo,
        ));
    }

    /** @return array<string, string>|string */
    private static function ler(string $xml): array|string
    {
        $anterior = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $ok = $dom->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);
        if ($ok !== true || $dom->getElementsByTagName('protCTe')->item(0) === null) {
            return self::INCOMPLETO;
        }
        $protocolo = self::texto($dom, 'nProt');
        if ($protocolo === '') {
            return self::SEM_PROTOCOLO;
        }
        $chave = self::texto($dom, 'chCTe');
        $numero = self::texto($dom, 'nCT');
        if ($chave === '' || $numero === '') {
            return self::INCOMPLETO;
        }
        return array(
            'protocolo' => $protocolo,
            'chave' => $chave,
            'numero' => $numero,
            'emit' => self::primeiro($dom, 'emit', 'CNPJ'),
            'rem' => self::primeiro($dom, 'rem', 'CNPJ'),
            'dest' => self::primeiro($dom, 'dest', 'CNPJ'),
            'cfop' => self::texto($dom, 'CFOP'),
            'emissao' => self::texto($dom, 'dhEmi'),
            'modelo' => self::texto($dom, 'mod'),
            'serie' => self::texto($dom, 'serie'),
            'tipo' => self::texto($dom, 'tpCTe'),
            'toma' => self::texto($dom, 'toma'),
            'valor' => self::texto($dom, 'vTPrest') !== '' ? self::texto($dom, 'vTPrest') : '0',
            'base' => self::texto($dom, 'vBC') !== '' ? self::texto($dom, 'vBC') : '0',
            'aliquota' => self::texto($dom, 'pICMS') !== '' ? self::texto($dom, 'pICMS') : '0',
            'icms' => self::texto($dom, 'vICMS') !== '' ? self::texto($dom, 'vICMS') : '0',
            'st' => self::texto($dom, 'vICMSSTRet') !== '' ? self::texto($dom, 'vICMSSTRet') : '0',
        );
    }

    private static function texto(\DOMDocument $dom, string $tag): string
    {
        $no = $dom->getElementsByTagName($tag)->item(0);
        return $no === null ? '' : trim((string) $no->nodeValue);
    }

    private static function primeiro(\DOMDocument $dom, string $pai, string $tag): string
    {
        $no = $dom->getElementsByTagName($pai)->item(0);
        if (!$no instanceof \DOMElement) {
            return '';
        }
        $filho = $no->getElementsByTagName($tag)->item(0);
        return $filho === null ? '' : trim((string) $filho->nodeValue);
    }

    /** O cadastro guarda o CNPJ com máscara (EST005.php:459). O substr serve também ao CNPJ com letras. */
    private static function cnpj(string $valor): string
    {
        return strlen($valor) !== 14 ? $valor : substr($valor, 0, 2) . '.' . substr($valor, 2, 3) . '.' . substr($valor, 5, 3)
            . '/' . substr($valor, 8, 4) . '-' . substr($valor, 12, 2);
    }

    private static function digitos(string $valor): string
    {
        return preg_replace('/\D/', '', $valor) ?? '';
    }

    /** @param array<string, string> $campos */
    private static function inserir(Conexao $banco, string $tabela, array $campos): string|false
    {
        $colunas = array();
        $valores = array();
        foreach ($campos as $coluna => $valor) {
            $colunas[] = $coluna;
            $valores[] = $valor === 'current_date()' ? 'current_date()' : Literal::texto($valor);
        }
        $id = $banco->executar('INSERT INTO ' . $tabela . ' (' . implode(', ', $colunas) . ') VALUES (' . implode(', ', $valores) . ')');
        return $id === false ? false : (string) $id;
    }

    private static function auditar(Contexto $contexto, string $acao, string $tabela, string $id, string $query): void
    {
        $registro = Auditoria::sql($acao, $tabela, $id, array(), $query, $contexto->usuario, $contexto->ip);
        if ($registro !== '' && $contexto->banco !== null) {
            $contexto->banco->executar($registro);
        }
    }

    /** @return array{ok: bool, geral: string} */
    private static function erro(string $geral): array
    {
        return array('ok' => false, 'geral' => $geral);
    }
}
