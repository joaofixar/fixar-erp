<?php

namespace Fx\Prog\Ven\Notas;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Notas Fiscais no desktop novo (o ven003 do Hardness, menu Vendas > Notas Fiscais [16]), pelos tickets
 * de .scratch/vendas-notas: a lista (01), DANFE, XML e e-mail (03), cancelar (04), inutilizar (05),
 * CC-e (06) e a ficha só de leitura (07). O Incluir (.scratch/incluir-nota, 01) grava o cabeçalho da NF-e
 * sem pedido. Até a troca da entrada, a antiga continua no menu ao lado.
 */
final class Tela extends Base
{
    public const PERMISSAO = 16;

    public function permissao(): ?int
    {
        return self::PERMISSAO;
    }

    public function nome(): string
    {
        return 'Notas Fiscais';
    }

    public function titulo(): string
    {
        return 'Nota fiscal';
    }

    /** A nota que já existe é só leitura: os campos travam junto com o Gravar. */
    public function travaCampos(): bool
    {
        return true;
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    /** As abas Produtos, a Receber e CCe da nota no ven003 (tab.php:110-200), só para consulta. */
    public function filhas(): array
    {
        return array(
            'produtos' => array('rotulo' => 'Produtos', 'tela' => 'ven/notasitens', 'coluna' => 'T008_T007_Id'),
            'receber' => array('rotulo' => 'a Receber', 'tela' => 'ven/notastitulos', 'coluna' => 'T002_T007_Id'),
            'cce' => array('rotulo' => 'CC-e', 'tela' => 'ven/notascce', 'coluna' => 'T199_T007_Id'),
        );
    }

    public function cabecalho(Contexto $contexto, array $valores, ?string $acaoId): array
    {
        if ($acaoId === null || $contexto->banco === null) {
            return array();
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T007_Numero_Nota_Fiscal, T007_Valor_Total, T007_Flag_Cancelada, T007_Flag_Inutilizado, T007_Numero_Protocolo_Nfe, T007_Flag_ACP,'
            . ' D024_Nome_Empresa, D024_Cnpj, D024_Cpf, (SELECT COUNT(*) FROM T199 WHERE T199_T007_Id = T007_Id AND T199_Flag_Enviado = \'S\') AS Cartas'
            . ' FROM T007 LEFT JOIN D024 ON D024_Id = T007_D024_Id WHERE T007_Id = ? AND T007_C004_Id = ?',
            array($acaoId, $contexto->empresa)
        );
        $n = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($n === null) {
            return array();
        }
        $selos = array(match (true) {
            ($n['T007_Flag_Cancelada'] ?? '') === 'S' => 'Cancelada',
            ($n['T007_Flag_Inutilizado'] ?? '') === 'S' => 'Inutilizada',
            !in_array((string) $n['T007_Flag_ACP'], array('6', '8'), true) => Formulario::MODELOS[(string) $n['T007_Flag_ACP']] ?? 'Sem modelo',
            trim((string) $n['T007_Numero_Protocolo_Nfe']) !== '' => 'Autorizada',
            default => 'Não transmitida',
        });
        if ((int) $n['Cartas'] > 0) {
            $selos[] = 'CC-e';
        }
        $documento = trim((string) $n['D024_Cnpj']) !== '' ? (string) $n['D024_Cnpj'] : (string) $n['D024_Cpf'];
        return array(
            'titulo' => 'Nota ' . $n['T007_Numero_Nota_Fiscal'] . ' · ' . trim((string) $n['D024_Nome_Empresa']),
            'resumo' => array(
                array('rotulo' => 'CNPJ/CPF', 'valor' => $documento),
                array('rotulo' => 'Total', 'valor' => number_format((float) $n['T007_Valor_Total'], 2, ',', '.')),
            ),
            'selos' => $selos,
        );
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return $aba === '' ? Acoes::comandos() : array();
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return Acoes::executar($nome, $contexto, array_map('strval', (array) ($dados['chaves'] ?? array())), $dados);
    }
}
