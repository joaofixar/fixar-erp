<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Arquivo;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Literal;

/**
 * Importar o XML da NF-e (est004FormImportarXML, src/hardness3/prog/est/est004/form.php:270, e
 * EST004::prepararImportarXML / ImportarXML, bibliotecas/classes/EST004.php:312 e 413).
 *
 * shortcut: a C031 atualizarAliquotasAoImportarXML reescreve alíquota pelo ERP (EST004.php:1748);
 * aqui o XML grava o snapshot. O gatilho depois da inclusão não faz nada (EST004.php:10530).
 */
final class Importar
{
    public const SEM_ARQUIVO = 'Selecione o arquivo';
    public const FORMATO = 'O arquivo deve ser no formato XML ou ZIP';
    public const FORMATO_XML = 'O arquivo deve ser no formato XML.';
    public const INCOMPLETO = 'Este arquivo XML não está completo, favor verificar.';
    public const SEM_PROTOCOLO = 'Este arquivo XML não possui protocolo de autorização, favor verificar.';
    public const INATIVO = 'O fornecedor/cliente está como inativo no sistema, favor verificar.';
    public const ZIP_VAZIO = 'Sem arquivos encontrados no ZIP.';
    public const ZIP_PHP = 'Nao esta habilitado php_zip nas configuracoes do PHP (php.ini)';
    public const FALHA = 'Não foi possível gravar na base local.';
    /** EST004.php:629-632: o modFrete do XML vira o flag que a nota já usa. */
    private const FRETE = array('9' => '0', '0' => '1', '1' => '2', '2' => '3');

    /**
     * A nota ACP 6 de outra empresa (receberNota, EST004.php:1851-1871): a CFOP do mapa vale para o
     * cabeçalho e os itens, e os produtos se ligam pelo código. $cfop vazio procura a CFOP do XML.
     *
     * @param array{nome: string, origem: string} $arquivo
     * @return array{ok: bool, chave?: string, geral?: string}
     */
    public static function interna(Contexto $contexto, array $arquivo, string $cfop): array
    {
        if (!is_file($arquivo['origem'])) {
            return self::erro(self::SEM_ARQUIVO);
        }
        $resultado = self::um($contexto, $arquivo['nome'], $arquivo['origem'], true, false, false, $cfop);
        return $resultado === true ? array('ok' => true, 'chave' => '') : self::erro($resultado);
    }

    /**
     * @param array{nome?: string, origem?: string} $arquivo
     * @return array{ok: bool, chave?: string, geral?: string}
     */
    public static function receber(Contexto $contexto, array $arquivo, bool $itens, bool $cadastrarCfop, bool $vincularOc): array
    {
        $nome = (string) ($arquivo['nome'] ?? '');
        $origem = (string) ($arquivo['origem'] ?? '');
        if ($nome === '' || !is_file($origem)) {
            return self::erro(self::SEM_ARQUIVO);
        }
        $extensao = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        if ($extensao === 'zip') {
            return self::zip($contexto, $nome, $origem, $itens, $cadastrarCfop, $vincularOc);
        }
        if ($extensao !== 'xml') {
            return self::erro(self::FORMATO . ' (' . $extensao . ')');
        }
        $resultado = self::um($contexto, $nome, $origem, $itens, $cadastrarCfop, $vincularOc);
        return $resultado === true ? array('ok' => true, 'chave' => '') : self::erro($resultado);
    }

    /** @return array{ok: bool, chave?: string, geral?: string} */
    private static function zip(Contexto $contexto, string $nome, string $origem, bool $itens, bool $cadastrarCfop, bool $vincularOc): array
    {
        if (!class_exists(\ZipArchive::class)) {
            return self::erro(self::ZIP_PHP);
        }
        $zip = new \ZipArchive();
        if ($zip->open($origem) !== true) {
            return self::erro(self::ZIP_VAZIO);
        }
        $conta = 0;
        $erro = 0;
        $relato = '';
        $pasta = sys_get_temp_dir() . '/fx-nfe-' . getmypid();
        if (!is_dir($pasta) && !mkdir($pasta, 0777, true) && !is_dir($pasta)) {
            $zip->close();
            return self::erro(self::FALHA);
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entrada = (string) $zip->getNameIndex($i);
            $base = basename($entrada);
            if ($base === '' || str_ends_with($entrada, '/')) {
                continue;
            }
            if (strtoupper(substr($base, -4)) !== '.XML') {
                $erro++;
                $relato .= $base . ":\n        ERRO: Arquivo não é um XML.\n\n";
                continue;
            }
            $destino = $pasta . '/' . $base;
            $conteudo = $zip->getFromIndex($i);
            if ($conteudo === false || file_put_contents($destino, $conteudo) === false) {
                $erro++;
                $relato .= $base . ":\n        " . self::FALHA . "\n\n";
                continue;
            }
            $retorno = self::um($contexto, $base, $destino, $itens, $cadastrarCfop, $vincularOc);
            if ($retorno !== true) {
                $erro++;
                $relato .= $base . ":\n        " . $retorno . "\n\n";
            } else {
                $conta++;
            }
        }
        $zip->close();
        if ($conta === 0 && $erro === 0) {
            return self::erro(self::ZIP_VAZIO);
        }
        $texto = "Notas Importadas com Sucesso: {$conta}\nNotas Com Erro: {$erro}\n\n" . $relato;
        return $erro === 0 ? array('ok' => true, 'chave' => '', 'geral' => $texto) : self::erro($texto);
    }

