<?php

namespace Fx\Prog\Imp\Di;

use DomainException;
use Fx\Dominio\Comex\ProdutoDaImportacao;
use Fx\Dominio\Comex\XmlDaDi;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Arquivo;
use Fx\Framework\Formulario\Auditoria;
use Fx\Prog\Fin\Pagar\Cadastro as TituloAPagar;
use Fx\Prog\Imp\Diprodutos\Itens;

/**
 * O XML da D.I. (ImportarXML, IMP003.php:2609-3135): preenche o cabeçalho, traz os itens, confirma as despesas do modelo 2
 * e gera os títulos a pagar que a C031 manda. A D.I. sem itens recebe os do XML, sem produto; a que já tem guarda os do
 * XML para vincular (T310).
 *
 * Diferenças: recusa a D.I. com nota ou no estoque; o repetido se procura nas D.I., e não no arquivo em disco, que
 * prendia o XML de uma D.I. excluída; o grupo do título é o da conta e o nome, o do cadastro do fornecedor; o título sem conta, fornecedor ou portador recusa a importação; a cotação da
 * despesa fica como está (o Hardness gravava ali o valor em moeda); o .zip, que lá não funcionava, não entra.
 */
final class ImportarXml
{
    public const FALHA = 'Não foi possível importar o XML. Nada foi gravado.';
    public const SEM_XML = 'A D.I. não tem XML importado.';
    public const SEM_ARQUIVO = 'O arquivo do XML não está mais no servidor.';
    public const JA_IMPORTADO = 'O XML desta D.I. já foi importado.';

    /** O imposto do XmlDaDi => o nome dele nas chaves da C031. */
    private const NA_C031 = array('SISCOMEX' => 'Siscomex', 'IPI' => 'IPI', 'COFINS' => 'Cofins', 'PIS' => 'PIS', 'Imposto_Importacao' => 'II');

    /** @return list<array<string, mixed>> */
    public static function comandos(Contexto $contexto, string $di): array
    {
        $temXml = (int) (self::guardado($contexto, $di)['TemXml'] ?? 0) === 1;
        $motivo = $temXml ? self::JA_IMPORTADO : Regras::fechada($contexto, $di, 'O XML não pode ser importado');
        return array(
            array(
                'nome' => 'importarXml', 'rotulo' => 'Importar XML',
                'descricao' => 'O XML da D.I. registrada no Siscomex. O número, as datas, os pesos, os valores e a cotação da ficha passam a ser os do arquivo. Cada D.I. recebe o XML uma vez só: sem os itens agora, eles não entram depois.',
                'campos' => array(
                    array('id' => 'xml', 'rotulo' => 'Arquivo', 'tipo' => 'arquivo', 'extensoes' => array('xml'), 'obrigatorio' => true),
                    array('id' => 'itens', 'rotulo' => 'Importar os itens', 'tipo' => 'escolha', 'opcoes' => array('S' => 'Sim', 'N' => 'Não'), 'valor' => 'S'),
                ),
            ) + ($motivo === null ? array() : array('motivo' => $motivo)),
            array('nome' => 'baixarXml', 'rotulo' => 'Baixar XML', 'arquivo' => true) + ($temXml ? array() : array('motivo' => self::SEM_XML)),
        );
    }

