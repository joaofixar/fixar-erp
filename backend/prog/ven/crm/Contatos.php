<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Contexto;
use Fx\Prog\Cad\Contatos\Regras as RegrasDoContato;

/**
 * Os contatos do cliente (D013) no cabeçalho do orçamento e do pedido: a lista para escolher,
 * o contato que o documento usa quando ninguém escolhe (o primeiro ativo do cliente) e a edição
 * rápida (nome, telefone, celular, e-mail, função) sem sair do documento. As regras de gravar são
 * as da aba Contatos do cliente (cad/contatos: C029 232 trava, D013A marca inclusão e alteração).
 */
final class Contatos
{
    public const DE_OUTRO = 'Este contato não é do cliente do documento.';

    /** @param array<string, mixed> $dados */
    public static function lista(Contexto $contexto, array $dados): ?array
    {
        $cliente = Apoio::id((string) ($dados['cliente'] ?? ''));
        if ($contexto->banco === null) {
            return array('erro' => Documentos::FALHA);
        }
        if ($cliente === '' || !Carteira::cliente($contexto, $cliente)) {
            return array('contatos' => array());
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D013_Id, D013_Nome_Contato, D013_Funcao, D013_DDD_Telefone_1, D013_Telefone_1, D013_DDD_Celular, D013_Celular, D013_E_Mail'
            . ' FROM D013 WHERE D013_D024_Id = ' . $cliente . " AND IFNULL(D013_Flag_Ativo, 'S') <> 'N'"
            . ' ORDER BY D013_Id LIMIT 200'
        );
        if ($linhas === false) {
            return array('erro' => Documentos::FALHA);
        }
        $contatos = array();
        foreach ($linhas as $linha) {
            $contatos[] = self::contato($linha);
        }
        return array('contatos' => $contatos, 'podeEditar' => !$contexto->pode(RegrasDoContato::TRAVA));
    }

    /**
     * O contato para gravar no documento. Mandado: tem de ser do cliente (vazio limpa). Não mandado:
     * fica o que estava; documento novo, ou cliente trocado, fica com o primeiro do cliente.
     *
     * @param array<string, mixed> $dados
     * @return array{id: string}|array{erro: string}
     */
    public static function doDocumento(Contexto $contexto, array $dados, string $cliente, ?string $atual, bool $trocouCliente): array
    {
        if (array_key_exists('contato', $dados)) {
            $id = Apoio::id((string) $dados['contato']);
            if ($id === '') {
                return array('id' => 'NULL');
            }
            $linhas = $contexto->banco?->consultar('SELECT D013_D024_Id FROM D013 WHERE D013_Id = ' . $id);
            if (!is_array($linhas)) {
                return array('erro' => Apoio::FALHA);
            }
            if (!isset($linhas[0]) || (string) ($linhas[0]['D013_D024_Id'] ?? '') !== $cliente) {
                return array('erro' => self::DE_OUTRO);
            }
            return array('id' => $id);
        }
        if ($atual !== null && !$trocouCliente) {
            $id = Apoio::id($atual);
            return array('id' => $id === '' ? 'NULL' : $id);
        }
        $primeiro = self::primeiro($contexto, $cliente);
        return array('id' => $primeiro === '' ? 'NULL' : $primeiro);
    }

    public static function primeiro(Contexto $contexto, string $cliente): string
    {
        if ($cliente === '' || $contexto->banco === null) {
            return '';
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D013_Id FROM D013 WHERE D013_D024_Id = ' . $cliente . " AND IFNULL(D013_Flag_Ativo, 'S') <> 'N' ORDER BY D013_Id LIMIT 1"
        );
        return is_array($linhas) && isset($linhas[0]) ? (string) ($linhas[0]['D013_Id'] ?? '') : '';
    }

