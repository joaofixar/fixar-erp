<?php

namespace Fx\Prog\Crm\Crm;

use Fx\Framework\Contexto;
use Fx\Prog\Ven\Crm\Apoio;

/**
 * O painel do cliente (crm001ContentPrincipalCRM): cadastro (outro.php:8-114), financeiro
 * recente (outro.php:116-226) e observações (outro.php:351-361).
 */
final class Painel
{
    /** @return array<string, mixed>|null */
    public static function ler(Contexto $contexto, string $id): ?array
    {
        $id = Apoio::id($id);
        $cliente = Recentes::cliente($contexto, $id);
        if ($cliente === null || $contexto->banco === null) {
            return null;
        }
        if (($recusa = Recentes::recusa($contexto, $cliente)) !== null && $recusa !== Recentes::INATIVO) {
            return null;
        }
        $cadastro = $contexto->banco->consultar(
            'SELECT D024_Id, D024_Nome_Empresa, D024_Nome_Fantasia, D024_Endereco, D024_Numero, D024_Bairro,'
            . ' D024_Cnpj, D024_Cpf, D024_Inscricao_Estadual, D024_E_Mail, D024_DDD_Telefone_1, D024_Telefone_1,'
            . ' D024_Nome_Contato, D024_Observacao_Comercial, D024_Observacao_Financeiro, D024_Valor_Limite,'
            . ' D024_Data_Cadastro, D020_Nome_Cidade, D018_UF, C007_Primeiro_Nome'
            . ' FROM D024 LEFT JOIN D020 ON D020_Id = D024_D020_Id LEFT JOIN D018 ON D018_Id = D024_D018_Id'
            . ' LEFT JOIN C007 ON C007_Id = D024_C007_Vendedor_Interno WHERE D024_Id = ?',
            array($id)
        );
        $linha = is_array($cadastro) && isset($cadastro[0]) ? $cadastro[0] : array();
        $desde = date('Y-m-d', strtotime('-12 months'));
        $ultima = $contexto->banco->consultar(
            'SELECT T007_Data_Emissao FROM T007 WHERE T007_D024_Id = ? AND T007_Data_Emissao >= ?'
            . " AND T007_Flag_Cancelada != 'S' AND T007_Valor_Total > 0 ORDER BY T007_Data_Emissao DESC LIMIT 1",
            array($id, $desde)
        );
        // outro.php:145-153: a maior compra dos últimos 12 meses.
        $maior = $contexto->banco->consultar(
            'SELECT T007_Valor_Total FROM T007 WHERE T007_D024_Id = ? AND T007_Data_Emissao >= ?'
            . " AND T007_Flag_Cancelada = 'N' ORDER BY T007_Valor_Total DESC, T007_Data_Emissao DESC LIMIT 1",
            array($id, $desde)
        );
        $atraso = $contexto->banco->consultar(
            'SELECT DATEDIFF(T002_Data_Recebimento, T002_Data_Vencimento) AS dias FROM T002'
            . ' WHERE T002_Data_Recebimento > T002_Data_Vencimento AND T002_D024_Id = ? AND T002_Data_Emissao >= ?'
            . " AND T002_Flag_Cancelada = 'N' AND (T002_T002_Id_Agrupado <= 0 OR T002_T002_Id_Agrupado IS NULL)"
            . ' ORDER BY dias DESC LIMIT 1',
            array($id, $desde)
        );
        // outro.php:199-217: à pagar e atrasado dos últimos 12 meses.
        $saldo = $contexto->banco->consultar(
            'SELECT SUM(T002_Valor_Saldo) AS aberto FROM T002 WHERE T002_D024_Id = ? AND T002_Data_Emissao >= ?'
            . " AND T002_Data_Recebimento = '0000-00-00' AND (T002_T002_Id_Agrupado <= 0 OR T002_T002_Id_Agrupado IS NULL)"
            . " AND T002_Flag_Cancelada = 'N'",
            array($id, $desde)
        );
        $atrasado = $contexto->banco->consultar(
            'SELECT SUM(T002_Valor_Saldo) AS atrasado FROM T002 WHERE T002_D024_Id = ? AND T002_Data_Emissao >= ?'
            . " AND CURRENT_DATE() > T002_Data_Vencimento AND T002_Data_Recebimento = '0000-00-00'"
            . " AND (T002_T002_Id_Agrupado <= 0 OR T002_T002_Id_Agrupado IS NULL) AND T002_Flag_Cancelada = 'N'",
            array($id, $desde)
        );
        $documento = (string) (($linha['D024_Cnpj'] ?? '') !== '' ? $linha['D024_Cnpj'] : ($linha['D024_Cpf'] ?? ''));
        return array(
            'id' => $id,
            'cadastro' => array(
                'razao' => (string) ($linha['D024_Nome_Empresa'] ?? ''),
                'fantasia' => (string) ($linha['D024_Nome_Fantasia'] ?? ''),
                'endereco' => trim((string) ($linha['D024_Endereco'] ?? '') . ' ' . (string) ($linha['D024_Numero'] ?? '')),
                'bairro' => (string) ($linha['D024_Bairro'] ?? ''),
                'cidade' => trim((string) ($linha['D020_Nome_Cidade'] ?? '') . '/' . (string) ($linha['D018_UF'] ?? ''), '/'),
                'documento' => $documento,
                'ie' => (string) ($linha['D024_Inscricao_Estadual'] ?? ''),
                'telefone' => trim((string) ($linha['D024_DDD_Telefone_1'] ?? '') . '-' . (string) ($linha['D024_Telefone_1'] ?? ''), '-'),
                'contato' => (string) ($linha['D024_Nome_Contato'] ?? ''),
                'email' => (string) ($linha['D024_E_Mail'] ?? ''),
                'vendedor' => (string) ($linha['C007_Primeiro_Nome'] ?? ''),
            ),
            'financeiro' => array(
                'limite' => (string) ($linha['D024_Valor_Limite'] ?? ''),
                'ultimaCompra' => (string) ($ultima[0]['T007_Data_Emissao'] ?? ''),
                'maiorCompra' => (string) ($maior[0]['T007_Valor_Total'] ?? ''),
                'maiorAtraso' => (string) ($atraso[0]['dias'] ?? ''),
                'aberto' => (string) ($saldo[0]['aberto'] ?? ''),
                'atrasado' => (string) ($atrasado[0]['atrasado'] ?? ''),
            ),
            'observacoes' => array(
                'comercial' => (string) ($linha['D024_Observacao_Comercial'] ?? ''),
                'financeiro' => (string) ($linha['D024_Observacao_Financeiro'] ?? ''),
            ),
        );
    }
}
