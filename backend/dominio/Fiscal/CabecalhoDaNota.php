<?php

namespace Fx\Dominio\Fiscal;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * O que o incluirNota (VEN003.php:7464) grava na T007 além do que a pessoa digita: a cópia dos
 * cadastros, a empresa da sessão, o modelo, o destino da operação e os padrões de pagamento.
 */
final class CabecalhoDaNota
{
    /**
     * Coluna da T007 => de onde copia. Quem usa junta D024, C004, D022 e, com estes nomes, a cidade,
     * a UF e o país: cidadeCliente, ufCliente, paisCliente, cidadeEmpresa, ufEmpresa,
     * cidadeTransportadora e ufTransportadora.
     */
    public const RETRATOS = array(
        'T007_Ambiente_NFe' => 'C004_Ambiente_NFe',
        'T007_Nome_Transportadora' => 'D022_Nome_Empresa',
        'T007_Cliente_Razao' => 'D024_Nome_Empresa',
        'T007_Cliente_Inscricao_Estadual' => 'D024_Inscricao_Estadual',
        'T007_Cliente_Endereco' => 'D024_Endereco',
        'T007_Cliente_Endereco_Numero' => 'D024_Numero',
        'T007_Cliente_Complemento' => 'D024_Complemento',
        'T007_Cliente_Bairro' => 'D024_Bairro',
        'T007_Cliente_CEP' => 'D024_Cep',
        'T007_Cliente_Cidade' => 'cidadeCliente.D020_Nome_Cidade',
        'T007_Cliente_Codigo_Cidade_IBGE' => 'cidadeCliente.D020_Codigo_IBGE',
        'T007_Cliente_Telefone' => "CONCAT(IFNULL(D024_DDD_Telefone_1, ''), IFNULL(D024_Telefone_1, ''))",
        'T007_Cliente_Estado' => 'ufCliente.D018_UF',
        'T007_Cliente_Codigo_Estado_IBGE' => 'ufCliente.D018_Codigo_IBGE',
        'T007_Cliente_Pais' => 'paisCliente.D030_Nome_Pais',
        'T007_Cliente_Codigo_Pais' => 'paisCliente.D030_Codigo_Pais',
        'T007_Transportadora_CNPJ' => 'D022_Cnpj',
        'T007_Transportadora_Inscricao_Estadual' => 'D022_Inscricao_Estadual',
        'T007_Transportadora_Endereco' => 'D022_Endereco',
        'T007_Transportadora_Cidade' => 'cidadeTransportadora.D020_Nome_Cidade',
        'T007_Transportadora_Estado' => 'ufTransportadora.D018_UF',
        'T007_Inscricao_Municipal' => 'C004_Inscricao_Municipal',
        'T007_Empresa_Usuaria_Nome' => 'C004_Nome_Empresa',
        'T007_Empresa_Usuaria_Endereco' => 'C004_Logradouro',
        'T007_Empresa_Usuaria_Numero' => 'C004_Numero',
        'T007_Empresa_Usuaria_Bairro' => 'C004_Bairro',
        'T007_Empresa_Usuaria_Cep' => 'C004_Cep',
        'T007_Empresa_Usuaria_Cidade' => 'cidadeEmpresa.D020_Nome_Cidade',
        'T007_Empresa_Usuaria_Estado' => 'ufEmpresa.D018_Estado',
        'T007_Empresa_Usuaria_Uf' => 'ufEmpresa.D018_UF',
        'T007_Empresa_Usuaria_Codigo_Cidade_IBGE' => 'cidadeEmpresa.D020_Codigo_IBGE',
        'T007_Empresa_Usuaria_Codigo_Estado_IBGE' => 'ufEmpresa.D018_Codigo_IBGE',
        'T007_Empresa_Usuaria_Pais' => "'BR'",
        'T007_Empresa_Usuaria_Telefone' => "CONCAT(IFNULL(C004_DDD_Telefone, ''), IFNULL(C004_Telefone, ''))",
        'T007_Empresa_Usuaria_Fax' => 'C004_Fax',
        'T007_Empresa_Usuaria_Cnpj' => 'C004_Cnpj',
        'T007_Empresa_Usuaria_Inscricao_Estadual' => 'C004_Inscricao_Estadual',
        'T007_Empresa_Usuaria_CNAE_Fiscal' => 'C004_CNAE_Fiscal',
        'T007_Empresa_Usuaria_CRT' => 'C004_Codigo_Regime_Tributario',
        'T007_Versao_NFe' => 'C004_Versao_NFe',
        'T007_TTD' => 'D024_TTD',
        'T007_Despacho_Concessorio' => 'D024_Despacho_Concessorio',
    );