    /**
     * Inclui ou altera um contato do cliente. Devolve a chave e o contato como a lista mostra.
     *
     * @param array<string, mixed> $dados
     */
    public static function gravar(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        if ($contexto->pode(RegrasDoContato::TRAVA)) {
            return Apoio::geral(RegrasDoContato::MENSAGEM);
        }
        $cliente = Apoio::id((string) ($dados['cliente'] ?? ''));
        if ($cliente === '') {
            return Apoio::erros(array('nome' => 'Escolha o cliente antes.'));
        }
        $nome = trim((string) ($dados['nome'] ?? ''));
        if ($nome === '') {
            return Apoio::erros(array('nome' => 'Não pode ser vazio.'));
        }
        $erros = array();
        $valores = array(
            'D013_Nome_Contato' => Apoio::textoCabido($nome, 40),
            'D013_Funcao' => Apoio::textoCabido((string) ($dados['funcao'] ?? ''), 40),
            'D013_E_Mail' => Apoio::textoCabido((string) ($dados['email'] ?? ''), 60),
        );
        foreach (array('telefone' => array('D013_DDD_Telefone_1', 'D013_Telefone_1'), 'celular' => array('D013_DDD_Celular', 'D013_Celular')) as $campo => [$colunaDdd, $coluna]) {
            $fone = self::fone((string) ($dados[$campo] ?? ''));
            if ($fone === null) {
                $erros[$campo] = 'Use (DDD) número, como (41) 3122-0000.';
                continue;
            }
            $valores[$colunaDdd] = $fone['ddd'] === '' ? 'NULL' : $fone['ddd'];
            $valores[$coluna] = Apoio::textoCabido($fone['numero'], 30);
        }
        $email = trim((string) ($dados['email'] ?? ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $erros['email'] = 'E-mail inválido.';
        }
        if ($erros !== array()) {
            return Apoio::erros($erros);
        }
        $id = Apoio::id((string) ($dados['id'] ?? ''));
        if ($id !== '') {
            $linhas = $banco->consultar('SELECT D013_D024_Id FROM D013 WHERE D013_Id = ' . $id);
            if (!is_array($linhas)) {
                return Apoio::geral(Apoio::FALHA);
            }
            if (!isset($linhas[0]) || (string) ($linhas[0]['D013_D024_Id'] ?? '') !== $cliente) {
                return Apoio::geral(self::DE_OUTRO);
            }
            $sets = array();
            foreach ($valores as $coluna => $valor) {
                $sets[] = $coluna . ' = ' . $valor;
            }
            $passos = array(
                'UPDATE D013 SET ' . implode(', ', $sets) . ' WHERE D013_Id = ' . $id . ' AND D013_D024_Id = ' . $cliente,
                'INSERT INTO D013A (D013A_D013_Id, D013A_Data_Ultima_Alteracao) VALUES (' . $id . ', NOW())'
                . ' ON DUPLICATE KEY UPDATE D013A_Data_Ultima_Alteracao = NOW()',
            );
            if (Apoio::transacao($banco, $passos) !== null) {
                return Apoio::geral(Apoio::FALHA);
            }
            return Apoio::ok($id);
        }
        // D013_Senha é NOT NULL sem padrão (a senha do portal, que o contato daqui não tem).
        $valores['D013_D024_Id'] = $cliente;
        $valores['D013_Flag_Ativo'] = "'S'";
        $valores['D013_Senha'] = "''";
        $banco->iniciar();
        $sql = 'INSERT INTO D013 (' . implode(', ', array_keys($valores)) . ') VALUES (' . implode(', ', $valores) . ')';
        $novo = $banco->executar($sql);
        if ($novo === false) {
            Apoio::registrarFalha($banco, $sql);
            $banco->desfazer();
            return Apoio::geral(Apoio::FALHA);
        }
        $marca = 'INSERT INTO D013A (D013A_D013_Id, D013A_Data_Inclusao) VALUES (' . $novo . ', NOW())'
            . ' ON DUPLICATE KEY UPDATE D013A_Data_Inclusao = NOW()';
        if ($banco->executar($marca) === false) {
            Apoio::registrarFalha($banco, $marca);
            $banco->desfazer();
            return Apoio::geral(Apoio::FALHA);
        }
        $banco->confirmar();
        return Apoio::ok((string) $novo);
    }

    /** "(41) 3122-0000", "41 31220000" ou só o número. null = não dá para ler. */
    public static function fone(string $texto): ?array
    {
        $texto = trim($texto);
        if ($texto === '') {
            return array('ddd' => '', 'numero' => '');
        }
        if (preg_match('/^\(?\s*(\d{2})\s*\)?\s*([\d\s.-]{8,})$/', $texto, $m) === 1) {
            return array('ddd' => $m[1], 'numero' => trim($m[2]));
        }
        if (preg_match('/^[\d\s.-]{8,}$/', $texto) === 1) {
            return array('ddd' => '', 'numero' => $texto);
        }
        return null;
    }

    /** @param array<string, mixed> $linha */
    private static function contato(array $linha): array
    {
        $fone = static function ($ddd, $numero): string {
            $numero = trim((string) $numero);
            $ddd = trim((string) $ddd);
            return $numero === '' ? '' : ($ddd !== '' && $ddd !== '0' ? '(' . $ddd . ') ' : '') . $numero;
        };
        return array(
            'id' => (string) ($linha['D013_Id'] ?? ''),
            'nome' => trim((string) ($linha['D013_Nome_Contato'] ?? '')),
            'funcao' => trim((string) ($linha['D013_Funcao'] ?? '')),
            'telefone' => $fone($linha['D013_DDD_Telefone_1'] ?? '', $linha['D013_Telefone_1'] ?? ''),
            'celular' => $fone($linha['D013_DDD_Celular'] ?? '', $linha['D013_Celular'] ?? ''),
            'email' => trim((string) ($linha['D013_E_Mail'] ?? '')),
        );
    }
}
