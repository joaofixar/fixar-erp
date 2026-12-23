<?php

namespace Fx\Prog\Ven\Pdv;

use Fx\Framework\Contexto;

/**
 * A venda aberta do PDV: a NFC-e da empresa da sessão marcada como PDV
 * (ven015/grid_func-ajax.php:13-80 e VEN003.php:8207-8221). Cada usuário tem no
 * máximo uma, em C007_T007_Id_PDV. Sem cliente padrão do cupom, a abertura recusa.
 */
final class Venda
{
    public const SEM_CLIENTE = 'Não foi possível incluir a NFC-e, cliente padrão não parametrizado, por gentileza entre em contato com o suporte técnico.';
    public const OUTRA_EMPRESA = 'A nota não é desta empresa.';
    public const FALHA = 'Não foi possível abrir a venda.';
    public const SEM_VENDA = 'Não há venda aberta.';

    /** @return array{ok: true, chave: string}|array{ok: false, geral: string} */
    public static function abrir(Contexto $contexto): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        [$aberta, $erro] = self::aberta($contexto);
        if ($erro !== null) {
            return array('ok' => false, 'geral' => $erro);
        }
        if ($aberta !== null) {
            return array('ok' => true, 'chave' => $aberta);
        }
        $cliente = self::clientePadrao($contexto);
        if ($cliente === '') {
            return array('ok' => false, 'geral' => self::SEM_CLIENTE);
        }
        $nota = self::gravar($contexto, $cliente);
        if ($nota === '') {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        return array('ok' => true, 'chave' => $nota);
    }

    /** @return array<string, mixed> */
    public static function ler(Contexto $contexto): array
    {
        [$aberta, $erro] = self::aberta($contexto);
        if ($erro !== null) {
            return array('ok' => false, 'geral' => $erro);
        }
        if ($aberta === null) {
            return array('ok' => false, 'geral' => self::SEM_VENDA);
        }
        $venda = self::daNota($contexto, $aberta);
        return $venda ?? array('ok' => false, 'geral' => self::FALHA);
    }

