<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * Anexos do orçamento (T188, ven001/grid.php:1447) e do pedido (T167, VEN001.php:2420).
 * Os do cliente (D087, cad001/grid.php:1178) aparecem na mesma lista, só para leitura.
 * Abrir confere a permissão da tela e a Empresa do documento.
 */
final class Anexos
{
    /**
     * @param array<string, mixed> $documento
     * @return array<string, mixed>
     */
    public static function completar($banco, array $documento, string $clienteId, string $tabela, string $coluna, string $id): array
    {
        $doDocumento = self::linhas($banco, $tabela, $coluna, $id, false);
        if ($doDocumento === null) {
            return array('erro' => Documentos::FALHA);
        }
        $doCliente = $clienteId !== '' && ctype_digit($clienteId)
            ? self::linhas($banco, 'D087', 'D087_D024_Id', $clienteId, true)
            : array();
        if ($doCliente === null) {
            return array('erro' => Documentos::FALHA);
        }
        $documento['anexos'] = count($doDocumento);
        $documento['arquivos'] = array_merge($doDocumento, $doCliente);
        return $documento;
    }

    /** @return list<array<string, mixed>>|null */
    private static function linhas($banco, string $tabela, string $coluna, string $id, bool $somenteLeitura): ?array
    {
        $linhas = $banco->consultar(
            'SELECT ' . $tabela . '_Id AS id, ' . $tabela . '_Descricao AS descricao, '
            . $tabela . '_Nome_Arquivo AS nome, ' . $tabela . '_Data_Hora_Upload AS quando, C007_Primeiro_Nome AS quem'
            . ' FROM ' . $tabela
            . ' LEFT JOIN C007 AS Quem ON Quem.C007_Id = ' . $tabela . '_C007_Id'
            . ' WHERE ' . $coluna . ' = ' . $id
            . ' ORDER BY ' . $tabela . '_Id'
        );
        if ($linhas === false) {
            return null;
        }
        return array_map(static function (array $linha) use ($somenteLeitura): array {
            return array(
                'id' => (string) ($linha['id'] ?? ''),
                'descricao' => (string) ($linha['descricao'] ?? ''),
                'nome' => (string) ($linha['nome'] ?? ''),
                'quem' => (string) ($linha['quem'] ?? ''),
                'quando' => (string) ($linha['quando'] ?? ''),
                'somenteLeitura' => $somenteLeitura,
            );
        }, $linhas);
    }

    public static function incluir(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        if (($dados['origem'] ?? '') === 'cliente') {
            return Apoio::geral('Os anexos do cliente são só para leitura.');
        }
        $chave = Apoio::id($dados['chave'] ?? '');
        $descricao = trim((string) ($dados['descricao'] ?? ''));
        $nome = trim((string) ($dados['nome'] ?? ''));
        if ($chave === '' || $descricao === '' || $nome === '') {
            return Apoio::erros(array(
                'descricao' => $descricao === '' ? 'Não pode ser vazio.' : '',
                'nome' => $nome === '' ? 'Não pode ser vazio.' : '',
            ));
        }
        $pedido = ($dados['tipo'] ?? '') === 'pedido';
        $pai = $pedido ? 'T005' : 'T003';
        $tabela = $pedido ? 'T167' : 'T188';
        $docs = $banco->consultar(
            'SELECT ' . $pai . '_Id, ' . $pai . '_C004_Id FROM ' . $pai . ' WHERE ' . $pai . '_Id = ' . $chave
        );
        if ($docs === false) {
            return Apoio::geral(Apoio::FALHA);
        }
        if (!isset($docs[0]) || (string) ($docs[0][$pai . '_C004_Id'] ?? '') !== (string) $contexto->empresa) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $sql = 'INSERT INTO ' . $tabela . ' ('
            . $tabela . '_' . $pai . '_Id, ' . $tabela . '_C007_Id, ' . $tabela . '_Nome_Arquivo, '
            . $tabela . '_Descricao, ' . $tabela . '_Data_Hora_Upload) VALUES ('
            . $chave . ', ' . $contexto->usuario . ', ' . Literal::texto($nome) . ', '
            . Literal::texto($descricao) . ', ' . Literal::texto(date('Y-m-d H:i:s')) . ')';
        [$gerado, $gravou] = Apoio::gravar($banco, array($sql));
        return $gravou === null ? Apoio::geral(Apoio::FALHA) : Apoio::ok($gerado);
    }

    /** null = não há o arquivo nesta Empresa (404). */
    public static function abrir(Contexto $contexto, array $dados): ?array
    {
        $banco = $contexto->banco;
        $id = Apoio::id((string) ($dados['id'] ?? ''));
        if ($banco === null || $id === '') {
            return null;
        }
        $origem = (string) ($dados['origem'] ?? 'documento');
        if ($origem === 'cliente') {
            $linhas = $banco->consultar(
                'SELECT D087_Id, D087_Nome_Arquivo, D087_Descricao, D024_C004_Id, D087_D024_Id'
                . ' FROM D087 INNER JOIN D024 ON D024_Id = D087_D024_Id WHERE D087_Id = ' . $id
            );
            if ($linhas === false) {
                return array('erro' => Documentos::FALHA);
            }
            if (!isset($linhas[0])) {
                return null;
            }
            $empresa = (string) ($linhas[0]['D024_C004_Id'] ?? '');
            if ($empresa !== '' && $empresa !== '0' && $empresa !== (string) $contexto->empresa) {
                return null;
            }
            if (!Carteira::cliente($contexto, (string) ($linhas[0]['D087_D024_Id'] ?? ''))) {
                return null;
            }
            return array(
                'nome' => (string) ($linhas[0]['D087_Nome_Arquivo'] ?? ''),
                'descricao' => (string) ($linhas[0]['D087_Descricao'] ?? ''),
            );
        }
        $pedido = ($dados['tipo'] ?? '') === 'pedido';
        $tabela = $pedido ? 'T167' : 'T188';
        $pai = $pedido ? 'T005' : 'T003';
        $linhas = $banco->consultar(
            'SELECT ' . $tabela . '_Nome_Arquivo AS nome, ' . $tabela . '_Descricao AS descricao, ' . $pai . '_C004_Id AS empresa, ' . $pai . '_D024_Id AS cliente'
            . ' FROM ' . $tabela
            . ' INNER JOIN ' . $pai . ' ON ' . $pai . '_Id = ' . $tabela . '_' . $pai . '_Id'
            . ' WHERE ' . $tabela . '_Id = ' . $id
        );
        if ($linhas === false) {
            return array('erro' => Documentos::FALHA);
        }
        if (!isset($linhas[0]) || (string) ($linhas[0]['empresa'] ?? '') !== (string) $contexto->empresa) {
            return null;
        }
        if (!Carteira::cliente($contexto, (string) ($linhas[0]['cliente'] ?? ''))) {
            return null;
        }
        return array(
            'nome' => (string) ($linhas[0]['nome'] ?? ''),
            'descricao' => (string) ($linhas[0]['descricao'] ?? ''),
        );
    }
}