    /** @return true|string true, ou a frase do legado */
    private static function um(Contexto $contexto, string $nome, string $origem, bool $itens, bool $cadastrarCfop, bool $vincularOc, ?string $interna = null): true|string
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return self::FALHA;
        }
        $xml = file_get_contents($origem);
        if ($xml === false || $xml === '') {
            return self::SEM_ARQUIVO;
        }
        $nota = self::ler($xml);
        if (is_string($nota)) {
            return $nota;
        }
        $empresa = $banco->consultar('SELECT C004_Cnpj FROM C004 WHERE C004_Id = ' . $contexto->empresa);
        $cnpjEmpresa = is_array($empresa) && isset($empresa[0]['C004_Cnpj']) ? (string) $empresa[0]['C004_Cnpj'] : '';
        $cnpjXml = self::cnpj((string) $nota['cnpjDest']);
        if ($cnpjEmpresa !== $cnpjXml) {
            return 'CNPJ do XML: ' . $cnpjXml . ' não é o mesmo CNPJ de sua Empresa: ' . $cnpjEmpresa;
        }
        if ($contexto->dados !== '') {
            $caminho = rtrim($contexto->dados, "/\\") . '/nfe/xml/recebido/' . $nota['protocolo'] . '.xml';
            if (!Arquivo::guardar($origem, $caminho)) {
                return 'Nao foi possivel completar o upload do arquivo. Arquivo: ' . $origem . ' Caminho: ' . $caminho;
            }
        }

        $gravados = array();
        if (!$banco->iniciar()) {
            return self::FALHA;
        }
        try {
            $falha = self::gravar($banco, $contexto, $nota, $xml, $itens, $cadastrarCfop, $vincularOc, $gravados, $interna);
        } catch (\RuntimeException) {
            $falha = Nota::LEITURA;
        }
        if (is_array($falha)) {
            // A nota já existe: nada da importação fica, só a chave que faltava nela (EST004.php:822).
            $banco->desfazer();
            $chave = $falha['sql'] === '' ? array('ok' => true) : Nota::gravar($contexto, array($falha['sql']), array($falha['auditoria']));
            return $chave['ok'] ? $falha['geral'] : self::FALHA;
        }
        if ($falha !== null || !$banco->confirmar()) {
            $banco->desfazer();
            return $falha ?? self::FALHA;
        }
        foreach ($gravados as [$acao, $tabela, $id, $campos]) {
            self::auditar($contexto, $acao, $tabela, $id, $campos);
        }
        return true;
    }

    /**
     * A CFOP automática, o fornecedor e a nota, na transação de um(). null quando gravou.
     *
     * @param array<string, mixed> $nota
     * @param list<array{0: string, 1: string, 2: string, 3: array<string, string>}> $gravados
     * @return null|string|array{geral: string, sql: string, auditoria: array{0: string, 1: string, 2: string, 3: array<string, array{0: mixed, 1: mixed}>}}
     */
    private static function gravar(Conexao $banco, Contexto $contexto, array $nota, string $xml, bool $itens, bool $cadastrarCfop, bool $vincularOc, array &$gravados, ?string $interna): null|string|array
    {
        $cfop = (string) $interna !== '' ? array('id' => (string) $interna) : self::cfop($banco, (string) $nota['cfop'], $cadastrarCfop, $nota, $gravados);
        if (isset($cfop['erro'])) {
            return $cfop['erro'];
        }
        $fornecedor = self::fornecedor($banco, $nota);
        if (is_string($fornecedor)) {
            return $fornecedor;
        }
        $repetida = self::repetida($banco, $nota, $fornecedor['id']);
        if ($repetida !== null) {
            return $repetida;
        }
        $fornecedorId = $fornecedor['id'];
        if ($fornecedorId === '') {
            $novo = self::inserir($banco, 'D024', $fornecedor['campos']);
            if ($novo === false) {
                return self::FALHA;
            }
            $fornecedorId = $novo;
            $gravados[] = array('I', 'D024', $novo, $fornecedor['campos']);
        }
        $cabecalho = self::cabecalho($contexto, $nota, $fornecedorId, $cfop, $xml);
        $notaId = self::inserir($banco, 'T013', $cabecalho);
        if ($notaId === false) {
            return self::FALHA;
        }
        $gravados[] = array('I', 'T013', $notaId, $cabecalho);
        $extra = self::extensao($nota);
        $extraId = self::inserir($banco, 'T013A', array('T013A_T013_Id' => $notaId) + $extra);
        if ($extraId === false) {
            return self::FALHA;
        }
        $gravados[] = array('I', 'T013A', $extraId, array('T013A_T013_Id' => $notaId) + $extra);
        $parcela = 1;
        foreach ($nota['duplicatas'] as $dup) {
            $dias = self::prazo((string) $nota['emissao'], (string) $dup['vencimento']);
            $campos = array(
                'T154_T013_Id' => $notaId,
                'T154_Numero_Parcela' => (string) $parcela,
                'T154_Data_Vencimento' => (string) $dup['vencimento'],
                'T154_Valor_Parcela' => (string) $dup['valor'],
                'T154_Prazos_Dias' => (string) $dias,
            );
            $id = self::inserir($banco, 'T154', $campos);
            if ($id === false) {
                return self::FALHA;
            }
            $gravados[] = array('I', 'T154', $id, $campos);
            $parcela++;
        }
        $falha = $itens ? self::itens($banco, $contexto, $nota, $notaId, $fornecedorId, $cadastrarCfop, $vincularOc, $gravados, (string) $interna) : null;
        if ($falha !== null || $interna === null) {
            return $falha;
        }
        $vinculo = 'UPDATE T014 JOIN D001 ON D001_Codigo_Produto = T014_Codigo_Produto JOIN D049 ON D049_D001_Id = D001_Id'
            . ' JOIN D009 ON D009_D049_Id = D049_Id AND D009_C004_Id = ? LEFT JOIN T066 ON T066_D009_Id = D009_Id'
            . ' SET T014_D009_Id = D009_Id, T014_T066_Id = T066_Id WHERE T014_T013_Id = ?';
        return $banco->executar($vinculo, array($contexto->empresa, (int) $notaId)) === false ? self::FALHA : null;
    }

    /**
     * @param array<string, mixed> $nota
     * @param list<array{0: string, 1: string, 2: string, 3: array<string, string>}> $gravados
     */
    private static function itens(Conexao $banco, Contexto $contexto, array $nota, string $notaId, string $fornecedorId, bool $cadastrarCfop, bool $vincularOc, array &$gravados, string $cfop): ?string
    {
        $raiz = substr(self::cnpj((string) $nota['cnpjDest']), 0, 10);
        $emitente = substr(self::cnpj((string) $nota['emitente']['cnpj']), 0, 10);
        $filial = $raiz !== '' && $raiz === $emitente;
        foreach ($nota['itens'] as $item) {
            $doItem = $cfop !== '' ? array('id' => $cfop) : self::cfop($banco, (string) $item['cfop'], $cadastrarCfop, $nota, $gravados);
            if (isset($doItem['erro'])) {
                return $doItem['erro'];
            }
            $codigo = str_replace("'", '', (string) $item['codigo']);
            $produto = $filial
                ? "SELECT D009_Id FROM D009 LEFT JOIN D049 ON D009_D049_Id = D049_Id LEFT JOIN D001 ON D049_D001_Id = D001_Id"
                    . " WHERE D009_C004_Id = " . $contexto->empresa . ' AND D001_Codigo_Produto = ' . Literal::texto($codigo)
                : "SELECT D009_Id FROM D009 LEFT JOIN D049 ON D009_D049_Id = D049_Id LEFT JOIN D001 ON D049_D001_Id = D001_Id"
                    . ' LEFT JOIN D083 ON D083_D001_Id = D001_Id AND D083_D024_Id = ' . $fornecedorId
                    . ' WHERE D009_C004_Id = ' . $contexto->empresa . ' AND D083_Codigo_Produto_Fornecedor = ' . Literal::texto($codigo);
            $achado = Nota::linhas($banco, $produto);
            $d009 = (string) ($achado[0]['D009_Id'] ?? '0');
            $quantidade = (float) $item['quantidade'];
            $desconto = (string) $item['desconto'];
            $unitario = $quantidade > 0 ? (string) round((float) $desconto / $quantidade, 6) : '0';
            $campos = array(
                'T014_T013_Id' => $notaId,
                'T014_D009_Id' => $d009,
                'T014_D006_Id' => $doItem['id'],
                'T014_D006_Id_Original' => $doItem['id'],
                'T014_CFOP_Xml' => (string) $item['cfop'],
                'T014_D037_Id' => '0',
                'T014_C004_Id' => (string) $contexto->empresa,
                'T014_Unidade' => (string) $item['unidade'],
                'T014_Codigo_Produto' => $codigo,
                'T014_Descricao_Produto' => str_replace("'", '', (string) $item['descricao']),
                'T014_Quantidade' => (string) $item['quantidade'],
                'T014_Valor_Custo_Unitario' => (string) $item['unitario'],
                'T014_Valor_Total_Custo' => (string) $item['total'],
                'T014_Aliquota_IPI' => (string) $item['pIpi'],
                'T014_Valor_Base_IPI' => (string) $item['vBcIpi'],
                'T014_Valor_IPI' => (string) $item['vIpi'],
                'T014_Classificacao_Fiscal' => (string) $item['ncm'],
                'T014_Aliquota_ICMS' => (string) $item['pIcms'],
                'T014_Percentual_Reducao_ICMS' => (string) $item['pRedBc'],
                'T014_Percentual_Reducao_ICMS_ST' => (string) $item['pRedBcSt'],
                'T014_Valor_Base_ICMS' => (string) $item['vBc'],
                'T014_Valor_ICMS' => (string) $item['vIcms'],
                'T014_Valor_Total_Desconto' => $desconto,
                'T014_Valor_Desconto_Unitario' => $unitario,
                'T014_Valor_ICMS_Substituicao' => (string) $item['vIcmsSt'],
                'T014_Flag_Situacao_Tributaria' => (string) $item['cst'],
                'T014_Modalidade_ICMS' => (string) $item['modBc'],
                'T014_Modalidade_ICMS_Substituicao' => (string) $item['modBcSt'],
                'T014_ICMS_Inter_Estadual' => (string) $item['pIcms'],
                'T014_Aliquota_ICMS_Interno' => (string) $item['pIcmsSt'],
                'T014_Valor_Base_ICMS_Substituicao' => (string) $item['vBcSt'],
                'T014_Situacao_Tributaria_IPI' => (string) $item['cstIpi'],
                'T014_Situacao_Tributaria_PIS' => (string) $item['cstPis'],
                'T014_Valor_Base_PIS' => (string) $item['vBcPis'],
                'T014_Aliquota_PIS' => (string) $item['pPis'],
                'T014_Valor_PIS' => (string) $item['vPis'],
                'T014_Situacao_Tributaria_COFINS' => (string) $item['cstCofins'],
                'T014_Valor_Base_COFINS' => (string) $item['vBcCofins'],
                'T014_Aliquota_COFINS' => (string) $item['pCofins'],
                'T014_Valor_COFINS' => (string) $item['vCofins'],
                'T014_MVA_Ajustada' => (string) $item['pMvaSt'],
                'T014_Flag_Origem_Produto' => (string) $item['orig'],
                'T014_Numero_Pedido_Compra' => (string) $item['pedido'],
                'T014_Item_Pedido_Compra' => (string) $item['itemPedido'],
                'T014_Codigo_Barras' => (string) $item['ean'],
            ) + $item['fcp'];
            $itemId = self::inserir($banco, 'T014', $campos);
            if ($itemId === false) {
                return self::FALHA;
            }
            $gravados[] = array('I', 'T014', $itemId, $campos);
            $extensao = array(
                'T014A_T014_Id' => $itemId,
                'T014A_Quantidade' => (string) $item['quantidade'],
                'T014A_Valor_Custo_Unitario' => (string) $item['unitario'],
                'T014A_Aliquota_IPI' => (string) $item['pIpi'],
                'T014A_Aliquota_PIS' => (string) $item['pPis'],
                'T014A_Aliquota_COFINS' => (string) $item['pCofins'],
                'T014A_Flag_Destino_Produto' => '2',
                'T014A_Codigo_Barras_Tributavel' => (string) $item['eanTrib'],
                'T014A_Ficha_Conteudo_Importacao' => (string) $item['fci'],
                'T014A_Aliquota_ICMS' => (string) $item['pIcms'],
                'T014A_ICMS_Inter_Estadual' => (string) $item['pIcms'],
                'T014A_Aliquota_ICMS_Interno' => (string) $item['pIcmsSt'],
                'T014A_Valor_ICMS_Substituicao' => (string) $item['vIcmsSt'],
                'T014A_Valor_FCP_ST' => $item['fcp']['T014_Valor_FCP_ST'],
            ) + $item['extensao'];
            $extensaoId = self::inserir($banco, 'T014A', $extensao);
            if ($extensaoId === false) {
                return self::FALHA;
            }
            $gravados[] = array('I', 'T014A', $extensaoId, $extensao);
            if ($banco->executar("CALL T014_Gravar_Totalizacao_Custo(" . Literal::texto($itemId) . ')') === false) {
                return self::FALHA;
            }
            if (!$vincularOc || $item['pedido'] === '' || $item['itemPedido'] === '') {
                continue;
            }
            $ordem = Nota::linhas($banco, 'SELECT T225_Id FROM T225 LEFT JOIN T224 ON T224_Id = T225_T224_Id'
                . ' WHERE T225_T224_Id = ' . Literal::texto((string) $item['pedido'])
                . ' AND T225_Item = ' . Literal::texto((string) $item['itemPedido'])
                . ' AND T224_D024_Id = ' . $fornecedorId
                . ' AND T225_Quantidade_Pendente_3(T225_Id) >= ' . Literal::texto((string) $item['quantidade'])
                . ' AND T224_C004_Id = ' . $contexto->empresa);
            if (count($ordem) !== 1) {
                continue;
            }
            $t225 = (string) $ordem[0]['T225_Id'];
            $sql = 'UPDATE T014 SET T014_T225_Id = ' . $t225 . ' WHERE T014_Id = ' . $itemId;
            if ($banco->executar($sql) === false || $banco->executar('CALL T225_Gravar_Totalizacao(' . $t225 . ')') === false) {
                return self::FALHA;
            }
            $gravados[] = array('U', 'T014', $itemId, array('T014_T225_Id' => $t225));
        }
        return null;
    }

    /** @param array<string, mixed> $nota @return array{id: string, campos: array<string, string>}|string */
    private static function fornecedor(Conexao $banco, array $nota): array|string
    {
        $emit = $nota['emitente'];
        $cnpj = (string) $emit['cnpj'];
        $cpf = (string) $emit['cpf'];
        if ($cnpj !== '') {
            $documento = self::cnpj($cnpj);
            $linhas = Nota::linhas($banco, 'SELECT D024_Id, D024_Flag_Ativo FROM D024 WHERE D024_Cnpj = ' . Literal::texto($documento));
            $fisica = 'J';
            $cnpjGravar = $documento;
            $cpfGravar = '';
        } else {
            $documento = self::cpf($cpf);
            $linhas = Nota::linhas($banco, 'SELECT D024_Id, D024_Flag_Ativo FROM D024 WHERE D024_Cpf = ' . Literal::texto($documento));
            $fisica = 'F';
            $cnpjGravar = '';
            $cpfGravar = $documento;
        }
        if ($linhas !== array()) {
            if ((string) ($linhas[0]['D024_Flag_Ativo'] ?? '') !== 'S') {
                return self::INATIVO;
            }
            return array('id' => (string) $linhas[0]['D024_Id'], 'campos' => array());
        }
        $cidade = Nota::linhas($banco, 'SELECT D020_Id, D020_D018_Id FROM D020 WHERE D020_Codigo_IBGE = ' . Literal::texto((string) $emit['municipio']));
        $pais = Nota::linhas($banco, 'SELECT D030_Id FROM D030 WHERE D030_Codigo_Pais = ' . Literal::texto((string) $emit['pais']));
        $fone = (string) $emit['fone'];
        $telefone = strlen($fone) > 8 ? substr($fone, -8) : $fone;
        $ddd = strlen($fone) > 8 ? str_replace($telefone, '', $fone) : '';
        return array('id' => '', 'campos' => array(
            'D024_Nome_Empresa' => (string) $emit['nome'],
            'D024_Flag_Pessoa_Fisica_Juridica' => $fisica,
            'D024_Nome_Fantasia' => (string) $emit['fantasia'],
            'D024_Flag_Revenda_Consumidor' => 'R',
            'D024_Flag_Ativo' => 'S',
            'D024_Data_Irregular' => '0000-00-00',
            'D024_Inscricao_Estadual' => (string) $emit['ie'],
            'D024_Cnpj' => $cnpjGravar,
            'D024_Cpf' => $cpfGravar,
            'D024_Endereco' => (string) $emit['logradouro'],
            'D024_Numero' => (string) $emit['numero'],
            'D024_D018_Id' => (string) ($cidade[0]['D020_D018_Id'] ?? ''),
            'D024_D020_Id' => (string) ($cidade[0]['D020_Id'] ?? ''),
            'D024_D030_Id' => (string) ($pais[0]['D030_Id'] ?? ''),
            'D024_Bairro' => (string) $emit['bairro'],
            'D024_Cep' => (string) $emit['cep'],
            'D024_DDD_Telefone_1' => $ddd,
            'D024_Telefone_1' => $telefone,
            'D024_Flag_Pre_Cadastro' => 'N',
            'D024_Observacoes' => 'FORNECEDOR INCLUIDO AUTOMATICAMENTE AO IMPORTAR XML',
            'D024_Data_Cadastro' => date('Y-m-d'),
            'D024_Flag_Comercial' => 'A',
            'D024_Flag_Cliente' => 'N',
            'D024_Flag_Fornecedor' => 'S',
        ));
    }

    /**
     * @param array<string, mixed> $nota
     * @return null|array{geral: string, sql: string, auditoria: array{0: string, 1: string, 2: string, 3: array<string, array{0: mixed, 1: mixed}>}}
     */
    private static function repetida(Conexao $banco, array $nota, string $fornecedorId): ?array
    {
        if ($fornecedorId === '') {
            return null;
        }
        $linhas = Nota::linhas($banco, 'SELECT T013_Id, T013_Chave_Acesso_Nfe FROM T013 WHERE T013_Numero_Nota_Fiscal = ' . Literal::texto((string) $nota['numero'])
            . ' AND T013_D024_Id = ' . $fornecedorId . ' AND T013_Serie = ' . Literal::texto((string) $nota['serie']) . " AND T013_Flag_Cancelada != 'S'");
        if ($linhas === array()) {
            return null;
        }
        $existente = $linhas[0];
        $sql = '';
        if ((string) ($existente['T013_Chave_Acesso_Nfe'] ?? '') === '') {
            $sql = 'UPDATE T013 SET T013_Chave_Acesso_Nfe = ' . Literal::texto((string) $nota['chave'])
                . ', T013_Numero_Protocolo_Nfe = ' . Literal::texto((string) $nota['protocolo'])
                . ', T013_Data_Hora_Protocolo_Nfe = ' . Literal::texto((string) $nota['recibo'])
                . ', T013_Ambiente_Nfe = ' . Literal::texto((string) $nota['ambiente'])
                . ', T013_Retorno_Nfe = ' . Literal::texto($nota['cStat'] . '-' . $nota['motivo'])
                . ' WHERE T013_Id = ' . $existente['T013_Id'];
        }
        return array(
            'geral' => 'Já existe uma Nota Fiscal lançada com o número ' . $nota['numero'] . ' para esse fornecedor. Importação cancelada!',
            'sql' => $sql,
            'auditoria' => array('U', 'T013', (string) $existente['T013_Id'], array('T013_Chave_Acesso_Nfe' => array(null, (string) $nota['chave']))),
        );
    }

    /**
     * @param array<string, mixed> $nota
     * @param list<array{0: string, 1: string, 2: string, 3: array<string, string>}> $gravados
     * @return array{id: string}|array{erro: string}
     */
    private static function cfop(Conexao $banco, string $codigo, bool $cadastrar, array $nota, array &$gravados): array
    {
        $limpo = str_replace(array('.', ',', '-'), '', $codigo);
        $linhas = Nota::linhas($banco, "SELECT D006_Id FROM D006 WHERE (REPLACE(REPLACE(REPLACE(D006_Codigo_CFOP, '.', ''), ',', ''), '-', '') = " . Literal::texto($limpo)
            . " OR LOCATE(" . Literal::texto($limpo) . ", REPLACE(REPLACE(D006_Codigo_CFOP_Contra_Partida, '.', ''), '-', '')) > 0)"
            . " AND D006_Flag_Entrada_Saida = 'E' AND D006_Flag_Inativo != 'S'");
        $id = (string) ($linhas[0]['D006_Id'] ?? '');
        if ($id !== '' && (int) $id > 0) {
            return array('id' => $id);
        }
        if (!$cadastrar) {
            return array('erro' => 'A CFOP ' . $codigo . ' não está cadastrada como ENTRADA ou não está vinculada pelo campo CONTRA PARTIDA na cfop de ENTRADA correspondente. Verifique e tente novamente.');
        }
        $digito = substr($limpo, 0, 1);
        $compra = match ($digito) {
            '5' => '1.' . substr($limpo, 1, 3),
            '6' => '2.' . substr($limpo, 1, 3),
            '7' => '3.' . substr($limpo, 1, 3),
            default => $digito . '.' . substr($limpo, -3),
        };
        $st = Nota::linhas($banco, 'SELECT D059_Id FROM D059 WHERE D059_Codigo_ST = ' . Literal::texto((string) ($nota['itens'][0]['cst'] ?? '')));
        $campos = array(
            'D006_Codigo_CFOP' => $compra,
            'D006_Descricao' => (string) ($nota['natureza'] ?? ''),
            'D006_Flag_Entrada_Saida' => 'E',
            'D006_Flag_Estado' => match ($digito) {
                '1', '5' => 'D',
                '2', '6' => 'F',
                '3', '7' => 'I',
                default => '',
            },
            'D006_Flag_Inativo' => 'N',
            'D006_Codigo_CFOP_Contra_Partida' => substr($limpo, 0, 1) . '.' . substr($limpo, -3),
            'D006_D059_Id' => (string) ($st[0]['D059_Id'] ?? ''),
        );
        $novo = self::inserir($banco, 'D006', $campos);
        if ($novo === false) {
            return array('erro' => self::FALHA);
        }
        $gravados[] = array('I', 'D006', $novo, $campos);
        return array('id' => $novo);
    }

    /** @param array<string, mixed> $nota @return array<string, string> */
    /** @param array{id: string} $cfopId */
    private static function cabecalho(Contexto $contexto, array $nota, string $fornecedorId, array $cfopId, string $xml): array
    {
        $totais = $nota['totais'];
        $transportadora = self::transportadora($contexto->banco, (string) $nota['transpCnpj'], (string) $nota['transpNome']);
        return array(
            'T013_C008_Id' => '0',
            'T013_D006_Id' => $cfopId['id'],
            'T013_Tipo' => '1',
            'T013_D024_Id' => $fornecedorId,
            'T013_C004_Id' => (string) $contexto->empresa,
            'T013_Numero_Nota_Fiscal' => (string) $nota['numero'],
            'T013_Data_Emissao' => (string) $nota['emissao'],
            'T013_Fuso_Horario_Emissao' => (string) $nota['fuso'],
            'T013_Data_Entrada' => date('Y-m-d'),
            'T013_Codigo_CFOP' => (string) $nota['cfop'],
            'T013_Numero_Controle' => '0',
            'T013_Parcelas' => (string) count($nota['duplicatas']),
            // Os fixos do INSERT do legado (EST004.php:1038-1098): sem Flag_Calcular N a totalização refaz o valor do XML.
            'T013_Valor_Encargos' => '0',
            'T013_Valor_Desconto_Produtos' => '0',
            'T013_Valor_Total_Base_ICMS_Diferido' => '0',
            'T013_Casas_Decimais_Valor_ICMS' => '5',
            'T013_Flag_Calcular_ICMS_IPI' => 'N',
            'T013_Flag_Arredondar_Valor_IPI' => 'S',
            'T013_Flag_Calcular_ICMS_Frete' => 'S',
            'T013_Flag_Calcular_IPI_Frete' => 'S',
            'T013_D031_Id' => '0',
            'T013_Numero_Dias' => '30',
            'T013_Valor_Juros' => '0',
            'T013_T085_Id' => '0',
            'T013_Flag_Calcular_ICMS_Despesas_Acessorias' => 'S',
            'T013_Flag_Calcular_IPI_Despesas_Acessorias' => 'S',
            'T013_Valor_Mao_Obra' => '0',
            'T013_Aliquota_ISS' => '0',
            'T013_Valor_ISS' => '0',
            'T013_Flag_Calcular_ICMS_Seguro' => 'S',
            'T013_Flag_Calcular_IPI_Seguro' => 'S',
            'T013_Valor_Dolar' => '0',
            'T013_Flag_Calcular' => 'N',
            'T013_Flag_Validacoes' => 'S',
            'T013_Valor_Total_FCP' => (string) $totais['vFcp'],
            'T013_Valor_Total_FCP_ST' => (string) $totais['vFcpSt'],
            'T013_Valor_Total_FCP_Ret' => (string) $totais['vFcpRet'],
            'T013_Valor_Total_FCP_Dest' => (string) $totais['vFcpDest'],
            'T013_Valor_Total_Produtos' => (string) $totais['vProd'],
            'T013_Valor_Desconto' => (string) $totais['vDesc'],
            'T013_Valor_Total' => (string) $totais['vNf'],
            'T013_Observacao_1' => (string) $nota['obs'],
            'T013_Valor_Total_Base_ICMS' => (string) $totais['vBc'],
            'T013_Valor_Total_ICMS' => (string) $totais['vIcms'],
            'T013_Aliquota_ICMS' => (string) $nota['aliquota'],
            'T013_Valor_Total_Base_ICMS_Substituicao' => (string) $totais['vBcSt'],
            'T013_Valor_ICMS_Substituicao' => (string) $totais['vSt'],
            'T013_Valor_Total_Base_IPI' => (string) $nota['baseIpi'],
            'T013_Valor_Total_IPI' => (string) $totais['vIpi'],
            'T013_Flag_Frete' => self::FRETE[(string) $nota['modFrete']] ?? '',
            'T013_Valor_Frete' => (string) $totais['vFrete'],
            'T013_Nome_Transportadora' => $transportadora['nome'],
            'T013_D022_Id' => $transportadora['id'],
            'T013_Numero_Parcelas' => (string) count($nota['duplicatas']),
            'T013_Valor_Despesas_Acessorias' => (string) $totais['vOutro'],
            'T013_Valor_Seguro' => (string) $totais['vSeg'],
            'T013_Chave_Acesso_Nfe' => (string) $nota['chave'],
            'T013_Numero_Protocolo_Nfe' => (string) $nota['protocolo'],
            'T013_Data_Hora_Protocolo_Nfe' => (string) $nota['recibo'],
            'T013_Retorno_Nfe' => $nota['cStat'] . '-' . $nota['motivo'],
            'T013_Ambiente_Nfe' => (string) $nota['ambiente'],
            'T013_Valor_Total_PIS' => (string) $totais['vPis'],
            'T013_Valor_Total_COFINS' => (string) $totais['vCofins'],
            'T013_Peso_Liquido' => (string) $nota['pesoL'],
            'T013_Peso_Bruto' => (string) $nota['pesoB'],
            'T013_CNPJ_Fornecedor' => (string) $nota['emitente']['cnpj'],
            'T013_Arquivo_XML' => $xml,
            'T013_Serie' => (string) $nota['serie'],
            'T013_Flag_Finalidade_NFe' => (string) $nota['finalidade'],
            'T013_Flag_Rateio_Frete' => $contexto->configuracao('formaRateioFreteNotaRecebida'),
            'T013_Flag_Obrigatorio_OC' => $contexto->configuracao('obrigatorioOCNotaFiscalCompra'),
        );
    }

    /** @param array<string, mixed> $nota @return array<string, string> */
    private static function extensao(array $nota): array
    {
        $frete = (float) $nota['totais']['vFrete'];
        return array(
            'T013A_Flag_Destaca_Frete_SPED' => $frete > 0 ? 'S' : 'N',
        ) + $nota['extensao'];
    }

    /** @return array{id: string, nome: string} */
    private static function transportadora(?Conexao $banco, string $cnpj, string $nome): array
    {
        if ($banco === null || $cnpj === '') {
            return array('id' => '0', 'nome' => $nome);
        }
        $linhas = Nota::linhas($banco, 'SELECT D022_Id, D022_Nome_Empresa FROM D022 WHERE D022_Cnpj = ' . Literal::texto(self::cnpj($cnpj)));
        if ($linhas === array()) {
            return array('id' => '0', 'nome' => $nome);
        }
        return array('id' => (string) $linhas[0]['D022_Id'], 'nome' => (string) $linhas[0]['D022_Nome_Empresa']);
    }

    /** @return array<string, mixed>|string */
    private static function ler(string $xml): array|string
    {
        $antes = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $ok = $dom->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($antes);
        if (!$ok) {
            return self::INCOMPLETO;
        }
        $prot = $dom->getElementsByTagName('protNFe')->item(0) ?? $dom->getElementsByTagName('protNfe')->item(0);
        if ($prot === null) {
            return self::INCOMPLETO;
        }
        $protocolo = self::tag($prot, 'nProt');
        if ($protocolo === '') {
            return self::SEM_PROTOCOLO;
        }
        $dest = $dom->getElementsByTagName('dest')->item(0);
        $cnpjDest = $dest === null ? '' : self::tag($dest, 'CNPJ');
        if ($cnpjDest === '') {
            $cpf = $dest === null ? '' : self::tag($dest, 'CPF');
            if ($cpf !== '') {
                return 'Esta nota fiscal foi emitida para Pessoa Física. CPF: ' . $cpf;
            }
            return self::INCOMPLETO;
        }
        $ide = $dom->getElementsByTagName('ide')->item(0);
        $emit = $dom->getElementsByTagName('emit')->item(0);
        $ender = $dom->getElementsByTagName('enderEmit')->item(0);
        $totais = $dom->getElementsByTagName('ICMSTot')->item(0);
        if ($ide === null || $emit === null || $totais === null) {
            return self::INCOMPLETO;
        }
        $dhEmi = self::tag($ide, 'dhEmi');
        $dEmi = self::tag($ide, 'dEmi');
        $fuso = '';
        if ($dEmi === '' && $dhEmi !== '') {
            $fuso = substr($dhEmi, 19, 6);
            $dEmi = substr($dhEmi, 0, 19);
        }
        $inf = $dom->getElementsByTagName('infAdic')->item(0);
        $obs = '';
        if ($inf !== null) {
            $fisco = self::tag($inf, 'infAdFisco');
            $cpl = self::tag($inf, 'infCpl');
            $obs = $fisco . ($fisco !== '' && $cpl !== '' ? "\n\n" : '') . $cpl;
        }
        $vol = $dom->getElementsByTagName('vol')->item(0);
        $transp = $dom->getElementsByTagName('transp')->item(0);
        $itens = array();
        $baseIpi = 0.0;
        $aliquota = '';
        $cfop = '';
        foreach ($dom->getElementsByTagName('det') as $det) {
            $item = self::item($det);
            $itens[] = $item;
            $baseIpi += (float) $item['vBcIpi'];
            $aliquota = (string) $item['pIcms'];
            $cfop = (string) $item['cfop'];
        }
        $dups = array();
        foreach ($dom->getElementsByTagName('dup') as $dup) {
            $dups[] = array(
                'numero' => self::tag($dup, 'nDup'),
                'vencimento' => self::tag($dup, 'dVenc'),
                'valor' => self::tag($dup, 'vDup', '0'),
            );
        }
        $ipi = (float) self::tag($totais, 'vIPI', '0') + (float) self::tag($totais, 'vIPIDevol', '0');
        $ibs = $dom->getElementsByTagName('IBSCBSTot')->item(0);
        return array(
            'chave' => self::tag($prot, 'chNFe'),
            'protocolo' => $protocolo,
            'ambiente' => self::tag($prot, 'tpAmb'),
            'recibo' => self::tag($prot, 'dhRecbto'),
            'cStat' => self::tag($prot, 'cStat'),
            'motivo' => self::tag($prot, 'xMotivo'),
            'cnpjDest' => $cnpjDest,
            'numero' => self::tag($ide, 'nNF'),
            'serie' => self::tag($ide, 'serie'),
            'emissao' => $dEmi,
            'fuso' => $fuso,
            'finalidade' => self::tag($ide, 'finNFe'),
            'natureza' => self::tag($ide, 'natOp'),
            'cfop' => $cfop,
            'aliquota' => $aliquota,
            'baseIpi' => (string) $baseIpi,
            'obs' => $obs,
            'modFrete' => $transp === null ? '' : self::tag($transp, 'modFrete'),
            'transpNome' => $transp === null ? '' : self::tag($transp, 'xNome'),
            'transpCnpj' => $transp === null ? '' : self::tag($transp, 'CNPJ'),
            'pesoL' => $vol === null ? '' : self::tag($vol, 'pesoL'),
            'pesoB' => $vol === null ? '' : self::tag($vol, 'pesoB'),
            'emitente' => array(
                'cnpj' => self::tag($emit, 'CNPJ'),
                'cpf' => self::tag($emit, 'CPF'),
                'ie' => self::tag($emit, 'IE'),
                'nome' => self::tag($emit, 'xNome'),
                'fantasia' => self::tag($emit, 'xFant'),
                'logradouro' => $ender === null ? '' : self::tag($ender, 'xLgr'),
                'numero' => $ender === null ? '' : self::tag($ender, 'nro'),
                'bairro' => $ender === null ? '' : self::tag($ender, 'xBairro'),
                'municipio' => $ender === null ? '' : self::tag($ender, 'cMun'),
                'pais' => $ender === null ? '' : self::tag($ender, 'cPais'),
                'cep' => $ender === null ? '' : self::tag($ender, 'CEP'),
                'fone' => $ender === null ? '' : self::tag($ender, 'fone'),
            ),
            'totais' => array(
                'vNf' => self::tag($totais, 'vNF', '0'),
                'vProd' => self::tag($totais, 'vProd', '0'),
                'vDesc' => self::tag($totais, 'vDesc', '0'),
                'vBc' => self::tag($totais, 'vBC', '0'),
                'vIcms' => self::tag($totais, 'vICMS', '0'),
                'vBcSt' => self::tag($totais, 'vBCST', '0'),
                'vSt' => self::tag($totais, 'vST', '0'),
                'vIpi' => (string) $ipi,
                'vFrete' => self::tag($totais, 'vFrete', '0'),
                'vSeg' => self::tag($totais, 'vSeg', '0'),
                'vOutro' => self::tag($totais, 'vOutro', '0'),
                'vPis' => self::tag($totais, 'vPIS', '0'),
                'vCofins' => self::tag($totais, 'vCOFINS', '0'),
                'vFcp' => self::tag($totais, 'vFCP', '0'),
                'vFcpSt' => self::tag($totais, 'vFCPST', '0'),
                'vFcpRet' => self::tag($totais, 'vFCPSTRet', '0'),
                'vFcpDest' => self::tag($totais, 'vFCPUFDest', '0'),
            ),
            // EST004.php:559-610.
            'extensao' => array(
                'T013A_Valor_Total_ICMS_Mono_Retido' => self::tag($totais, 'vICMSMonoRet', '0'),
                'T013A_Valor_Total_Base_ICMS_Mono_Retido' => self::tag($totais, 'qBCMonoRet', '0'),
                'T013A_Valor_Total_Base_CBS_IBS' => self::tag($ibs, 'vBCIBSCBS', '0'),
                'T013A_Valor_Total_CBS' => self::tag(self::no($ibs, 'gCBS'), 'vCBS', '0'),
                'T013A_Valor_Total_IBS_Municipal' => self::tag(self::no($ibs, 'gIBSMun'), 'vIBSMun', '0'),
                'T013A_Valor_Total_IBS_UF' => self::tag(self::no($ibs, 'gIBSUF'), 'vIBSUF', '0'),
                'T013A_Valor_Total_IBS' => self::tag(self::no($ibs, 'gIBS'), 'vIBS', '0'),
                'T013A_Valor_Total_Diferimento_CBS' => self::tag(self::no($ibs, 'gCBS'), 'vDif', '0'),
                'T013A_Valor_Total_Diferimento_IBS_UF' => self::tag(self::no($ibs, 'gIBSUF'), 'vDif', '0'),
                'T013A_Valor_Total_Diferimento_IBS_Municipal' => self::tag(self::no($ibs, 'gIBSMun'), 'vDif', '0'),
                'T013A_Valor_Total_Reforma' => $ibs === null ? '0' : self::tag($dom->documentElement, 'vNFTot', '0'),
            ),
            'duplicatas' => $dups,
            'itens' => $itens,
        );
    }

    /** @return array<string, string|array<string, string>> */
    private static function item(\DOMElement $det): array
    {
        $prod = $det->getElementsByTagName('prod')->item(0);
        $icms = $det->getElementsByTagName('ICMS')->item(0);
        $ipi = $det->getElementsByTagName('IPI')->item(0);
        $pis = $det->getElementsByTagName('PIS')->item(0);
        $cofins = $det->getElementsByTagName('COFINS')->item(0);
        $devol = $det->getElementsByTagName('impostoDevol')->item(0);
        $cst = $icms === null ? '' : self::tag($icms, 'CST');
        $csosn = $icms === null ? '' : self::tag($icms, 'CSOSN');
        $vIpi = (float) ($ipi === null ? 0 : self::tag($ipi, 'vIPI', '0'));
        if ($devol !== null) {
            $vIpi += (float) self::tag($devol, 'vIPIDevol', '0');
        }
        $ean = trim($prod === null ? '' : self::tag($prod, 'cEAN'));
        $eanTrib = trim($prod === null ? '' : self::tag($prod, 'cEANTrib'));
        return array(
            'codigo' => $prod === null ? '' : self::tag($prod, 'cProd'),
            'descricao' => $prod === null ? '' : self::tag($prod, 'xProd'),
            'quantidade' => $prod === null ? '0' : self::tag($prod, 'qCom', '0'),
            'unitario' => $prod === null ? '0' : self::tag($prod, 'vUnCom', '0'),
            'total' => $prod === null ? '0' : self::tag($prod, 'vProd', '0'),
            'ncm' => $prod === null ? '' : self::tag($prod, 'NCM'),
            'unidade' => $prod === null ? '' : self::tag($prod, 'uCom'),
            'desconto' => $prod === null ? '0' : self::tag($prod, 'vDesc', '0'),
            'pedido' => $prod === null ? '' : self::tag($prod, 'xPed'),
            'itemPedido' => $prod === null ? '' : self::tag($prod, 'nItemPed'),
            'cfop' => $prod === null ? '' : self::tag($prod, 'CFOP'),
            'ean' => $ean === 'SEM GTIN' ? '' : $ean,
            'eanTrib' => $eanTrib === 'SEM GTIN' ? '' : $eanTrib,
            'fci' => $prod === null ? '' : self::tag($prod, 'nFCI'),
            'pIcms' => $icms === null ? '' : self::tag($icms, 'pICMS'),
            'pRedBc' => $icms === null ? '' : self::tag($icms, 'pRedBC'),
            'pRedBcSt' => $icms === null ? '' : self::tag($icms, 'pRedBCST'),
            'vBc' => $icms === null ? '' : self::tag($icms, 'vBC'),
            'vIcms' => $icms === null ? '' : self::tag($icms, 'vICMS'),
            'orig' => $icms === null ? '' : self::tag($icms, 'orig'),
            'vIcmsSt' => $icms === null ? '' : self::tag($icms, 'vICMSST'),
            'cst' => $csosn !== '' ? $csosn : $cst,
            'modBc' => $icms === null ? '' : self::tag($icms, 'modBC'),
            'modBcSt' => $icms === null ? '' : self::tag($icms, 'modBCST'),
            'pIcmsSt' => $icms === null ? '' : self::tag($icms, 'pICMSST'),
            'vBcSt' => $icms === null ? '' : self::tag($icms, 'vBCST'),
            'pMvaSt' => $icms === null ? '' : self::tag($icms, 'pMVAST'),
            'pIpi' => $ipi === null ? '' : self::tag($ipi, 'pIPI'),
            'vBcIpi' => $ipi === null ? '0' : self::tag($ipi, 'vBC', '0'),
            'vIpi' => (string) $vIpi,
            'cstIpi' => $ipi === null ? '' : self::tag($ipi, 'CST'),
            'cstPis' => $pis === null ? '' : self::tag($pis, 'CST'),
            'vBcPis' => $pis === null ? '' : self::tag($pis, 'vBC'),
            'pPis' => $pis === null ? '' : self::tag($pis, 'pPIS'),
            'vPis' => $pis === null ? '' : self::tag($pis, 'vPIS'),
            'cstCofins' => $cofins === null ? '' : self::tag($cofins, 'CST'),
            'vBcCofins' => $cofins === null ? '' : self::tag($cofins, 'vBC'),
            'pCofins' => $cofins === null ? '' : self::tag($cofins, 'pCOFINS'),
            'vCofins' => $cofins === null ? '' : self::tag($cofins, 'vCOFINS'),
            'fcp' => array(
                'T014_Valor_Base_FCP' => self::tag($icms, 'vBCFCP', '0'),
                'T014_Percentual_FCP' => self::tag($icms, 'pFCP', '0'),
                'T014_Valor_FCP' => self::tag($icms, 'vFCP', '0'),
                'T014_Valor_Base_FCP_ST' => self::tag($icms, 'vBCFCPST', '0'),
                'T014_Percentual_FCP_ST' => self::tag($icms, 'pFCPST', '0'),
                'T014_Valor_FCP_ST' => self::tag($icms, 'vFCPST', '0'),
                'T014_Valor_Base_FCP_Ret' => self::tag($icms, 'vBCFCPSTRet', '0'),
                'T014_Percentual_FCP_Ret' => self::tag($icms, 'pFCPSTRet', '0'),
                'T014_Valor_FCP_Ret' => self::tag($icms, 'vFCPSTRet', '0'),
                // O FCP do destino fica no ICMSUFDest, fora do ICMS onde o legado procura (EST004.php:1256).
                'T014_Valor_Base_FCP_Dest' => self::tag($det, 'vBCFCPUFDest', '0'),
                'T014_Percentual_FCP_Dest' => self::tag($det, 'pFCPUFDest', '0'),
                'T014_Valor_FCP_Dest' => self::tag($det, 'vFCPUFDest', '0'),
            ),
            'extensao' => array(
                'T014A_Valor_Base_ICMS_Mono_Retido' => self::tag($icms, 'qBCMonoRet', '0'),
                'T014A_Valor_ICMS_Mono_Retido' => self::tag($icms, 'vICMSMonoRet', '0'),
            ) + self::reforma($det),
        );
    }

    /**
     * A CBS e o IBS do item como o XML traz (EST004.php:1291-1376).
     *
     * @return array<string, string>
     */
    private static function reforma(\DOMElement $det): array
    {
        $ibscbs = self::no($det, 'IBSCBS');
        if ($ibscbs === null) {
            return array();
        }
        $valores = self::no($ibscbs, 'gIBSCBS');
        $campos = array(
            'T014A_Situacao_Tributaria_CBS_IBS' => self::tag($ibscbs, 'CST'),
            'T014A_Classificacao_Tributaria_CBS_IBS' => self::tag($ibscbs, 'cClassTrib'),
        );
        if ($valores === null) {
            return $campos;
        }
        $campos += array(
            'T014A_Valor_Base_CBS_IBS' => self::tag($valores, 'vBC', '0'),
            'T014A_Valor_IBS' => self::tag($valores, 'vIBS', '0'),
            'T014A_Valor_Total_Reforma' => self::tag($det, 'vItem', '0'),
        );
        $regular = self::no($valores, 'gTribRegular');
        if ($regular !== null) {
            $campos += array(
                'T014A_Situacao_Tributaria_CBS_IBS_Regular' => self::tag($regular, 'CSTReg'),
                'T014A_Classificacao_Tributaria_CBS_IBS_Regular' => self::tag($regular, 'cClassTribReg'),
            );
        }
        foreach (array('CBS' => array('gCBS', 'CBS'), 'IBS_UF' => array('gIBSUF', 'IBSUF'), 'IBS_Municipal' => array('gIBSMun', 'IBSMun')) as $nome => [$grupo, $tag]) {
            $no = self::no($valores, $grupo);
            $reducao = self::no($no, 'gRed');
            $diferimento = self::no($no, 'gDif');
            $aliquota = self::tag($no, 'p' . $tag, '0');
            $campos += array(
                'T014A_Aliquota_' . $nome => $aliquota,
                'T014A_Percentual_Reducao_' . $nome => self::tag($reducao, 'pRedAliq', '0'),
                'T014A_Aliquota_' . $nome . '_Efetiva' => $reducao === null ? $aliquota : self::tag($reducao, 'pAliqEfet', '0'),
                'T014A_Valor_' . $nome => self::tag($no, 'v' . $tag, '0'),
                'T014A_Percentual_Diferimento_' . $nome => self::tag($diferimento, 'pDif', '0'),
                'T014A_Valor_Diferimento_' . $nome => self::tag($diferimento, 'vDif', '0'),
                'T014A_Aliquota_' . $nome . '_Efetiva_Regular' => self::tag($regular, 'pAliqEfetReg' . $tag, '0'),
                'T014A_Valor_' . $nome . '_Regular' => self::tag($regular, 'vTribReg' . $tag, '0'),
            );
        }
        return $campos;
    }

    private static function no(?\DOMElement $pai, string $nome): ?\DOMElement
    {
        return $pai?->getElementsByTagName($nome)->item(0);
    }

    private static function tag(?\DOMNode $no, string $nome, string $padrao = ''): string
    {
        if (!$no instanceof \DOMElement) {
            return $padrao;
        }
        $tags = $no->getElementsByTagName($nome);
        $valor = $tags->length > 0 ? trim((string) $tags->item(0)?->textContent) : '';
        return $valor === '' ? $padrao : $valor;
    }

    /** @param array<string, string> $campos */
    private static function inserir(Conexao $banco, string $tabela, array $campos): string|false
    {
        $valores = array();
        foreach ($campos as $valor) {
            $valores[] = Literal::texto($valor);
        }
        return $banco->executar('INSERT INTO ' . $tabela . ' (' . implode(', ', array_keys($campos)) . ') VALUES (' . implode(', ', $valores) . ')');
    }

    /** @param array<string, string> $campos */
    private static function auditar(Contexto $contexto, string $acao, string $tabela, string $id, array $campos): void
    {
        $alterados = array();
        foreach ($campos as $coluna => $valor) {
            $alterados[$coluna] = array(null, $valor);
        }
        $sql = Auditoria::sql($acao, $tabela, $id, $alterados, 'INSERT INTO ' . $tabela, $contexto->usuario, $contexto->ip);
        if ($sql !== '') {
            $contexto->banco?->executar($sql);
        }
    }

    private static function cnpj(string $digitos): string
    {
        $d = preg_replace('/\D/', '', $digitos) ?? '';
        if (strlen($d) !== 14) {
            return $digitos;
        }
        return substr($d, 0, 2) . '.' . substr($d, 2, 3) . '.' . substr($d, 5, 3) . '/' . substr($d, 8, 4) . '-' . substr($d, 12, 2);
    }

    private static function cpf(string $digitos): string
    {
        $d = preg_replace('/\D/', '', $digitos) ?? '';
        if (strlen($d) !== 11) {
            return $digitos;
        }
        return substr($d, 0, 3) . '.' . substr($d, 3, 3) . '.' . substr($d, 6, 3) . '-' . substr($d, 9, 2);
    }

    private static function prazo(string $emissao, string $vencimento): int
    {
        $de = strtotime(substr($emissao, 0, 10));
        $ate = strtotime($vencimento);
        if ($de === false || $ate === false) {
            return 0;
        }
        return (int) floor(($ate - $de) / 86400);
    }

    /** @return array{ok: false, geral: string} */
    private static function erro(string $mensagem): array
    {
        return array('ok' => false, 'geral' => $mensagem);
    }
}
