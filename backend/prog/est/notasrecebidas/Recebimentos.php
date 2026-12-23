<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Literal;

/**
 * Receber uma nota de outra empresa (est004GridNotasFiscaisReceber, grid.php:325, e receberNota,
 * EST004.php:1826) e importar o XML já gravado de um e-mail (etc006 form_func-ajax.php:42).
 */
final class Recebimentos
{
    /** EST004.php:1879. */
    public const SEM_MATRIZ = 'Não foi definido o ID da matriz, favor verificar o _GLOBAL.php';

    /** EST004.php:1877. */
    public const MATRIZ_SEM_FORNECEDOR = 'A matriz não possui cliente/fornecedor associado, favor verificar';

    /** EST004.php:1895. */
    public const SEM_CFOP = 'Nenhuma CFOP relacionada no arquivo de configuração, verifique';

    public const JA_RECEBIDA = 'Esta nota já foi recebida nesta empresa.';
    public const PRODUTO_AUSENTE = 'Há produto da nota de origem sem cadastro nesta empresa. Nada foi gravado.';
    public const SEM_ORIGEM = 'Nota de origem não encontrada.';
    public const SEM_EMAIL = 'E-mail sem XML gravado.';

    /** A grade dos últimos 90 dias, de outra empresa, emitida e ainda sem T013 (grid.php:347-357). */
    public static function internos(Contexto $contexto): Definicao
    {
        $empresa = $contexto->empresa;
        return Construtor::de('T007')
            ->juntar('LEFT JOIN D024 ON D024_Id=T007_D024_Id')
            ->juntar('LEFT JOIN D006 ON D006_Id=T007_D006_Id')
            ->juntar('LEFT JOIN C004 ON C004_Id=T007_C004_Id')
            ->onde('T007_D024_Id = (SELECT C004_D024_Id FROM C004 WHERE C004_Id = ' . $empresa . ')')
            ->onde('T007_Data_Emissao >= DATE(DATE_ADD(NOW(), INTERVAL -90 DAY))')
            ->onde("T007_Flag_Emitida_Recebida != 'R'")
            ->onde('T007_C004_Id != ' . $empresa)
            ->onde("T007_Flag_Cancelada != 'S'")
            ->onde("D006_Flag_Entrada_Saida = 'S'")
            ->onde('T007_Numero_Nota_Fiscal NOT IN (SELECT T013_Numero_Nota_Fiscal FROM T013 WHERE T013_Numero_Nota_Fiscal = T007_Numero_Nota_Fiscal AND T013_D024_Id = C004_D024_Id AND T013_C004_Id = ' . $empresa . ')')
            ->coluna('T007_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T007_Data_Emissao', 'Emissão', array('tipo' => 'data'))
            ->coluna('T007_Numero_Nota_Fiscal', 'Número', array('tipo' => 'numero'))
            ->coluna('C004_Nome_Abreviado', 'Origem')
            ->coluna('D024_Nome_Empresa', 'Destino')
            ->coluna('D006_Codigo_CFOP', 'CFOP')
            ->coluna('T007_Valor_Total', 'Total', array('tipo' => 'numero', 'colunaCasasDecimais' => '2'))
            ->filtro('T007_Numero_Nota_Fiscal', 'Número', 'numero')
            ->filtro('C004_Nome_Abreviado', 'Origem')
            ->filtro('T007_Data_Emissao', 'Emissão', 'data')
            ->definicao();
    }