    /** @return array{0: string|null, 1: string|null} a nota aberta, ou o motivo da recusa */
    public static function aberta(Contexto $contexto): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array(null, self::FALHA);
        }
        $linhas = $banco->consultar(
            'SELECT C007_T007_Id_PDV, T007_Id, T007_C004_Id FROM C007'
            . ' LEFT JOIN T007 ON T007_Id = C007_T007_Id_PDV WHERE C007_Id = ?',
            array((string) $contexto->usuario)
        );
        if ($linhas === false) {
            return array(null, self::FALHA);
        }
        $id = (string) ($linhas[0]['T007_Id'] ?? '');
        if ($id === '' || (int) $id <= 0) {
            return array(null, null);
        }
        if ((string) ($linhas[0]['T007_C004_Id'] ?? '') !== (string) $contexto->empresa) {
            return array(null, self::OUTRA_EMPRESA);
        }
        return array($id, null);
    }

    public static function daNota(Contexto $contexto, string $nota): ?array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return null;
        }
        $cab = $banco->consultar(
            'SELECT T007_Id, T007_C004_Id, T007_D024_Id, T007_Flag_ACP, T007_Flag_PDV, T007_Cliente_Razao,'
            . ' T007_Valor_Total_Produtos, T007_Valor_Total FROM T007 WHERE T007_Id = ?',
            array($nota)
        );
        if ($cab === false || !isset($cab[0])) {
            return null;
        }
        if ((string) ($cab[0]['T007_C004_Id'] ?? '') !== (string) $contexto->empresa) {
            return array('ok' => false, 'geral' => self::OUTRA_EMPRESA);
        }
        $itens = $banco->consultar(
            'SELECT T008_Id, T008_D009_Id, T008_Codigo_Produto, T008_Descricao_Produto, T008_Quantidade,'
            . ' T008_Valor_Preco_Sem_Desconto_Unitario, T008_Valor_Total_Preco FROM T008 WHERE T008_T007_Id = ? ORDER BY T008_Id',
            array($nota)
        );
        if ($itens === false) {
            return null;
        }
        $linhas = array();
        foreach ($itens as $item) {
            $linhas[] = array(
                'id' => (string) ($item['T008_Id'] ?? ''),
                'produto' => (string) ($item['T008_D009_Id'] ?? ''),
                'codigo' => (string) ($item['T008_Codigo_Produto'] ?? ''),
                'descricao' => (string) ($item['T008_Descricao_Produto'] ?? ''),
                'quantidade' => (string) ($item['T008_Quantidade'] ?? ''),
                'preco' => (string) ($item['T008_Valor_Preco_Sem_Desconto_Unitario'] ?? ''),
                'total' => (string) ($item['T008_Valor_Total_Preco'] ?? ''),
            );
        }
        return array(
            'ok' => true,
            'id' => (string) ($cab[0]['T007_Id'] ?? ''),
            'cliente' => (string) ($cab[0]['T007_D024_Id'] ?? ''),
            'nome' => (string) ($cab[0]['T007_Cliente_Razao'] ?? ''),
            'itens' => $linhas,
            'totais' => array(
                'produtos' => (string) ($cab[0]['T007_Valor_Total_Produtos'] ?? '0'),
                'total' => (string) ($cab[0]['T007_Valor_Total'] ?? '0'),
            ),
        );
    }

    private static function clientePadrao(Contexto $contexto): string
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return '';
        }
        // ven015/grid_func-ajax.php:29-39: C020 primeiro; a C031 codigoClienteCupomFiscal, se houver, manda.
        $id = '';
        $c020 = $banco->consultar(
            'SELECT C020_Cupom_Fiscal_Cliente FROM C020 WHERE C020_C004_Id = ?',
            array((string) $contexto->empresa)
        );
        $daC020 = (string) ($c020[0]['C020_Cupom_Fiscal_Cliente'] ?? '');
        if ($daC020 !== '' && (int) $daC020 > 0) {
            $existe = $banco->consultar('SELECT D024_Id FROM D024 WHERE D024_Id = ?', array($daC020));
            if (is_array($existe) && isset($existe[0]['D024_Id'])) {
                $id = (string) $existe[0]['D024_Id'];
            }
        }
        $daC031 = trim($contexto->configuracao('codigoClienteCupomFiscal'));
        if ($daC031 !== '' && (int) $daC031 > 0) {
            $id = $daC031;
        }
        return $id;
    }

    private static function gravar(Contexto $contexto, string $cliente): string
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return '';
        }
        $partes = $banco->consultar(
            'SELECT D024_Id, D024_Flag_Destino_Produto, D024_Flag_Pessoa_Fisica_Juridica, D024_Cnpj, D024_Cpf,'
            . ' D024_Nome_Empresa, D024_Inscricao_Estadual, D024_Numero_Suframa, D024_Endereco, D024_Numero,'
            . ' D024_Bairro, D024_Cep, D024_Complemento, D024_DDD_Telefone_1, D024_Telefone_1,'
            . ' cidade.D020_Nome_Cidade, cidade.D020_Codigo_IBGE, uf.D018_UF, uf.D018_Codigo_IBGE, uf.D018_Id,'
            . ' D030_Nome_Pais, D030_Codigo_Pais, C004_Ambiente_NFe, C004_Versao_NFe, C004_Casas_Decimais_Preco,'
            . ' C004_Ultimo_Numero_Serie_NFCE,'
            . ' C004_Nome_Empresa, C004_Logradouro, C004_Numero, C004_Bairro, C004_Cep, C004_Cnpj,'
            . ' C004_Inscricao_Estadual, C004_CNAE_Fiscal, C004_Codigo_Regime_Tributario, C004_DDD_Telefone, C004_Telefone, C004_Fax,'
            . ' cidadeEmpresa.D020_Nome_Cidade AS empresaCidade, cidadeEmpresa.D020_Codigo_IBGE AS empresaIbgeCidade,'
            . ' ufEmpresa.D018_UF AS empresaUf, ufEmpresa.D018_Estado AS empresaEstado, ufEmpresa.D018_Codigo_IBGE AS empresaIbgeUf,'
            . ' ufEmpresa.D018_Id AS empresaUfId'
            . ' FROM D024 JOIN C004 ON C004_Id = ?'
            . ' LEFT JOIN D020 AS cidade ON cidade.D020_Id = D024_D020_Id'
            . ' LEFT JOIN D018 AS uf ON uf.D018_Id = D024_D018_Id'
            . ' LEFT JOIN D030 ON D030_Id = D024_D030_Id'
            . ' LEFT JOIN D020 AS cidadeEmpresa ON cidadeEmpresa.D020_Id = C004_D020_Id'
            . ' LEFT JOIN D018 AS ufEmpresa ON ufEmpresa.D018_Id = C004_D018_Id'
            . ' WHERE D024_Id = ? LIMIT 1',
            array((string) $contexto->empresa, $cliente)
        );
        if ($partes === false || !isset($partes[0])) {
            return '';
        }
        $cab = $partes[0];
        $destino = trim((string) ($cab['D024_Flag_Destino_Produto'] ?? ''));
        $destinoOp = (string) ($cab['empresaUfId'] ?? '') === (string) ($cab['D018_Id'] ?? '')
            ? '1'
            : ((string) ($cab['D018_UF'] ?? '') !== 'EX' ? '2' : '3');
        // Série da NFC-e (VEN012.php:24107-24118). Número fica para a finalização (ticket 05).
        $serie = trim((string) ($cab['C004_Ultimo_Numero_Serie_NFCE'] ?? ''));
        if ((int) $serie === 0) {
            $serie = '1';
        }
        $banco->iniciar();
        $nota = $banco->executar(
            'INSERT INTO T007 (T007_D024_Id, T007_C004_Id, T007_Flag_Cancelada, T007_Flag_ACP, T007_Numero_Nota_Fiscal,'
            . ' T007_Serie, T007_Numero_Controle, T007_Ambiente_NFe, T007_Data_Emissao, T007_Hora_Emissao, T007_Data_Saida, T007_Hora_Saida,'
            . ' T007_Flag_Frete, T007_C007_Id_Vendedor_Interno, T007_C007_Id, T007_C007_Id_Vendedor_Externo, T007_C007_Id_Devolucao,'
            . ' T007_Cliente_Razao, T007_Cliente_CNPJ_CPF, T007_Cliente_Inscricao_Estadual, T007_Cliente_Inscricao_Suframa,'
            . ' T007_Cliente_Endereco, T007_Cliente_Endereco_Numero, T007_Cliente_Bairro, T007_Cliente_CEP, T007_Cliente_Complemento,'
            . ' T007_Cliente_Cidade, T007_Cliente_Codigo_Cidade_IBGE, T007_Cliente_Telefone, T007_Cliente_Estado, T007_Cliente_Codigo_Estado_IBGE,'
            . ' T007_Cliente_Pais, T007_Cliente_Codigo_Pais,'
            . ' T007_Empresa_Usuaria_Nome, T007_Empresa_Usuaria_Endereco, T007_Empresa_Usuaria_Numero, T007_Empresa_Usuaria_Bairro,'
            . ' T007_Empresa_Usuaria_CEP, T007_Empresa_Usuaria_Cidade, T007_Empresa_Usuaria_Estado, T007_Empresa_Usuaria_Uf,'
            . ' T007_Empresa_Usuaria_Codigo_Cidade_IBGE, T007_Empresa_Usuaria_Codigo_Estado_IBGE, T007_Empresa_Usuaria_Pais,'
            . ' T007_Empresa_Usuaria_Telefone, T007_Empresa_Usuaria_Fax, T007_Empresa_Usuaria_CNPJ, T007_Empresa_Usuaria_Inscricao_Estadual,'
            . ' T007_Empresa_Usuaria_CNAE_Fiscal, T007_Empresa_Usuaria_CRT, T007_Versao_NFe,'
            . ' T007_Flag_Entrada_Saida, T007_Flag_Finalidade_NFe, T007_Flag_PDV, T007_Flag_Indicador_Presenca,'
            . ' T007_Flag_Destino_Produto, T007_Flag_Destino_Operacao, T007_Casas_Decimais_Preco, T007_Casas_Decimais_Quantidade,'
            . ' T007_Flag_Impresso) VALUES ('
            . '?, ?, \'N\', \'8\', NULL, ?, \'\', ?, CURDATE(), CURTIME(), CURDATE(), CURTIME(),'
            . ' 9, ?, ?, 0, 0, ?, \'\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,'
            . ' ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'BR\', ?, ?, ?, ?, ?, ?, ?,'
            . ' \'S\', \'1\', \'S\', 1, ?, ?, ?, 2, \'N\')',
            array(
                $cliente, (string) $contexto->empresa, $serie, (string) ($cab['C004_Ambiente_NFe'] ?? '2'),
                (string) $contexto->usuario, (string) $contexto->usuario,
                (string) ($cab['D024_Nome_Empresa'] ?? ''),
                (string) ($cab['D024_Inscricao_Estadual'] ?? ''), (string) ($cab['D024_Numero_Suframa'] ?? ''),
                (string) ($cab['D024_Endereco'] ?? ''), (string) ($cab['D024_Numero'] ?? ''),
                (string) ($cab['D024_Bairro'] ?? ''), (string) ($cab['D024_Cep'] ?? ''), (string) ($cab['D024_Complemento'] ?? ''),
                (string) ($cab['D020_Nome_Cidade'] ?? ''), (string) ($cab['D020_Codigo_IBGE'] ?? ''),
                preg_replace('/\D+/', '', (string) ($cab['D024_DDD_Telefone_1'] ?? '') . (string) ($cab['D024_Telefone_1'] ?? '')) ?? '',
                (string) ($cab['D018_UF'] ?? ''), (string) ($cab['D018_Codigo_IBGE'] ?? ''),
                (string) ($cab['D030_Nome_Pais'] ?? ''), (string) ($cab['D030_Codigo_Pais'] ?? ''),
                (string) ($cab['C004_Nome_Empresa'] ?? ''), (string) ($cab['C004_Logradouro'] ?? ''),
                (string) ($cab['C004_Numero'] ?? ''), (string) ($cab['C004_Bairro'] ?? ''), (string) ($cab['C004_Cep'] ?? ''),
                (string) ($cab['empresaCidade'] ?? ''), (string) ($cab['empresaEstado'] ?? ''), (string) ($cab['empresaUf'] ?? ''),
                (string) ($cab['empresaIbgeCidade'] ?? ''), (string) ($cab['empresaIbgeUf'] ?? ''),
                preg_replace('/\D+/', '', (string) ($cab['C004_DDD_Telefone'] ?? '') . (string) ($cab['C004_Telefone'] ?? '')) ?? '',
                (string) ($cab['C004_Fax'] ?? ''), (string) ($cab['C004_Cnpj'] ?? ''),
                (string) ($cab['C004_Inscricao_Estadual'] ?? ''), (string) ($cab['C004_CNAE_Fiscal'] ?? ''),
                (string) ($cab['C004_Codigo_Regime_Tributario'] ?? ''), (string) ($cab['C004_Versao_NFe'] ?? ''),
                $destino !== '' ? $destino : '3', $destinoOp, (string) ($cab['C004_Casas_Decimais_Preco'] ?? '2'),
            )
        );
        if ($nota === false || $nota === '0'
            || $banco->executar(
                'INSERT INTO T007A (T007A_T007_Id, T007A_Flag_Conversao_Unidade) VALUES (?, \'N\')',
                array($nota)
            ) === false
            || $banco->executar(
                'UPDATE C007 SET C007_T007_Id_PDV = ? WHERE C007_Id = ?',
                array($nota, (string) $contexto->usuario)
            ) === false
        ) {
            $banco->desfazer();
            return '';
        }
        $banco->confirmar();
        return $nota;
    }
}