    public static function receber(Contexto $contexto, string $di, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !(new Regras())->pertence($contexto, $di)) {
            return self::recusa(Regras::SEM_DI);
        }
        $origem = (string) ($dados['xml']['origem'] ?? '');
        $conteudo = is_file($origem) ? (string) file_get_contents($origem) : '';
        $xml = XmlDaDi::ler($conteudo);
        if (is_string($xml)) {
            return self::recusa($xml);
        }
        if (!$banco->iniciar()) {
            return self::recusa(self::FALHA);
        }
        try {
            // Um XML por vez na empresa: o mesmo arquivo em duas D.I. geraria os títulos em dobro.
            if ($banco->consultar('SELECT C004_Id FROM C004 WHERE C004_Id = ? FOR UPDATE', array($contexto->empresa)) === false) {
                throw new DomainException(self::FALHA);
            }
            $alvo = self::conferir($contexto, $banco, $di, $xml);
            $titulos = self::titulos($contexto, $banco, $xml['pagamentos']);
            $itens = ($dados['itens'] ?? 'S') === 'N' ? array() : self::itens($banco, $xml['itens']);
            $icms = $itens === array() ? array() : ProdutoDaImportacao::icms($contexto, 'T055', 'T075', $di);
            foreach ($itens as $item) {
                (int) $alvo['Itens'] > 0 ? self::paraVincular($banco, $di, $item) : self::incluir($banco, $di, $item, $icms);
            }
            $gravados = array(array('U', 'T075', $di));
            foreach ($titulos as $titulo) {
                $id = self::executar($banco, 'INSERT INTO T015 (' . implode(', ', array_keys($titulo)) . ', T015_T075_Id, T015_Numero_Duplicata, T015_Numero_Documento, T015_D032_Id, T015_Data_Emissao, T015_Data_Lancamento, T015_Hora_Lancamento)'
                    . ' VALUES (' . implode(', ', array_fill(0, count($titulo) + 3, '?')) . ', (SELECT D014_D032_Id FROM D014 WHERE D014_Id = ?), CURDATE(), CURDATE(), CURTIME())', array(...array_values($titulo), $di, 'DI ' . $xml['numero'], 'DI ' . $xml['numero'], $titulo['T015_D014_Id']));
                $gravados[] = array('I', 'T015', $id);
                if (!TituloAPagar::rotinas($banco, $id)) {
                    throw new DomainException(self::FALHA);
                }
            }
            // shortcut: a coluna é TEXT (64 KB) e o Hardness só olha se está vazia; o arquivo inteiro fica no disco.
            $cabecalho = $xml['cabecalho'] + array('T075_Arquivo_XML' => mb_strcut(self::latino($conteudo), 0, 65000));
            self::executar($banco, 'UPDATE T075 SET ' . implode(' = ?, ', array_keys($cabecalho)) . ' = ? WHERE T075_Id = ?', array(...array_values($cabecalho), $di));
            if ((string) $alvo['T075_Modelo_Calculos'] === '2') {
                foreach ($xml['despesas'] as $tipo => $valor) {
                    self::executar($banco, 'UPDATE T168 SET T168_Valor_Confirmado = ? WHERE T168_T075_Id = ? AND T168_Tipo_Despesa = ?', array($valor, $di, $tipo));
                }
            }
            if ($contexto->dados === '' || !Arquivo::guardar($origem, self::caminho($contexto, $xml['numero'])) || !$banco->confirmar()) {
                throw new DomainException(self::FALHA);
            }
        } catch (DomainException $recusa) {
            $banco->desfazer();
            return self::recusa($recusa->getMessage());
        }
        foreach ($gravados as [$acao, $tabela, $id]) {
            $auditoria = Auditoria::sql($acao, $tabela, $id, array(), 'importar o XML da D.I. ' . $xml['numero'], $contexto->usuario, $contexto->ip);
            if ($auditoria !== '') {
                $banco->executar($auditoria);
            }
        }
        $calculado = Calculo::gravar($contexto, $di, true);
        return array('ok' => true, 'chave' => $di, 'mensagem' => self::resumo($itens, (int) $alvo['Itens'] > 0, count($titulos)) . ' ' . ($calculado['mensagem'] ?? 'Falta calcular: ' . ($calculado['geral'] ?? '')));
    }

    /** O arquivo como veio do Siscomex (grid_func-ajax.php:137-157). */
    public static function baixar(Contexto $contexto, string $di): array
    {
        $guardado = self::guardado($contexto, $di);
        if ((int) ($guardado['TemXml'] ?? 0) !== 1) {
            return self::recusa(self::SEM_XML);
        }
        $numero = self::digitos((string) $guardado['T075_Numero_DI']);
        $caminho = self::caminho($contexto, $numero);
        $conteudo = $numero !== '' && $contexto->dados !== '' && is_file($caminho) ? file_get_contents($caminho) : false;
        return $conteudo === false
            ? self::recusa(self::SEM_ARQUIVO)
            : array('ok' => true, 'chave' => $di, 'arquivo' => array('nome' => $numero . '.xml', 'tipo' => 'application/xml', 'conteudo' => $conteudo));
    }

    private static function guardado(Contexto $contexto, string $di): ?array
    {
        $linhas = $contexto->banco?->consultar("SELECT 'fx_di_xml_arquivo' AS fx_origem, T075_Numero_DI, IFNULL(T075_Arquivo_XML, '') != '' AS TemXml FROM T075 WHERE T075_Id = ? AND T075_C004_Id = ?", array($di, $contexto->empresa));
        return is_array($linhas) ? ($linhas[0] ?? null) : null;
    }

    /** A D.I., travada, se ela pode receber este XML. */
    private static function conferir(Contexto $contexto, Conexao $banco, string $di, array $xml): array
    {
        $linhas = $banco->consultar(
            "SELECT 'fx_di_xml_alvo' AS fx_origem, T075_Numero_DI, T075_Modelo_Calculos, IFNULL(T075_Arquivo_XML, '') != '' AS TemXml, (SELECT C004_Cnpj FROM C004 WHERE C004_Id = T075_C004_Id) AS C004_Cnpj,"
            . ' (SELECT COUNT(*) FROM T055 WHERE T055_T075_Id = T075_Id) AS Itens,'
            . " (SELECT MIN(O.T075_Id) FROM T075 AS O WHERE O.T075_Id != ? AND IFNULL(O.T075_Arquivo_XML, '') != '' AND REPLACE(REPLACE(O.T075_Numero_DI, '/', ''), '-', '') = ?) AS Repetida"
            . ' FROM T075 WHERE T075_Id = ? AND T075_C004_Id = ? FOR UPDATE',
            array($di, $xml['numero'], $di, $contexto->empresa)
        );
        $alvo = is_array($linhas) ? ($linhas[0] ?? null) : null;
        $fechada = Regras::fechada($contexto, $di, 'O XML não pode ser importado');
        $numero = self::digitos((string) ($alvo['T075_Numero_DI'] ?? ''));
        $motivo = match (true) {
            $alvo === null => self::FALHA,
            $fechada !== null => $fechada,
            (int) $alvo['TemXml'] === 1 => self::JA_IMPORTADO,
            (int) $alvo['Repetida'] > 0 => 'Este XML já foi importado na D.I. ' . $alvo['Repetida'] . '.',
            self::digitos((string) $alvo['C004_Cnpj']) !== $xml['cnpj'] => 'O importador do XML é o CNPJ ' . XmlDaDi::cnpj($xml['cnpj']) . '; o da empresa é ' . $alvo['C004_Cnpj'] . '.',
            $numero !== '' && $numero !== $xml['numero'] => 'O XML é da D.I. ' . $xml['cabecalho']['T075_Numero_DI'] . '; esta ficha é da ' . $alvo['T075_Numero_DI'] . '.',
            default => null,
        };
        if ($motivo !== null || $alvo === null) {
            throw new DomainException($motivo ?? self::FALHA);
        }
        return $alvo;
    }

    /**
     * Os títulos dos impostos que a C031 manda lançar (IMP003.php:2905-3021).
     *
     * @return list<array<string, mixed>> coluna da T015 => valor
     */
    private static function titulos(Contexto $contexto, Conexao $banco, array $pagamentos): array
    {
        $titulos = array();
        foreach ($pagamentos as $pagamento) {
            $imposto = self::NA_C031[$pagamento['imposto']];
            if ($contexto->configuracao('geraContaPagar' . $imposto . 'AoImportarXml') !== 'S') {
                continue;
            }
            $conta = $contexto->configuracao('contaXmlContasPagar' . $imposto);
            $fornecedor = $contexto->configuracao('fornecedorXmlContasPagar');
            $portador = $contexto->configuracao('portardorXmlContasPagar');
            $cadastro = $banco->consultar("SELECT 'fx_di_xml_fornecedor' AS fx_origem, D024_Nome_Empresa FROM D024 WHERE D024_Id = ?", array($fornecedor));
            $falta = array_keys(array_filter(array(
                'a conta do ' . $imposto => (int) $conta <= 0,
                'o fornecedor' => (int) $fornecedor <= 0 || !is_array($cadastro) || !isset($cadastro[0]),
                'o portador' => (int) $portador <= 0,
            )));
            if ($falta !== array()) {
                throw new DomainException('A importação do XML gera o título a pagar do ' . $imposto . ', mas falta configurar ' . implode(', ', $falta) . ' em Configurações > Opções > Comex > contas a pagar.');
            }
            if ($pagamento['data'] === null) {
                throw new DomainException('O pagamento do ' . $imposto . ' no XML está sem a data.');
            }
            $titulos[] = array(
                'T015_D024_Id' => $fornecedor, 'T015_C004_Id' => $contexto->empresa, 'T015_D014_Id' => $conta, 'T015_D031_Id' => $portador,
                'T015_D073_Id' => (int) $contexto->configuracao('centroCustosXmlContasPagar') ?: null, 'T015_Nome_Cliente' => mb_substr((string) $cadastro[0]['D024_Nome_Empresa'], 0, 100),
                'T015_Data_Vencimento' => $pagamento['data'], 'T015_Data_Vencimento_Original' => $pagamento['data'], 'T015_Valor_Duplicata' => $pagamento['valor'], 'T015_Valor_Original' => $pagamento['valor'],
                'T015_Valor_Total' => $pagamento['valor'], 'T015_Numero_Parcela' => 1, 'T015_Total_Parcelas' => 1, 'T015_Codigo_Barras' => '',
                'T015_Observacao' => 'LANÇADO AO IMPORTAR O XML DA D.I., CÓDIGO DA RECEITA ' . array_search($pagamento['imposto'], XmlDaDi::RECEITAS, true),
            );
        }
        return $titulos;
    }

    /** Os itens do XML com o id da NCM do cadastro. A que não existe fica em branco, e a nota a cobra. */
    private static function itens(Conexao $banco, array $itens): array
    {
        $ncms = array();
        foreach ($itens as $i => $item) {
            $ncms[$item['ncm']] ??= Itens::ncm($banco, $item['ncm']) ?? 0;
            $itens[$i]['D005_Id'] = $ncms[$item['ncm']] ?: null;
        }
        return $itens;
    }

    /** O item sem produto, com a descrição do XML guardada para quando desassociar (IMP003.php:2748-2838). */
    private static function incluir(Conexao $banco, string $di, array $item, array $icms): void
    {
        unset($item['ncm']);
        $item['Descricao_Produto'] = mb_substr(self::latino($item['Descricao_Produto']), 0, 200);
        $campos = $icms;
        foreach ($item as $campo => $valor) {
            $campos['T055_' . $campo] = $valor;
        }
        $id = Itens::incluir($banco, array('T055_T075_Id' => $di, 'T055_D009_Id' => 0, 'T055_Codigo_Produto' => '') + $campos);
        if ($id === null) {
            throw new DomainException(self::FALHA);
        }
        self::executar($banco, "INSERT INTO T055A (T055A_T055_Id, T055A_Descricao_Produto_Fornecedor, T055A_Flag_Item_Importado_XML) VALUES (?, ?, 'S')", array($id, $item['Descricao_Produto']));
    }

    private static function paraVincular(Conexao $banco, string $di, array $item): void
    {
        $item = array('T075_Id' => $di, 'Classificacao_Fiscal' => $item['ncm'], 'Descricao_Produto' => self::latino($item['Descricao_Produto'])) + $item;
        unset($item['ncm'], $item['D005_Id']);
        self::executar($banco, 'INSERT INTO T310 (T310_' . implode(', T310_', array_keys($item)) . ') VALUES (' . implode(', ', array_fill(0, count($item), '?')) . ')', array_values($item));
    }

    private static function resumo(array $itens, bool $vincular, int $titulos): string
    {
        $quantos = count($itens) . (count($itens) === 1 ? ' item' : ' itens');
        $semNcm = array_unique(array_column(array_filter($itens, static fn (array $i): bool => $i['D005_Id'] === null), 'ncm'));
        return 'XML importado' . match (true) {
            $itens === array() => ', sem os itens.',
            $vincular => ': ' . $quantos . ' para vincular aos da D.I.',
            default => ': ' . $quantos . ', ' . count($itens) . ' sem produto. Associe cada um antes da nota.' . ($semNcm === array() ? '' : ' NCM que não está no cadastro: ' . implode(', ', $semNcm) . '.'),
        } . ($titulos === 0 ? '' : ' Títulos a pagar gerados: ' . $titulos . '.');
    }

    private static function executar(Conexao $banco, string $sql, array $valores): string
    {
        $id = $banco->executar($sql, $valores);
        if ($id === false) {
            throw new DomainException(self::FALHA);
        }
        return (string) $id;
    }

    /** As colunas são latin1: o caractere que não cabe vira "?", em vez de o banco recusar. */
    private static function latino(string $texto): string
    {
        $windows = mb_check_encoding($texto, 'UTF-8') ? mb_convert_encoding($texto, 'Windows-1252', 'UTF-8') : $texto;
        return mb_convert_encoding($windows, 'UTF-8', 'Windows-1252');
    }

    private static function digitos(string $texto): string
    {
        return (string) preg_replace('/\D/', '', $texto);
    }

    private static function caminho(Contexto $contexto, string $numero): string
    {
        return rtrim($contexto->dados, "/\\") . '/di/xml/recebido/' . $numero . '.xml';
    }

    /** @return array{ok: false, geral: string} */
    private static function recusa(string $texto): array
    {
        return array('ok' => false, 'geral' => $texto);
    }
}