    /** etc006Xml (etc006/grid.php:292). No fornecedor, o D024 entra pelo vínculo da filha. */
    public static function emails(Contexto $contexto): Definicao
    {
        return Construtor::de('T139')
            ->juntar('LEFT JOIN D024 ON D024_Id=T139_D024_Id')
            ->onde("T139_Pasta = 'E'")
            ->onde("T139_Flag_Tem_Xml = 'S'")
            ->ordenar('T139_Id DESC')
            ->coluna('T139_Id', 'ID', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T139_De', 'De')
            ->coluna('T139_Titulo', 'Título', array('titulo' => true))
            ->coluna('D024_Nome_Fantasia', 'Fornecedor')
            ->coluna('T139_Data_Hora', 'Data/Hora')
            ->definicao();
    }

    /**
     * @return array{ok: bool, chave?: string, geral?: string}
     */
    public static function receber(Contexto $contexto, string $origem): array
    {
        if ($contexto->banco === null || !ctype_digit($origem)) {
            return array('ok' => false, 'geral' => self::SEM_ORIGEM);
        }
        $banco = $contexto->banco;
        // As condições da grade (grid.php:347-357): a origem é desta empresa e ainda não entrou.
        $linhas = Nota::linhas($banco, "SELECT 'fx_receber' AS fx_origem, T007.* FROM T007 WHERE T007_Id = " . $origem
            . ' AND T007_C004_Id != ' . $contexto->empresa . " AND T007_Flag_Cancelada != 'S'"
            . ' AND T007_D024_Id = (SELECT C004_D024_Id FROM C004 WHERE C004_Id = ' . $contexto->empresa . ')');
        $nota = $linhas[0] ?? null;
        if ($nota === null) {
            return array('ok' => false, 'geral' => self::SEM_ORIGEM);
        }
        $cfop = self::destinoDaCfop($contexto->configuracao('faturamentoMultiEmpresaCFOP'), (string) ($nota['T007_D006_Id'] ?? ''));
        if ((string) ($nota['T007_Flag_ACP'] ?? '') === '6') {
            $anoMes = substr((string) ($nota['T007_Data_Emissao'] ?? ''), 0, 7);
            $protocolo = (string) ($nota['T007_Numero_Protocolo_Nfe'] ?? '');
            $caminho = rtrim($contexto->dados, "/\\") . '/nfe/xml/autorizado/' . $anoMes . '/' . $protocolo . '.xml';
            return Importar::interna($contexto, array('nome' => $protocolo . '.xml', 'origem' => $caminho), $cfop);
        }
        $matriz = (int) $contexto->configuracao('faturamentoMultiEmpresaIdMatriz');
        if ($matriz <= 0) {
            return array('ok' => false, 'geral' => self::SEM_MATRIZ);
        }
        $fornecedor = Nota::linhas($banco, "SELECT 'fx_matriz' AS fx_origem, C004_D024_Id FROM C004 WHERE C004_Id = " . $matriz);
        $fornecedorId = (string) ($fornecedor[0]['C004_D024_Id'] ?? '0');
        if ((int) $fornecedorId <= 0) {
            return array('ok' => false, 'geral' => self::MATRIZ_SEM_FORNECEDOR);
        }
        if ((int) $cfop <= 0) {
            return array('ok' => false, 'geral' => self::SEM_CFOP);
        }
        $repetida = Nota::linhas($banco, "SELECT 'fx_receber_ja' AS fx_origem, T013_Id FROM T013 WHERE T013_Numero_Nota_Fiscal = "
            . Literal::texto((string) ($nota['T007_Numero_Nota_Fiscal'] ?? '')) . ' AND T013_D024_Id = ' . $fornecedorId . ' AND T013_C004_Id = ' . $contexto->empresa);
        if ($repetida !== array()) {
            return array('ok' => false, 'geral' => self::JA_RECEBIDA);
        }
        $destino = Nota::linhas($banco, "SELECT 'fx_receber_cfop' AS fx_origem, D006_Flag_Somar_IPI_Base_ICMS FROM D006 WHERE D006_Id = " . (int) $cfop);
        if ($destino === array()) {
            return array('ok' => false, 'geral' => self::SEM_CFOP);
        }
        // O produto da origem trocado pelo mesmo D049 nesta empresa (EST004.php:1986-1990).
        $itens = Nota::linhas($banco, "SELECT 'fx_receber_itens' AS fx_origem, T008_Quantidade, T008_Valor_Preco_Sem_Desconto_Unitario,"
            . ' T008_Valor_Total_Preco_Sem_Desconto, T008_Aliquota_ICMS, T008_Aliquota_IPI, T008_Valor_ICMS, T008_Valor_IPI, d.D009_Id,'
            . ' D001_D037_Id, D001_Codigo_Produto, D001_Descricao_Produto, D049_Codigo_Produto_Fornecedor, D049_Origem_Mercadoria, D005_Classificacao_Fiscal'
            . ' FROM T008 LEFT JOIN D009 AS o ON o.D009_Id = T008_D009_Id'
            . ' LEFT JOIN D009 AS d ON d.D009_Id = (SELECT MIN(x.D009_Id) FROM D009 AS x WHERE x.D009_D049_Id = o.D009_D049_Id AND x.D009_C004_Id = ' . $contexto->empresa . ')'
            . ' LEFT JOIN D049 ON D049_Id = d.D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D005 ON D005_Id = D009_D005_Id(d.D009_Id) WHERE T008_T007_Id = ' . $origem . ' ORDER BY T008_Id');
        foreach ($itens as $item) {
            if ((int) ($item['D009_Id'] ?? 0) <= 0) {
                return array('ok' => false, 'geral' => self::PRODUTO_AUSENTE);
            }
        }
        $campos = self::cabecalho($nota) + array(
            'T013_D024_Id' => $fornecedorId,
            'T013_D006_Id' => $cfop,
            'T013_C004_Id' => (string) $contexto->empresa,
            'T013_Flag_Calcular_ICMS_IPI' => (string) ($destino[0]['D006_Flag_Somar_IPI_Base_ICMS'] ?? ''),
        );
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => Nota::FALHA);
        }
        $id = self::inserir($banco, 'T013', $campos);
        $gravados = array(array('T013', $id));
        foreach ($id === false ? array() : $itens as $item) {
            $itemId = self::inserir($banco, 'T014', array(
                'T014_T013_Id' => $id,
                'T014_D009_Id' => (string) $item['D009_Id'],
                'T014_D006_Id' => $cfop,
                'T014_D037_Id' => (string) ($item['D001_D037_Id'] ?? '0'),
                'T014_C004_Id' => (string) $contexto->empresa,
                'T014_Codigo_Produto' => (string) ($item['D001_Codigo_Produto'] ?? ''),
                'T014_Codigo_Produto_Fornecedor' => (string) ($item['D049_Codigo_Produto_Fornecedor'] ?? ''),
                'T014_Descricao_Produto' => (string) ($item['D001_Descricao_Produto'] ?? ''),
                'T014_Classificacao_Fiscal' => (string) ($item['D005_Classificacao_Fiscal'] ?? ''),
                'T014_Flag_Origem_Produto' => (string) ($item['D049_Origem_Mercadoria'] ?? ''),
                'T014_Quantidade' => (string) ($item['T008_Quantidade'] ?? '0'),
                'T014_Valor_Custo_Unitario' => (string) ($item['T008_Valor_Preco_Sem_Desconto_Unitario'] ?? '0'),
                'T014_Valor_Total_Custo' => (string) ($item['T008_Valor_Total_Preco_Sem_Desconto'] ?? '0'),
                'T014_Aliquota_ICMS' => (string) ($item['T008_Aliquota_ICMS'] ?? '0'),
                'T014_Aliquota_IPI' => (string) ($item['T008_Aliquota_IPI'] ?? '0'),
                'T014_Valor_ICMS' => (string) ($item['T008_Valor_ICMS'] ?? '0'),
                'T014_Valor_IPI' => (string) ($item['T008_Valor_IPI'] ?? '0'),
            ));
            $gravados[] = array('T014', $itemId);
            if ($itemId === false) {
                break;
            }
        }
        if (in_array(false, array_column($gravados, 1), true) || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => Nota::FALHA);
        }
        foreach ($gravados as [$tabela, $gravado]) {
            $registro = Auditoria::sql('I', $tabela, (string) $gravado, array(), 'receber nota ' . $origem, $contexto->usuario, $contexto->ip);
            if ($registro !== '') {
                $banco->executar($registro);
            }
        }
        return array('ok' => true, 'chave' => (string) $id);
    }

    /**
     * Os campos que receberNota copia da T007 e os fixos (EST004.php:1903-1964). Nulo na origem fica no padrão da coluna.
     *
     * @param array<string, mixed> $nota
     * @return array<string, string>
     */
    private static function cabecalho(array $nota): array
    {
        $copia = array(
            'T013_Valor_Desconto_Produtos' => 'T007_Valor_Desconto',
            'T013_Valor_Total_Base_ICMS_Substituicao' => 'T007_Valor_Base_ICMS_Substituicao',
            'T013_Valor_ICMS_Substituicao' => 'T007_Valor_ICMS_Substituicao_Retencao',
        );
        foreach (array(
            'Numero_Nota_Fiscal', 'Data_Emissao', 'Valor_Total_Produtos', 'Valor_Total', 'Valor_Desconto', 'Valor_Total_Base_ICMS',
            'Valor_Total_Base_ICMS_Diferido', 'Valor_Total_ICMS', 'Aliquota_ICMS', 'Valor_Total_IPI', 'Numero_Conhecimento', 'Flag_Frete',
            'D022_Id', 'Tipo_Transporte', 'Valor_Frete', 'Mao_Obra_1', 'Mao_Obra_2', 'Valor_Mao_Obra', 'Aliquota_ISS', 'Valor_ISS',
            'Numero_Parcelas', 'Numero_Dias', 'Valor_Despesas_Acessorias', 'Valor_Seguro', 'Codigo_CFOP', 'Numero_Controle',
            'Valor_Total_Base_IPI', 'Nome_Transportadora', 'Valor_Dolar', 'C008_Id',
        ) as $campo) {
            $copia['T013_' . $campo] = 'T007_' . $campo;
        }
        $campos = array();
        foreach ($copia as $destino => $origem) {
            if (isset($nota[$origem])) {
                $campos[$destino] = (string) $nota[$origem];
            }
        }
        return $campos + array(
            'T013_Tipo' => '1',
            'T013_Data_Entrada' => date('Y-m-d'),
            'T013_Observacao_1' => 'Nota entrada automaticamente (matriz->filial)',
            'T013_Flag_Arredondar_Valor_IPI' => 'S',
            'T013_Flag_Calcular_ICMS_Frete' => 'N',
            'T013_Flag_Calcular_IPI_Frete' => 'N',
            'T013_Flag_Validacoes' => 'N',
            'T013_Flag_Calcular' => 'N',
            'T013_Flag_Calcular_ICMS_Despesas_Acessorias' => 'S',
            'T013_Flag_Calcular_IPI_Despesas_Acessorias' => 'S',
            'T013_Flag_Calcular_ICMS_Seguro' => 'S',
            'T013_Flag_Calcular_IPI_Seguro' => 'S',
            'T013_Casas_Decimais_Valor_ICMS' => '2',
        );
    }

    /**
     * faturamentoMultiEmpresaCFOP: a lista de regras destino/origem do _GLOBAL.php:138 ou o par
     * (entrada, saída) que a C031 traz (atualizacaoBase-globais-lista.php:281). O texto é PHP e não é executado.
     */
    private static function destinoDaCfop(string $mapa, string $origem): string
    {
        preg_match_all('/array\(([^()]*)\)|\[([^\[\]]*)\]/', $mapa, $regras, PREG_SET_ORDER);
        foreach ($regras as $regra) {
            $corpo = $regra[2] ?? $regra[1];
            $par = array();
            foreach (array('destino', 'origem') as $chave) {
                if (preg_match('/[\'"]' . $chave . '[\'"]\s*=>\s*[\'"]?(\d+)/', $corpo, $achado) === 1) {
                    $par[] = $achado[1];
                }
            }
            if ($par === array() && preg_match('/^\s*[\'"]?(\d+)[\'"]?\s*,\s*[\'"]?(\d+)[\'"]?\s*,?\s*$/', $corpo, $achado) === 1) {
                $par = array($achado[1], $achado[2]);
            }
            if (count($par) === 2 && $par[1] === $origem) {
                return $par[0];
            }
        }
        return '';
    }

    /**
     * O anexo já gravado em anexosEmail (form_func-ajax.php:59). O que só existe no servidor de
     * e-mail não é buscado.
     *
     * @return array{ok: bool, chave?: string, geral?: string}
     */
    public static function importarEmail(Contexto $contexto, string $email, string $indice): array
    {
        if ($contexto->banco === null || !ctype_digit($email) || !ctype_digit($indice)) {
            return array('ok' => false, 'geral' => self::SEM_EMAIL);
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_email' AS fx_origem, T139_Id FROM T139 WHERE T139_Id = " . $email
            . " AND T139_Pasta = 'E' AND T139_Flag_Tem_Xml = 'S'"
        );
        if (!is_array($linhas) || !isset($linhas[0])) {
            return array('ok' => false, 'geral' => self::SEM_EMAIL);
        }
        $caminho = rtrim($contexto->dados, "/\\") . '/anexosEmail/' . $email . '-' . $indice;
        $resultado = Importar::receber($contexto, array('nome' => $email . '-' . $indice . '.xml', 'origem' => $caminho), true, false, false);
        if (($resultado['ok'] ?? false) === true) {
            $contexto->banco->executar("UPDATE T139 SET T139_Flag_Xml_Importado = 'S' WHERE T139_Id = " . $email);
        }
        return $resultado;
    }

    /**
     * O XML de nfe/xml/recebido. Nota de outra empresa não entrega o arquivo.
     *
     * @return array{ok: bool, chave?: string, geral?: string, arquivo?: array{nome: string, tipo: string, conteudo: string}}
     */
    public static function baixar(Contexto $contexto, string $id): array
    {
        if ($contexto->banco === null || !(new Regras())->pertence($contexto, $id)) {
            return array('ok' => false, 'geral' => Nota::NAO_ENCONTRADA);
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_baixar' AS fx_origem, T013_Numero_Protocolo_Nfe FROM T013 WHERE T013_Id = " . $id
            . ' AND T013_C004_Id = ' . $contexto->empresa
        );
        $protocolo = is_array($linhas) ? trim((string) ($linhas[0]['T013_Numero_Protocolo_Nfe'] ?? '')) : '';
        $caminho = $protocolo === '' || $contexto->dados === '' ? '' : rtrim($contexto->dados, "/\\") . '/nfe/xml/recebido/' . $protocolo . '.xml';
        $conteudo = $caminho !== '' && is_file($caminho) ? file_get_contents($caminho) : false;
        if ($conteudo === false) {
            return array('ok' => false, 'geral' => Importar::SEM_ARQUIVO);
        }
        return array('ok' => true, 'chave' => $id, 'arquivo' => array(
            'nome' => $protocolo . '.xml',
            'tipo' => 'application/xml',
            'conteudo' => $conteudo,
        ));
    }

    /** @param array<string, string> $campos */
    private static function inserir(\Fx\Framework\Banco\Conexao $banco, string $tabela, array $campos): string|false
    {
        $colunas = array();
        $valores = array();
        foreach ($campos as $coluna => $valor) {
            $colunas[] = $coluna;
            $valores[] = Literal::texto($valor);
        }
        $id = $banco->executar('INSERT INTO ' . $tabela . ' (' . implode(', ', $colunas) . ') VALUES (' . implode(', ', $valores) . ')');
        return $id === false ? false : (string) $id;
    }
}
