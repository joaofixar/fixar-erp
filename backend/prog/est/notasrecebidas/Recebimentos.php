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
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_receber' AS fx_origem, T007_Id, T007_Flag_ACP, T007_D006_Id, T007_Numero_Nota_Fiscal,"
            . ' T007_Data_Emissao, T007_Numero_Protocolo_Nfe, T007_Valor_Total_Produtos'
            . ' FROM T007 WHERE T007_Id = ' . $origem . ' AND T007_C004_Id != ' . $contexto->empresa
        );
        $nota = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if (!is_array($nota)) {
            return array('ok' => false, 'geral' => self::SEM_ORIGEM);
        }
        // EST004.php:1851: a nota ACP 6 reusa o XML autorizado. A troca de CFOP do ini não entra aqui.
        if ((string) ($nota['T007_Flag_ACP'] ?? '') === '6') {
            $anoMes = substr((string) ($nota['T007_Data_Emissao'] ?? ''), 0, 7);
            $protocolo = (string) ($nota['T007_Numero_Protocolo_Nfe'] ?? '');
            $caminho = rtrim($contexto->dados, "/\\") . '/nfe/xml/autorizado/' . $anoMes . '/' . $protocolo . '.xml';
            return Importar::receber($contexto, array('nome' => $protocolo . '.xml', 'origem' => $caminho), true, false, false);
        }
        $matriz = (int) $contexto->configuracao('faturamentoMultiEmpresaIdMatriz');
        if ($matriz <= 0) {
            return array('ok' => false, 'geral' => self::SEM_MATRIZ);
        }
        $fornecedor = $contexto->banco->consultar(
            "SELECT 'fx_matriz' AS fx_origem, C004_D024_Id FROM C004 WHERE C004_Id = " . $matriz
        );
        $fornecedorId = is_array($fornecedor) ? (string) ($fornecedor[0]['C004_D024_Id'] ?? '0') : '0';
        if ((int) $fornecedorId <= 0) {
            return array('ok' => false, 'geral' => self::MATRIZ_SEM_FORNECEDOR);
        }
        // shortcut: o mapa faturamentoMultiEmpresaCFOP (EST004.php:1887) é uma linha origem/destino, até o ini estruturado existir.
        $mapa = $contexto->banco->consultar(
            "SELECT 'fx_cfop_mapa' AS fx_origem, destino FROM D006 WHERE origem = " . (int) ($nota['T007_D006_Id'] ?? 0)
        );
        $destino = is_array($mapa) ? (string) ($mapa[0]['destino'] ?? '') : '';
        if ($destino === '' || $destino === '0') {
            return array('ok' => false, 'geral' => self::SEM_CFOP);
        }
        $campos = array(
            'T013_D024_Id' => $fornecedorId,
            'T013_D006_Id' => $destino,
            'T013_Tipo' => '1',
            'T013_Numero_Nota_Fiscal' => (string) ($nota['T007_Numero_Nota_Fiscal'] ?? ''),
            'T013_Data_Emissao' => (string) ($nota['T007_Data_Emissao'] ?? ''),
            'T013_Data_Entrada' => date('Y-m-d'),
            'T013_Valor_Total_Produtos' => (string) ($nota['T007_Valor_Total_Produtos'] ?? '0'),
            'T013_C004_Id' => (string) $contexto->empresa,
        );
        $banco = $contexto->banco;
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => Nota::FALHA);
        }
        $id = self::inserir($banco, 'T013', $campos);
        if ($id === false || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => Nota::FALHA);
        }
        $registro = Auditoria::sql('I', 'T013', $id, array(), 'receber nota ' . $origem, $contexto->usuario, $contexto->ip);
        if ($registro !== '') {
            $banco->executar($registro);
        }
        return array('ok' => true, 'chave' => $id);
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