    /**
     * O estrangeiro não tem município nem UF no IBGE (VEN003.php:7830), e a transportadora pode ser
     * pessoa física: estes valem antes dos RETRATOS.
     */
    private const EXCECOES = array(
        'T007_Cliente_Codigo_Cidade_IBGE' => "IF(D024_Flag_Pessoa_Fisica_Juridica = 'I', 9999999, cidadeCliente.D020_Codigo_IBGE)",
        'T007_Cliente_Codigo_Estado_IBGE' => "IF(D024_Flag_Pessoa_Fisica_Juridica = 'I', 99, ufCliente.D018_Codigo_IBGE)",
        'T007_Transportadora_CNPJ' => "IF(IFNULL(D022_Cnpj, '') = '', D022_Cpf, D022_Cnpj)",
    );

    /** A C031 manda numerar já na inclusão; sem ela, o número sai na finalização. */
    public static function numeraAoIncluir(Contexto $contexto): bool
    {
        return $contexto->configuracao('inserirNumeroNFeIncluir') === 'S';
    }

    /** @return array{numero: string, serie: string}|string a próxima NF-e da empresa, ou por que não */
    public static function numeracao(Conexao $banco, int $empresa): array|string
    {
        $c020 = $banco->consultar('SELECT C020_NFe_SCAN_Ativado FROM C020 WHERE C020_C004_Id = ?', array((string) $empresa));
        return $c020 === false
            ? NumeracaoDaNota::FALHA
            : NumeracaoDaNota::proxima($banco, $empresa, 6, (string) ($c020[0]['C020_NFe_SCAN_Ativado'] ?? '') === 'S');
    }

