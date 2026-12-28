<?php

namespace Fx\Prog\Crm\Crm;

use Fx\Framework\Contexto;
use Fx\Prog\Ven\Crm\Apoio;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * As abas dos clientes abertos há pouco (T194). tab.php:11 LIMIT 7; form_func-ajax.php:49-73
 * abre, reativa e fecha. O ticket 02 pede que o teto tire a aba mais antiga.
 */
final class Recentes
{
    public const TETO = 7;
    public const OUTRA_EMPRESA = 'Este cliente não é desta empresa.';
    public const INATIVO = 'Este cliente está inativo.';

    /**
     * @return list<array{id: string, rotulo: string}>
     */
    public static function lista(Contexto $contexto): array
    {
        if ($contexto->banco === null) {
            return array();
        }
        $campo = $contexto->configuracao('CRMNomeTab');
        if ($campo !== 'D024_Nome_Empresa' && $campo !== 'D024_Nome_Fantasia') {
            $campo = 'D024_Nome_Fantasia';
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T194_D024_Id, D024_Nome_Empresa, D024_Nome_Fantasia FROM T194'
            . ' INNER JOIN D024 ON D024_Id = T194_D024_Id'
            . ' WHERE T194_C007_Id = ? AND T194_Status = ? ORDER BY T194_Id LIMIT ' . self::TETO,
            array((string) $contexto->usuario, 'A')
        );
        $saida = array();
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $nome = (string) ($linha[$campo] ?? $linha['D024_Nome_Empresa'] ?? '');
            $saida[] = array(
                'id' => (string) ($linha['T194_D024_Id'] ?? ''),
                'rotulo' => substr($nome, 0, 12),
            );
        }
        return $saida;
    }

    /** @return array<string, mixed> */
    public static function abrir(Contexto $contexto, array $dados): array
    {
        if (!$contexto->pode(121)) {
            return Apoio::geral(\Fx\Framework\Servico\Json::SEM_ACESSO);
        }
        $id = Apoio::id($dados['cliente'] ?? '');
        $cliente = self::cliente($contexto, $id);
        if ($cliente === null) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        if (($recusa = self::recusa($contexto, $cliente)) !== null) {
            return Apoio::geral($recusa);
        }
        if ($contexto->banco === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        $atual = $contexto->banco->consultar(
            'SELECT T194_Id, T194_Status FROM T194 WHERE T194_C007_Id = ? AND T194_D024_Id = ? ORDER BY T194_Id DESC LIMIT 1',
            array((string) $contexto->usuario, $id)
        );
        $jaAberto = is_array($atual) && isset($atual[0]) && (string) ($atual[0]['T194_Status'] ?? '') === 'A';
        if (!$jaAberto) {
            self::abrirEspaco($contexto);
            if (is_array($atual) && isset($atual[0])) {
                $contexto->banco->executar(
                    'UPDATE T194 SET T194_Status = ?, T194_Data = CURDATE() WHERE T194_Id = ?',
                    array('A', (string) $atual[0]['T194_Id'])
                );
            } else {
                $contexto->banco->executar(
                    'INSERT INTO T194 (T194_D024_Id, T194_C007_Id, T194_Data, T194_Status) VALUES (?, ?, CURDATE(), ?)',
                    array($id, (string) $contexto->usuario, 'A')
                );
            }
        }
        $painel = Painel::ler($contexto, $id);
        return $painel === null ? Apoio::geral(Apoio::NAO_ACHADO) : array('ok' => true, 'chave' => $id, 'painel' => $painel, 'recentes' => self::lista($contexto));
    }

    /** @return array<string, mixed> */
    public static function fechar(Contexto $contexto, array $dados): array
    {
        $id = Apoio::id($dados['cliente'] ?? '');
        if ($id === '' || $contexto->banco === null) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $contexto->banco->executar(
            'UPDATE T194 SET T194_Status = ? WHERE T194_C007_Id = ? AND T194_D024_Id = ?',
            array('F', (string) $contexto->usuario, $id)
        );
        return array('ok' => true, 'chave' => $id, 'recentes' => self::lista($contexto));
    }

    /** @return array<string, mixed>|null */
    public static function cliente(Contexto $contexto, string $id): ?array
    {
        if ($id === '' || $contexto->banco === null) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D024_Id, D024_C004_Id, D024_Flag_Ativo, D024_Flag_Cliente, D024_Nome_Empresa, D024_Nome_Fantasia,'
            . ' D024_C007_Vendedor_Interno FROM D024 WHERE D024_Id = ?',
            array($id)
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    /** @param array<string, mixed> $cliente */
    public static function recusa(Contexto $contexto, array $cliente): ?string
    {
        if ((string) ($cliente['D024_Flag_Cliente'] ?? '') !== 'S') {
            return Apoio::NAO_ACHADO;
        }
        $empresa = (int) ($cliente['D024_C004_Id'] ?? 0);
        if ($empresa !== 0 && $empresa !== $contexto->empresa) {
            return self::OUTRA_EMPRESA;
        }
        if ((string) ($cliente['D024_Flag_Ativo'] ?? '') !== 'S') {
            return self::INATIVO;
        }
        if (!Carteira::cliente($contexto, (string) ($cliente['D024_Id'] ?? ''))) {
            return Carteira::FORA;
        }
        return null;
    }

    private static function abrirEspaco(Contexto $contexto): void
    {
        if ($contexto->banco === null) {
            return;
        }
        $abertas = $contexto->banco->consultar(
            'SELECT T194_Id FROM T194 WHERE T194_C007_Id = ? AND T194_Status = ? ORDER BY T194_Id',
            array((string) $contexto->usuario, 'A')
        );
        $abertas = is_array($abertas) ? $abertas : array();
        while (count($abertas) >= self::TETO) {
            $velha = array_shift($abertas);
            $contexto->banco->executar(
                'UPDATE T194 SET T194_Status = ? WHERE T194_Id = ?',
                array('F', (string) ($velha['T194_Id'] ?? '0'))
            );
        }
    }
}
