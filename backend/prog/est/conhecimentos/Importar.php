<?php

namespace Fx\Prog\Est\Conhecimentos;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Arquivo;
use Fx\Framework\Formulario\Auditoria;

/**
 * Importar o XML do CT-e (EST005::ImportarXML, bibliotecas/classes/EST005.php:313) e abrir o
 * arquivo guardado (est005/grid_func-ajax.php:15).
 *
 * As recusas vêm antes da transação; dentro dela, qualquer falha desfaz tudo.
 */
final class Importar
{
    public const SEM_ARQUIVO = 'Selecione o arquivo';
    public const FORMATO = 'O arquivo deve ser no formato XML.';
    public const INCOMPLETO = 'Este arquivo XML não está completo, favor verificar.';
    public const SEM_PROTOCOLO = 'Este arquivo XML não possui protocolo de autorização, favor verificar.';
    public const SEM_TRANSPORTADORA = 'O CT-e não traz o CNPJ da transportadora.';
    public const SEM_PESSOAS = 'Este conhecimento é do tipo TOMADOR DE SERVIÇO e não foram encontrados os CNPJ/CPF do destinatário, remetente e tomador! Favor verificar';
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
        $aberta = false;
        try {
            $papel = self::papel($contexto, $banco, $cte);
            $pessoa = self::pessoa($banco, $cte, $papel);
            $natureza = self::natureza($contexto, $banco, $cte['cfop']);
            $transportadora = self::transportadora($contexto, $banco, $cte);
            $notas = self::notas($banco, $cte, $papel, $pessoa);
            $original = $cte['original'] === '' ? array() : self::linhas(
                $banco,
                "SELECT 'fx_cte_original' AS fx_origem, T084_Id FROM T084 WHERE T084_Chave_Acesso_Cte = ? AND T084_C004_Id = ?",
                array($cte['original'], $contexto->empresa)
            );
            $originalId = (string) ($original[0]['T084_Id'] ?? '0');
            if (!$banco->iniciar()) {
                throw new \DomainException(self::FALHA);
            }
            $aberta = true;
            [$id, $gravados] = self::gravar($contexto, $banco, $cte, $papel, $pessoa, $natureza, $transportadora, $notas, $originalId);
            if ($contexto->dados !== '') {
                $caminho = rtrim($contexto->dados, "/\\") . '/cte/xml/recebido/' . $cte['chave'] . '-' . $cte['protocolo'] . '.xml';
                if (!Arquivo::guardar($origem, $caminho)) {
                    throw new \DomainException('Nao foi possivel completar o upload do arquivo. Arquivo: ' . $origem . ' Caminho: ' . $caminho);
                }
            }
            if (!$banco->confirmar()) {
                throw new \DomainException(self::FALHA);
            }
        } catch (\DomainException $recusa) {
            if ($aberta) {
                $banco->desfazer();
            }
            return self::erro($recusa->getMessage());
        }
        foreach ($gravados as [$tabela, $chave]) {
            self::auditar($contexto, 'I', $tabela, $chave, 'importar conhecimento');
        }
        return array('ok' => true, 'chave' => $id);
    }

    /**
     * O papel da empresa no CT-e (EST005.php:547-596): tomadora (toma4), remetente, destinatária ou expedidora.
     * O legado lança na empresa que o XML indicar; aqui só na da sessão, porque a pessoa pode não ter acesso à outra.
     *
     * @param array<string, mixed> $cte
     * @return array{tipo: int, nota: string, tomadora: string, frete: string}
     */
    private static function papel(Contexto $contexto, Conexao $banco, array $cte): array
    {
        $remetente = self::cnpj($cte['rem']['CNPJ']);
        $destinatario = self::cnpj($cte['dest']['CNPJ']);
        $tomadora = self::cnpj($cte['toma4']['CNPJ']);
        $expedidor = self::cnpj($cte['exped']['CNPJ']);
        $empresas = self::linhas(
            $banco,
            "SELECT 'fx_cte_empresa' AS fx_origem, C004_Id, C004_Cnpj FROM C004 WHERE C004_Id = ? OR C004_Cnpj IN (?, ?, ?, ?)"
            . ' ORDER BY C004_Id = ? DESC, C004_Id',
            array($contexto->empresa, $remetente, $destinatario, $tomadora, $expedidor, $contexto->empresa)
        );
        $ids = array();
        foreach ($empresas as $linha) {
            $ids[(string) $linha['C004_Cnpj']] ??= (int) $linha['C004_Id'];
        }
        $de = static fn (string $cnpj): int => $cnpj === '' ? 0 : ($ids[$cnpj] ?? 0);
        $toma = $cte['toma'];
        if ($de($tomadora) > 0) {
            [$tipo, $nota, $empresa] = array(3, 'TOMADOR', $de($tomadora));
        } elseif ($de($remetente) > 0 && ($de($destinatario) <= 0 || $toma === '0')) {
            [$tipo, $nota, $empresa] = array(2, 'EMITIDA', $de($remetente));
        } elseif ($de($destinatario) > 0) {
            [$tipo, $nota, $empresa] = array(1, 'RECEBIDA', $de($destinatario));
        } elseif ($de($expedidor) > 0) {
            [$tipo, $nota, $empresa] = array(4, 'TOMADOR', $de($expedidor));
        } else {
            throw new \DomainException('O CNPJ do remetente: ' . $remetente . ' e destinatário: ' . $destinatario
                . ' não conferem com o da empresa: ' . ($empresas[0]['C004_Cnpj'] ?? ''));
        }
        if ($empresa !== $contexto->empresa) {
            throw new \DomainException('Este CT-e é da empresa com CNPJ ' . array_search($empresa, $ids, true) . '. Entre nela para importar.');
        }
        // EST005.php:603-626: toma3 diz quem paga: 0 remetente, 1 expedidor, 3 destinatário.
        $paga = $tipo === 3 || array(2 => '0', 1 => '3', 4 => '1')[$tipo] === $toma;
        return array('tipo' => $tipo, 'nota' => $nota, 'tomadora' => $paga ? 'S' : 'N', 'frete' => $toma === '0' || $toma === '3' ? '1' : '');
    }

    /**
     * O cadastro da outra ponta (EST005.php:628-767). Tomadora e expedidora usam o remetente e, na falta dele, o tomador.
     *
     * @param array<string, mixed> $cte
     * @param array{tipo: int, nota: string, tomadora: string, frete: string} $papel
     * @return array{id: string, nome: string, documento: string}
     */
    private static function pessoa(Conexao $banco, array $cte, array $papel): array
    {
        if ($papel['tipo'] >= 3) {
            foreach (array('rem', 'toma4') as $quem) {
                $pessoa = self::cadastro($banco, $cte[$quem]['CNPJ'], '');
                if ($pessoa['id'] !== '') {
                    return $pessoa;
                }
            }
            throw new \DomainException(self::SEM_PESSOAS);
        }
        $quem = $papel['tipo'] === 1 ? 'rem' : 'dest';
        $pessoa = self::cadastro($banco, $cte[$quem]['CNPJ'], $cte[$quem]['CPF']);
        // O CT-e recebido sem o grupo rem passa sem fornecedor (EST005.php:657).
        if ($pessoa['id'] === '' && ($quem === 'dest' || $cte['temRemetente'])) {
            throw new \DomainException(($quem === 'rem' ? 'O remetente' : 'O destinatário') . ' com ' . $pessoa['documento']
                . ' não está cadastrado ou está inativo. Favor Verificar.');
        }
        return $pessoa;
    }

    /** @return array{id: string, nome: string, documento: string} */
    private static function cadastro(Conexao $banco, string $cnpj, string $cpf): array
    {
        [$coluna, $rotulo, $numero] = $cnpj !== '' ? array('D024_Cnpj', 'CNPJ', self::cnpj($cnpj)) : array('D024_Cpf', 'CPF', self::cpf($cpf));
        $linhas = $numero === '' ? array() : self::linhas(
            $banco,
            "SELECT 'fx_cte_cadastro' AS fx_origem, D024_Id, D024_Nome_Empresa FROM D024 WHERE " . $coluna . " = ? AND D024_Flag_Ativo = 'S'",
            array($numero)
        );
        return array(
            'id' => (string) ($linhas[0]['D024_Id'] ?? ''),
            'nome' => (string) ($linhas[0]['D024_Nome_Empresa'] ?? ''),
            'documento' => $rotulo . ' ' . $numero,
        );
    }

    /**
     * A CFOP de entrada (EST005.php:769-827): a contra partida vem antes do código, porque o CT-e traz a CFOP de quem
     * emitiu, e a da empresa vem antes das outras.
     *
     * @return array<string, mixed>
     */
    private static function natureza(Contexto $contexto, Conexao $banco, string $cfop): array
    {
        $digitos = preg_replace('/\D/', '', $cfop) ?? '';
        $contraPartida = "LOCATE(?, REPLACE(REPLACE(D006_Codigo_CFOP_Contra_Partida, '.', ''), '-', '')) > 0";
        $linhas = $digitos === '' ? array() : self::linhas(
            $banco,
            "SELECT 'fx_cte_cfop' AS fx_origem, D006_Id, D006_D073_Id, D006_Flag_Gera_Contas, D006_Base_Calculo_Credito, D006_Indicador_Natureza_Frete"
            . " FROM D006 WHERE (REPLACE(REPLACE(REPLACE(D006_Codigo_CFOP, '.', ''), ',', ''), '-', '') = ? OR " . $contraPartida . ')'
            . " AND (D006_Flag_Venda_Compra_Outros IN ('TR', 'C', 'DV', 'DC') OR (D006_Flag_Venda_Compra_Outros IN ('O', 'T') AND D006_Flag_Entrada_Saida = 'E'))"
            . " AND D006_Flag_Inativo = 'N' ORDER BY " . $contraPartida . ' DESC, D006_C004_Id = ? DESC, D006_Id LIMIT 1',
            array($digitos, $digitos, $digitos, $contexto->empresa)
        );
        if ((int) ($linhas[0]['D006_Id'] ?? 0) <= 0) {
            $rotulo = strlen($digitos) >= 4 ? $digitos[0] . '.' . substr($digitos, 1, 3) : $digitos;
            throw new \DomainException('A CFOP ' . $rotulo . ' não está cadastrada e nem relacionada no campo "contra partida". Cadastre e tente novamente. CFOP:');
        }
        return $linhas[0];
    }

    /**
     * A transportadora pelo CNPJ do emitente (EST005.php:866-1050): o id, ou os campos a incluir na D022 e na D024.
     *
     * @param array<string, mixed> $cte
     * @return array{id: string, cnpj: string, novos: array<string, array<string, string|null>>}
     */
    private static function transportadora(Contexto $contexto, Conexao $banco, array $cte): array
    {
        $emitente = $cte['emit'];
        $cnpj = self::cnpj($emitente['CNPJ']);
        if ($cnpj === '') {
            throw new \DomainException(self::SEM_TRANSPORTADORA);
        }
        $cadastrada = self::linhas($banco, "SELECT 'fx_cte_transp' AS fx_origem, D022_Id FROM D022 WHERE D022_Cnpj = ?", array($cnpj));
        $id = (string) ($cadastrada[0]['D022_Id'] ?? '');
        $repetido = $id === '' ? array() : self::linhas(
            $banco,
            "SELECT 'fx_cte_ja' AS fx_origem, T084_Id FROM T084 WHERE T084_Numero_Conhecimento = ? AND T084_Chave_Acesso_Cte = ?"
            . ' AND T084_D022_Id = ? AND T084_C004_Id = ?',
            array($cte['numero'], $cte['chave'], $id, $contexto->empresa)
        );
        if ($repetido !== array()) {
            throw new \DomainException('O conhecimento ' . $cte['numero'] . ' já foi lançado para essa transportadora. Importação cancelada!');
        }
        $fornecedor = self::linhas($banco, "SELECT 'fx_cte_transp_d024' AS fx_origem, D024_Id FROM D024 WHERE D024_Cnpj = ?", array($cnpj));
        if ($id !== '' && $fornecedor !== array()) {
            return array('id' => $id, 'cnpj' => $cnpj, 'novos' => array());
        }
        $cidade = self::linhas(
            $banco,
            "SELECT 'fx_cte_cidade' AS fx_origem, D020_Id, D020_D018_Id FROM D020 WHERE D020_Codigo_IBGE = ?",
            array($emitente['Codigo_Cidade_IBGE'])
        );
        $pais = self::linhas($banco, "SELECT 'fx_cte_pais' AS fx_origem, D030_Id FROM D030 WHERE D030_Codigo_Pais = '1058'");
        // O XML aceita endereço de 255, número, bairro e fantasia de 60; o cadastro, menos: corta, como o banco cortava sozinho.
        $comum = static fn (string $tabela): array => array(
            $tabela . '_D018_Id' => (string) ($cidade[0]['D020_D018_Id'] ?? '0'),
            $tabela . '_D020_Id' => (string) ($cidade[0]['D020_Id'] ?? '0'),
            $tabela . '_D030_Id' => (string) ($pais[0]['D030_Id'] ?? '0'),
            $tabela . '_Nome_Empresa' => $emitente['Nome'],
            $tabela . '_Flag_Pessoa_Fisica_Juridica' => 'J',
            $tabela . '_Cnpj' => $cnpj,
            $tabela . '_Inscricao_Estadual' => $emitente['IE'],
            $tabela . '_Cep' => $emitente['CEP'],
            $tabela . '_Endereco' => mb_substr($emitente['Rua'], 0, 40),
            $tabela . '_Bairro' => mb_substr($emitente['Bairro'], 0, 25),
            $tabela . '_DDD_Telefone_1' => substr($emitente['Telefone'], 0, 2),
            $tabela . '_Telefone_1' => substr($emitente['Telefone'], 2, 16),
        );
        $novos = array();
        if ($id === '') {
            $novos['D022'] = array('D022_DDD_Telefone_1' => (string) (int) substr($emitente['Telefone'], 0, 2)) + $comum('D022') + array('D022_D036_Id' => '5', 'D022_Logo_Etiqueta' => '');
        }
        if ($fornecedor === array()) {
            $novos['D024'] = $comum('D024') + array(
                'D024_Nome_Fantasia' => mb_substr($emitente['Nome_Fantasia'], 0, 50),
                'D024_Numero' => mb_substr($emitente['Numero'], 0, 15),
                'D024_Flag_Tipo_Origem' => '0',
                'D024_Flag_Ativo' => 'S',
                'D024_Flag_Pre_Cadastro' => 'N',
                'D024_Data_Cadastro' => date('Y-m-d H:i:s'),
                'D024_Flag_Cliente' => 'N',
                'D024_Flag_Fornecedor' => 'S',
                'D024_Observacoes' => 'FORNECEDOR INCLUIDO AUTOMATICAMENTE AO IMPORTAR XML DO CONHECIMENTO ' . $cte['numero'],
            );
        }
        return array('id' => $id, 'cnpj' => $cnpj, 'novos' => $novos);
    }

    /**
     * As linhas da T085 pelas chaves de NF-e do XML (EST005.php:1370-1476): a emitida, senão a recebida, da mesma pessoa.
     *
     * @param array<string, mixed> $cte
     * @param array{tipo: int, nota: string, tomadora: string, frete: string} $papel
     * @param array{id: string, nome: string, documento: string} $pessoa
     * @return list<array<string, string|null>>
     */
    private static function notas(Conexao $banco, array $cte, array $papel, array $pessoa): array
    {
        $notas = array();
        foreach ($cte['nfes'] as $chave) {
            $emitida = self::linhas(
                $banco,
                "SELECT 'fx_cte_nfe_emitida' AS fx_origem, T007_Id, T007_Numero_Nota_Fiscal, T007_Valor_Total FROM T007"
                . " WHERE T007_Chave_Acesso_Nfe = ? AND T007_D024_Id = ? AND T007_Flag_Cancelada = 'N'",
                array($chave, $pessoa['id'])
            )[0] ?? null;
            $recebida = $emitida !== null ? null : self::linhas(
                $banco,
                "SELECT 'fx_cte_nfe_recebida' AS fx_origem, T013_Id, T013_Numero_Nota_Fiscal, T013_Valor_Total FROM T013"
                . " WHERE T013_Chave_Acesso_Nfe = ? AND T013_D024_Id = ? AND T013_Flag_Cancelada = 'N'",
                array($chave, $pessoa['id'])
            )[0] ?? null;
            if ($emitida === null && $recebida === null) {
                // EST005.php:1427: a tomadora lança o CT-e mesmo sem a nota.
                if (($cte['temToma4'] || $papel['tipo'] === 4) && $papel['tomadora'] === 'S') {
                    continue;
                }
                throw new \DomainException("Não foi encontrada NF-e recebida ou emitida com chave de acesso {$chave}.\n\nPor favor verifique:"
                    . "\n\nSe possui NFe no sistema pela chave de acesso para o cliente"
                    . "\n\nSe o cliente da nota tem o mesmo cliente encontrado no arquivo: {$pessoa['nome']} - {$pessoa['documento']}"
                    . "\n\nSe a nota não está cancelada.\n\nSe a chave de acesso é válida no site da sefaz.");
            }
            $notas[] = array(
                'T085_T013_Id' => (string) ($recebida['T013_Id'] ?? '0'),
                'T085_T007_Id' => $emitida['T007_Id'] ?? null,
                'T085_Numero_Nota_Fiscal' => (string) ($emitida['T007_Numero_Nota_Fiscal'] ?? $recebida['T013_Numero_Nota_Fiscal'] ?? ''),
                'T085_Valor_Total_Nota' => (string) ($emitida['T007_Valor_Total'] ?? $recebida['T013_Valor_Total'] ?? '0'),
                'T085_Valor_Rateio' => '0',
                'T085_Flag_Fechado' => $emitida !== null ? 'S' : '',
                'T085_Flag_Tipo_Nota' => $emitida !== null ? 'S' : 'E',
                'T085_Chave_Acesso_Nfe' => $chave,
            );
        }
        return $notas;
    }

    /**
     * @param array<string, mixed> $cte
     * @param array{tipo: int, nota: string, tomadora: string, frete: string} $papel
     * @param array{id: string, nome: string, documento: string} $pessoa
     * @param array<string, mixed> $natureza
     * @param array{id: string, cnpj: string, novos: array<string, array<string, string|null>>} $transportadora
     * @param list<array<string, string|null>> $notas
     * @return array{0: string, 1: list<array{0: string, 1: string}>}
     */
    private static function gravar(
        Contexto $contexto,
        Conexao $banco,
        array $cte,
        array $papel,
        array $pessoa,
        array $natureza,
        array $transportadora,
        array $notas,
        string $originalId,
    ): array {
        $gravados = array();
        $incluir = static function (string $tabela, array $campos) use ($banco, &$gravados): string {
            $id = Escrita::inserir($banco, $tabela, $campos);
            if ($id === false) {
                throw new \DomainException(self::FALHA);
            }
            $gravados[] = array($tabela, $id);
            return $id;
        };
        foreach ($transportadora['novos'] as $tabela => $campos) {
            $novo = $incluir($tabela, $campos);
            if ($tabela === 'D022') {
                $transportadora['id'] = $novo;
            }
        }
        // EST005.php:1056-1082: na EMITIDA a carga sai da empresa; nas outras chega nela.
        $cidades = self::linhas(
            $banco,
            "SELECT 'fx_cte_cidades' AS fx_origem, E.D020_Id AS empresa_D020, E.D020_D018_Id AS empresa_D018, P.D020_Id AS pessoa_D020, P.D020_D018_Id AS pessoa_D018"
            . ' FROM C004 LEFT JOIN D020 AS E ON E.D020_Id = C004_D020_Id LEFT JOIN D024 ON D024_Id = ? LEFT JOIN D020 AS P ON P.D020_Id = D024_D020_Id WHERE C004_Id = ?',
            array($pessoa['id'], $contexto->empresa)
        )[0] ?? array();
        [$de, $para] = $papel['nota'] === 'EMITIDA' ? array('empresa', 'pessoa') : array('pessoa', 'empresa');
        $emissao = substr($cte['emissao'], 0, 10);
        $dias = (int) $contexto->configuracao('diasGerarDataVencimento');
        $id = $incluir('T084', array(
            'T084_C004_Id' => (string) $contexto->empresa,
            'T084_D022_Id' => $transportadora['id'],
            'T084_D024_Id' => $pessoa['id'] === '' ? '0' : $pessoa['id'],
            'T084_D006_Id' => (string) $natureza['D006_Id'],
            'T084_D073_Id' => (string) ($natureza['D006_D073_Id'] ?? '0'),
            'T084_Tipo_Nota' => $papel['nota'],
            'T084_Numero_Conhecimento' => $cte['numero'],
            'T084_Data_Lancamento' => date('Y-m-d'),
            'T084_Data_Emissao' => $emissao,
            'T084_Data_Vencimento' => $emissao === '' ? '' : date('Y-m-d', strtotime($emissao . ' + ' . $dias . ' days')),
            'T084_Valor_Base_ICMS' => $cte['base'],
            'T084_Valor_Conhecimento' => $cte['valor'],
            'T084_Aliquota_ICMS' => $cte['aliquota'],
            'T084_Valor_ICMS' => $cte['icms'],
            'T084_Valor_ICMS_ST' => $cte['st'],
            'T084_Chave_Acesso_Cte' => $cte['chave'],
            'T084_Numero_Protocolo_Cte' => $cte['protocolo'],
            'T084_C007_Id' => (string) $contexto->usuario,
            'T084_Modelo' => $cte['modelo'],
            'T084_Serie' => $cte['serie'],
            'T084_Tipo_Conhecimento' => $cte['tipo'],
            'T084_Situacao' => '00',
            'T084_Natureza_Operacao' => '',
            'T084_Base_Calculo_Credito' => $natureza['D006_Base_Calculo_Credito'] ?? null,
            'T084_Indicador_Natureza_Frete' => $natureza['D006_Indicador_Natureza_Frete'] ?? null,
            'T084_Indicador_Tipo_Frete' => $papel['frete'],
            'T084_D018_Id_Origem' => $cidades[$de . '_D018'] ?? null,
            'T084_D020_Id_Origem' => $cidades[$de . '_D020'] ?? null,
            'T084_D018_Id_Destino' => $cidades[$para . '_D018'] ?? null,
            'T084_D020_Id_Destino' => $cidades[$para . '_D020'] ?? null,
            'T084_Flag_Entrada_Saida' => 'E',
            'T084_Cnpj_Transportadora' => $transportadora['cnpj'],
        ) + self::participantes($cte));
        $incluir('T084A', array(
            'T084A_T084_Id' => $id,
            'T084A_Cte_Original_Id' => $originalId,
            'T084A_Chave_Acesso_Cte_Original' => $cte['original'],
            'T084A_Peso_Base_Calculo' => $cte['pesos']['PESO BASE DE CALCULO'] ?? '0',
            'T084A_Peso_Cubado' => $cte['pesos']['PESO CUBADO'] ?? '0',
            'T084A_Peso_Real' => $cte['pesos']['PESO REAL'] ?? '0',
            'T084A_Flag_Empresa_Tomadora' => $papel['tomadora'],
        ));
        if ((int) $originalId > 0) {
            // EST005.php:1297-1368: o complementar herda as notas do original.
            $herdadas = 'T085_T013_Id, T085_Numero_Nota_Fiscal, T085_Valor_Total_Nota, T085_Valor_Rateio, T085_Flag_Fechado, T085_T007_Id,'
                . ' T085_Flag_Tipo_Nota, T085_Chave_Acesso_Nfe, T085_Flag_Tipo_Documento, T085_Data_Prevista_Entrega, T085_C004_Origem_Id,'
                . ' T085_Tipo_Documento_Originario, T085_Descricao_Documento, T085_Data_Emissao';
            $copiou = $banco->executar(
                'INSERT INTO T085 (T085_T084_Id, ' . $herdadas . ') SELECT ?, ' . $herdadas . ' FROM T085 WHERE T085_T084_Id = ? ORDER BY T085_Id',
                array($id, $originalId)
            );
            if ($copiou === false) {
                throw new \DomainException(self::FALHA);
            }
        }
        foreach ($notas as $nota) {
            $incluir('T085', array('T085_T084_Id' => $id) + $nota);
        }
        // EST005.php:1480-1562: a recusa do título desfaz a importação inteira.
        if (($natureza['D006_Flag_Gera_Contas'] ?? '') === 'P' && $contexto->configuracao('gerarPagarAutoAoImportarCTe') === 'S') {
            $titulo = Escrita::titulo($contexto, $id, $emissao);
            if (!$titulo['ok']) {
                throw new \DomainException((string) $titulo['geral']);
            }
            $gravados[] = array('T015', (string) $titulo['titulo']);
        }
        return array($id, $gravados);
    }

    /**
     * As colunas T084_{Papel}_{Campo} (EST005.php:1158-1234).
     *
     * @param array<string, mixed> $cte
     * @return array<string, string>
     */
    private static function participantes(array $cte): array
    {
        $comum = array('CNPJ', 'IE', 'Nome', 'Rua', 'Numero', 'Bairro', 'Codigo_Cidade_IBGE', 'Cidade', 'UF');
        $papeis = array(
            'Tomador' => array('tomador', array('CPF', 'Nome_Fantasia')),
            'Emitente' => array('emit', array('CEP', 'Telefone')),
            'Remetente' => array('rem', array('CPF', 'CEP', 'Telefone', 'Codigo_Pais', 'Nome_Pais')),
            'Expedidor' => array('exped', array('CPF', 'CEP')),
            'Recebedor' => array('receb', array('CPF', 'CEP')),
            'Destinatario' => array('destinatario', array('CPF', 'CEP', 'Telefone', 'Codigo_Pais', 'Nome_Pais', 'Email')),
        );
        $campos = array();
        foreach ($papeis as $papel => [$quem, $outros]) {
            foreach (array_merge($comum, $outros) as $campo) {
                $campos['T084_' . $papel . '_' . $campo] = $cte[$quem][$campo];
            }
        }
        return $campos;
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

    /** @return array<string, mixed>|string */
    private static function ler(string $xml): array|string
    {
        $anterior = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $ok = $dom->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);
        $grupo = static fn (string $tag): ?\DOMElement => $dom->getElementsByTagName($tag)->item(0);
        $autorizacao = $ok === true ? $grupo('protCTe') : null;
        if ($autorizacao === null) {
            return self::INCOMPLETO;
        }
        $protocolo = self::texto($autorizacao, 'nProt');
        if ($protocolo === '') {
            return self::SEM_PROTOCOLO;
        }
        // A chave sai do protocolo: o CT-e complementar traz antes a chCTe do original. As duas viram nome de arquivo.
        $chave = self::texto($autorizacao, 'chCTe');
        $ide = $grupo('ide');
        $numero = self::texto($ide, 'nCT');
        if ($numero === '' || !ctype_alnum($chave) || !ctype_alnum($protocolo)) {
            return self::INCOMPLETO;
        }
        // EST005.php:835-849: só ICMS00 e ICMSOutraUF trazem valor.
        $icms = $grupo('ICMS00');
        $sufixo = '';
        if ($icms === null) {
            $icms = $grupo('ICMSOutraUF');
            $sufixo = 'OutraUF';
        }
        $numeros = static fn (?\DOMElement $de, string $tag): string => self::texto($de, $tag) ?: '0';
        $pesos = array();
        foreach ($dom->getElementsByTagName('infQ') as $medida) {
            $pesos[self::texto($medida, 'tpMed')] = self::texto($medida, 'qCarga');
        }
        $nfes = array();
        foreach ($dom->getElementsByTagName('infNFe') as $nfe) {
            $nfes[] = self::texto($nfe, 'chave');
        }
        $complementar = $grupo('infCteComp');
        $cte = array(
            'protocolo' => $protocolo,
            'chave' => $chave,
            'numero' => $numero,
            'cfop' => self::texto($ide, 'CFOP'),
            'emissao' => self::texto($ide, 'dhEmi'),
            'modelo' => self::texto($ide, 'mod'),
            'serie' => self::texto($ide, 'serie'),
            'tipo' => self::texto($ide, 'tpCTe'),
            'toma' => self::texto($grupo('toma3'), 'toma'),
            'valor' => $numeros($grupo('vPrest'), 'vTPrest'),
            'base' => $numeros($icms, 'vBC' . $sufixo),
            'aliquota' => $numeros($icms, 'pICMS' . $sufixo),
            'icms' => $numeros($icms, 'vICMS' . $sufixo),
            'st' => $numeros($dom->documentElement, 'vICMSSTRet'),
            'original' => $complementar !== null ? self::texto($complementar, 'chCTe') : self::texto($grupo('infCteSub'), 'chCte'),
            'pesos' => $pesos,
            'nfes' => array_filter($nfes),
            'temToma4' => $grupo('toma4') !== null,
            'temRemetente' => $grupo('rem') !== null,
            'destinatario' => self::participante($grupo('dest')),
            // EST005.php:441: sem dest, o tomador faz as vezes de destinatário na busca do cadastro.
            'dest' => self::participante($grupo('dest') ?? $grupo('toma')),
        );
        foreach (array('emit', 'rem', 'exped', 'receb', 'toma4') as $tag) {
            $cte[$tag] = self::participante($grupo($tag));
        }
        // EST005.php:506-522: sem toma4, quem paga é o participante que o toma3 aponta.
        $aponta = array('0' => 'rem', '1' => 'exped', '2' => 'receb', '3' => 'destinatario')[$cte['toma']] ?? 'toma4';
        $cte['tomador'] = $cte['toma4']['Nome'] === '' ? $cte[$aponta] : $cte['toma4'];
        $cte['tomador']['Nome_Fantasia'] = $cte['tomador']['Nome_Fantasia'] ?: $cte['tomador']['Nome'];
        return $cte;
    }

    /** @return array<string, string> campo da coluna T084_{Papel}_{campo} => valor (EST005.php:480) */
    private static function participante(?\DOMElement $no): array
    {
        return array_map(static fn (string $tag): string => self::texto($no, $tag), array(
            'CNPJ' => 'CNPJ', 'CPF' => 'CPF', 'IE' => 'IE', 'Nome' => 'xNome', 'Nome_Fantasia' => 'xFant', 'Telefone' => 'fone',
            'Rua' => 'xLgr', 'Numero' => 'nro', 'Bairro' => 'xBairro', 'Codigo_Cidade_IBGE' => 'cMun', 'Cidade' => 'xMun',
            'CEP' => 'CEP', 'UF' => 'UF', 'Codigo_Pais' => 'cPais', 'Nome_Pais' => 'xPais', 'Email' => 'email',
        ));
    }

    private static function texto(?\DOMElement $no, string $tag): string
    {
        return trim((string) $no?->getElementsByTagName($tag)->item(0)?->nodeValue);
    }

    /** O cadastro guarda o CNPJ com máscara (EST005.php:459). O substr serve também ao CNPJ com letras. */
    private static function cnpj(string $valor): string
    {
        return strlen($valor) !== 14 ? $valor : substr($valor, 0, 2) . '.' . substr($valor, 2, 3) . '.' . substr($valor, 5, 3)
            . '/' . substr($valor, 8, 4) . '-' . substr($valor, 12, 2);
    }

    private static function cpf(string $valor): string
    {
        return strlen($valor) !== 11 ? $valor : substr($valor, 0, 3) . '.' . substr($valor, 3, 3) . '.' . substr($valor, 6, 3) . '-' . substr($valor, 9, 2);
    }

    /**
     * A consulta que o banco recusa interrompe a importação: não pode valer como "sem linhas".
     *
     * @param list<string|int> $valores
     * @return array<int, array<string, mixed>>
     */
    private static function linhas(Conexao $banco, string $sql, array $valores = array()): array
    {
        $linhas = $banco->consultar($sql, $valores);
        if ($linhas === false) {
            throw new \DomainException(Escrita::FALHA_LEITURA);
        }
        return $linhas;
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