    /**
     * Os comandos que completam a nota $nota, recém-incluída na transação aberta. false desfaz.
     *
     * @param bool $numerar dá o número já, mesmo sem a C031 (a nota da D.I.)
     * @return list<string>|false
     */
    public static function completar(Conexao $banco, string $nota, Contexto $contexto, bool $numerar = false): array|false
    {
        $numerar = $numerar || self::numeraAoIncluir($contexto);
        $empresa = (string) $contexto->empresa;
        // A empresa travada põe as inclusões em fila: o número não repete. Antes de qualquer leitura,
        // que fixaria a fotografia da transação com o número antigo.
        if ($numerar && $banco->consultar('SELECT C004_Id FROM C004 WHERE C004_Id = ? FOR UPDATE', array($empresa)) === false) {
            return false;
        }
        $n = self::lida($banco, $nota, $empresa);
        if ($n === null) {
            return false;
        }
        $numero = '';
        $passos = array();
        $valores = array();
        if ($numerar) {
            $numeracao = self::numeracao($banco, $contexto->empresa);
            if (is_string($numeracao)) {
                return false;
            }
            $numero = $numeracao['numero'];
            $valores = array('T007_Serie' => $numeracao['serie']);
            $passos[] = 'UPDATE C004 SET ' . NumeracaoDaNota::COLUNAS[6] . ' = ' . Literal::texto($numero) . ' WHERE C004_Id = ' . $empresa;
        }
        $sim = static fn (string $campo): string => $contexto->configuracao($campo) === 'S' ? 'S' : 'N';
        $valores += array(
            'T007_C004_Id' => $empresa,
            'T007_Flag_ACP' => '6',
            'T007_Flag_Impresso' => 'N',
            'T007_Numero_Nota_Fiscal' => $numero,
            'T007_Fuso_Horario_Emissao' => date('P'),
            'T007_Fuso_Horario_Saida' => date('P'),
            'T007_Casas_Decimais_Quantidade' => '2',
            'T007_Flag_Trib_Transparencia' => $sim('exibirNoDanfeValorTribTransp'),
        ) + self::doCliente($n);
        // O pagamento do cliente vale mais que o da empresa (VEN003.php:7873-7897).
        $texto = static fn (string $coluna, string $campo): string
            => 'UPPER(IF(IFNULL(' . $coluna . ", '') = '', " . Literal::texto($contexto->configuracao($campo)) . ', ' . $coluna . '))';
        $inteiro = static fn (string $coluna, string $campo): string
            => 'IF(' . $coluna . ' > 0, ' . $coluna . ', ' . Literal::texto($contexto->configuracao($campo)) . ')';
        $copias = array(
            'T007_Casas_Decimais_Preco' => 'C004_Casas_Decimais_Preco',
            'T007_Flag_Totalizar_Peso' => "IFNULL(NULLIF(T007_Flag_Totalizar_Peso, ''), " . Literal::texto($sim('totalizarPesoVenda')) . ')',
            'T007_Pgto_Primeiro_Vcto_Tipo' => $texto('D024_Pgto_Primeiro_Vcto_Tipo', 'primeiroVencimentoTipo'),
            'T007_Pgto_Primeiro_Vcto_Valor' => $inteiro('D024_Prazo_Parcela', 'primeiroVencimentoNum'),
            'T007_Pgto_Dias_Vcto_Tipo' => $texto('D024_Pgto_Dias_Vcto_Tipo', 'tipoIntervalodias'),
            'T007_Pgto_Dias_Vcto_Valor' => $inteiro('D024_Dias_Vencimento', 'IntervalorDias'),
            'T007_D027_Id' => $inteiro('D024_D027_Id', 'D027portadorEmpresa'),
            'T007_Flag_Frete_Primeira_Parcela' => $texto('D024_Cobrar_Frete_Primeira_Parcela', 'usarFretePrimeiraParcela'),
            'T007_Flag_ST_Primeira_Parcela' => $texto('D024_Cobrar_ST_Primeira_Parcela', 'usarSTPrimeiraParcela'),
            'T007_Flag_IPI_Primeira_Parcela' => $texto('D024_Cobrar_IPI_Primeira_Parcela', 'usarIPIPrimeiraParcela'),
            'T007_Pgto_Parcelas' => $inteiro('D024_Quantidade_Parcelas', 'numeroParcelasPadrao'),
        );
        $conversao = Literal::texto($sim('utilizaUnidadeConversaoVenda'));
        return array_merge($passos, array(
            self::copia($nota, $empresa, array_map(Literal::texto(...), $valores) + $copias),
            'INSERT INTO T007A (T007A_T007_Id, T007A_Flag_Conversao_Unidade) VALUES (' . Literal::texto($nota) . ', ' . $conversao . ')'
                . ' ON DUPLICATE KEY UPDATE T007A_Flag_Conversao_Unidade = ' . $conversao,
            // A tarefa do cliente (o insertAfter da configuracoes/T007.php, ETC017.php:39).
            'INSERT INTO D085 (D085_D024_Id, D085_C007_Id, D085_Data, D085_Hora, D085_Mensagem, D085_Entidade, D085_Id_Entidade, D085_Flag_Manual,'
                . ' D085_T007_Id, D085_Flag_Tipo, D085_D013_Id, D085_D021_Id) VALUES (' . Literal::texto((string) $n['T007_D024_Id']) . ', ' . Literal::texto((string) $n['T007_C007_Id_Vendedor_Interno'])
                . ', CURDATE(), CURTIME(), ' . Literal::texto(trim('Nota Fiscal ' . $numero)) . ", 'T007', " . Literal::texto($nota) . ", 'N', " . Literal::texto($nota) . ', 5, 0, 0)',
        ));
    }

