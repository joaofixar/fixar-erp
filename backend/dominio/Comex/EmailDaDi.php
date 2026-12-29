<?php

declare(strict_types=1);

namespace Fx\Dominio\Comex;

use Fx\Dominio\Email\Caixa;
use Fx\Dominio\Email\Enderecos;
use Fx\Dominio\Email\Formato;
use Fx\Dominio\Email\Modelo;
use Fx\Framework\Contexto;

/**
 * O e-mail do processo de importação (docs/adr/0062), com a situação do checklist. O assunto é o do
 * IMP003::montarEmail (IMP003.php:82-106); o destinatário padrão passa do fornecedor para o despachante, que é a quem
 * este e-mail avisa. O campo `cliente` fica vazio, como na ordem de compra: o D024 aqui é fornecedor.
 */
final class EmailDaDi implements Modelo
{
    public const NAO_ACHADO = 'D.I. não encontrada.';
    public const FALHA = 'Não foi possível ler a D.I.';

    public function chave(): string
    {
        return 'di';
    }

    public function permissoes(): array
    {
        return array(49);
    }

    public function rascunho(Contexto $contexto, int $id): array|string
    {
        $linhas = $contexto->banco?->consultar(
            "SELECT 'fx_di_email' AS fx_origem, T075_Id, T075_Numero_DI, D024_Nome_Empresa, D119_Nome, D119_Email, C004_Nome_Empresa, C004_Nome_Abreviado FROM T075"
            . ' LEFT JOIN D024 ON D024_Id = T075_D024_Id LEFT JOIN D119 ON D119_Id = T075_D119_Id LEFT JOIN C004 ON C004_Id = T075_C004_Id WHERE T075_Id = ? AND T075_C004_Id = ?',
            array($id, $contexto->empresa)
        );
        // Os itens do cadastro que a D.I. ainda não tem contam como pendentes.
        $checklist = $contexto->banco?->consultar(
            "SELECT 'fx_di_email_checklist' AS fx_origem, D122_Descricao, T161_Flag_Ok, T161_Data, T161_Observacao FROM D122 LEFT JOIN T161 ON T161_D122_Id = D122_Id AND T161_T075_Id = ? ORDER BY D122_Id",
            array($id)
        );
        if (!is_array($linhas) || !is_array($checklist)) {
            return self::FALHA;
        }
        $d = $linhas[0] ?? null;
        if ($d === null) {
            return self::NAO_ACHADO;
        }
        $despachante = trim((string) $d['D119_Nome']);
        $numero = trim((string) $d['T075_Numero_DI']);
        $resumo = array();
        foreach (array('Processo' => (string) $id, 'Número D.I.' => $numero, 'Fornecedor' => trim((string) $d['D024_Nome_Empresa']), 'Despachante' => $despachante) as $rotulo => $valor) {
            if ($valor !== '') {
                $resumo[] = array('rotulo' => $rotulo, 'valor' => $valor);
            }
        }
        return array(
            'documento' => 'DI ' . $id,
            'titulo' => 'Declaração de importação ' . ($numero !== '' ? $numero : $id),
            'cliente' => '',
            'empresa' => trim((string) $d['C004_Nome_Abreviado']) ?: trim((string) $d['C004_Nome_Empresa']),
            'para' => Enderecos::ler((string) $d['D119_Email']),
            'cc' => array(),
            'assunto' => 'Declaração de Importação [' . $id . ']',
            'texto' => ($despachante === '' ? '' : $despachante . ",\n\n") . 'Segue a situação do processo de importação ' . $id . '.',
            'resumo' => $resumo,
            'itens' => array(
                'colunas' => array('Checklist', 'Situação', 'Data', 'Observação'),
                'numericas' => array(),
                'linhas' => array_map(static fn (array $l): array => array(
                    trim((string) $l['D122_Descricao']),
                    $l['T161_Flag_Ok'] === 'S' ? 'OK' : 'Pendente',
                    Formato::dia((string) $l['T161_Data']),
                    trim((string) $l['T161_Observacao']),
                ), array_values($checklist)),
            ),
            'anexos' => array(),
            'avisos' => array(),
        );
    }

    public function remetente(Contexto $contexto): ?array
    {
        return $contexto->banco === null ? null : Caixa::doUsuario($contexto->banco, $contexto->usuario);
    }

    public function anexos(Contexto $contexto, int $id): array|string
    {
        return array();
    }

    public function enviado(Contexto $contexto, int $id): void
    {
        // A D.I. não guarda a data do envio: o histórico (fx_email_envio) e a T139 (Di\Email) são a marca.
    }
}