    /**
     * As cópias refeitas depois de editar a nota aberta (atualizarNota, VEN003.php): o cliente, a
     * transportadora ou o cadastro podem ter mudado. Número, pagamento e tarefa ficam como estão.
     */
    public static function atualizar(Conexao $banco, string $nota, int $empresa): string|false
    {
        $n = self::lida($banco, $nota, (string) $empresa);
        return $n === null ? false : self::copia($nota, (string) $empresa, array_map(Literal::texto(...), self::doCliente($n)));
    }

    /** @return array<string, mixed>|null a nota com o que o cliente e a empresa dizem dela */
    private static function lida(Conexao $banco, string $nota, string $empresa): ?array
    {
        $linhas = $banco->consultar(
            'SELECT T007_D024_Id, T007_C007_Id_Vendedor_Interno, T007_Flag_Destino_Operacao, D024_Flag_Pessoa_Fisica_Juridica, D024_Cnpj, D024_Cpf,'
            . ' D018_Id AS D024_D018_Id, D018_UF AS D024_D018_UF, C004_D018_Id'
            . ' FROM T007 JOIN D024 ON D024_Id = T007_D024_Id JOIN C004 ON C004_Id = ?'
            . ' LEFT JOIN D020 ON D020_Id = D024_D020_Id LEFT JOIN D018 ON D018_Id = D020_D018_Id WHERE T007_Id = ?',
            array($empresa, $nota)
        );
        return is_array($linhas) ? ($linhas[0] ?? null) : null;
    }

    /** @return array<string, string> */
    private static function doCliente(array $n): array
    {
        $valores = array(
            // No PHP: as colunas têm collations diferentes, e um CASE no banco recusa. O estrangeiro fica sem
            // documento, como na inclusão do Hardness (VEN003.php:7704); a nota do pedido leva o da empresa.
            'T007_Cliente_CNPJ_CPF' => (string) match ((string) $n['D024_Flag_Pessoa_Fisica_Juridica']) {
                'J' => $n['D024_Cnpj'],
                'I' => '',
                default => $n['D024_Cpf'],
            },
        );
        if (trim((string) ($n['T007_Flag_Destino_Operacao'] ?? '')) === '') {
            $valores['T007_Flag_Destino_Operacao'] = GeracaoDaNota::destinoOperacao($n);
        }
        return $valores;
    }

    /** @param array<string, string> $colunas coluna => expressão, na frente das cópias do cadastro */
    private static function copia(string $nota, string $empresa, array $colunas): string
    {
        $atribuicoes = array();
        foreach ($colunas + self::EXCECOES + self::RETRATOS as $coluna => $valor) {
            $atribuicoes[] = $coluna . ' = ' . $valor;
        }
        // Como no Hardness, que grava sem o modo estrito: o cadastro maior que a coluna da nota é cortado.
        // A UF do cliente e da transportadora sai da cidade (VEN003.php:7684 e 7730), e não do cadastro como na nota do pedido.
        return "SET STATEMENT sql_mode = 'NO_ENGINE_SUBSTITUTION' FOR UPDATE T007 JOIN C004 ON C004_Id = " . Literal::texto($empresa) . ' JOIN D024 ON D024_Id = T007_D024_Id'
            . ' LEFT JOIN D020 AS cidadeEmpresa ON cidadeEmpresa.D020_Id = C004_D020_Id LEFT JOIN D018 AS ufEmpresa ON ufEmpresa.D018_Id = C004_D018_Id'
            . ' LEFT JOIN D020 AS cidadeCliente ON cidadeCliente.D020_Id = D024_D020_Id LEFT JOIN D018 AS ufCliente ON ufCliente.D018_Id = cidadeCliente.D020_D018_Id'
            . ' LEFT JOIN D030 AS paisCliente ON paisCliente.D030_Id = D024_D030_Id LEFT JOIN D022 ON D022_Id = T007_D022_Id'
            . ' LEFT JOIN D020 AS cidadeTransportadora ON cidadeTransportadora.D020_Id = D022_D020_Id'
            . ' LEFT JOIN D018 AS ufTransportadora ON ufTransportadora.D018_Id = cidadeTransportadora.D020_D018_Id'
            . ' SET ' . implode(', ', $atribuicoes) . ' WHERE T007_Id = ' . Literal::texto($nota);
    }
}
