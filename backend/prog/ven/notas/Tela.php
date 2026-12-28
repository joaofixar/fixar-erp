<?php

namespace Fx\Prog\Ven\Notas;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Expedicao\Transmissao;

/**
 * Notas Fiscais no desktop novo (o ven003 do Hardness, menu Vendas > Notas Fiscais [16]), pelos tickets
 * de .scratch/vendas-notas: a lista (01), DANFE, XML e e-mail (03), cancelar (04), inutilizar (05),
 * CC-e (06) e a ficha (07). A NF-e sem pedido (.scratch/incluir-nota) nasce no Incluir (01) e, enquanto
 * aberta, tem cabeçalho, itens, parcelas e referências editáveis (02), se finaliza (03), se transmite e se
 * exclui (04). Até a troca da entrada, a antiga
 * continua no menu ao lado.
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

    /** Na nota travada (Regras::trava) os campos travam junto com o Gravar. */
    public function travaCampos(): bool
    {
        return true;
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    /** As abas da nota no ven003 (tab.php:110-200): os itens, as parcelas e as referências se editam na nota aberta. */
    public function filhas(): array
    {
        return array(
            'produtos' => array('rotulo' => 'Produtos', 'tela' => 'ven/notasitens', 'coluna' => 'T008_T007_Id', 'edicao' => 'aoLado'),
            'parcelas' => array('rotulo' => 'Parcelas', 'tela' => 'ven/notasparcelas', 'coluna' => 'T118_T007_Id', 'edicao' => 'aoLado'),
            'referencias' => array('rotulo' => 'Notas referenciadas', 'tela' => 'ven/notasreferencias', 'coluna' => 'T132_T007_Id', 'edicao' => 'aoLado'),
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
            'SELECT T007_Numero_Nota_Fiscal, T007_Valor_Total, T007_Valor_Total_Produtos, T007_Valor_Frete, T007_Flag_Cancelada, T007_Flag_Inutilizado, T007_Numero_Protocolo_Nfe, T007_Flag_ACP, T007_Flag_Travar_Nota,'
            . ' ' . Transmissao::situacao() . ' AS Situacao, ' . Transmissao::motivo() . ' AS Motivo,'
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
            ($n['T007_Flag_Travar_Nota'] ?? '') === 'N' => 'Em digitação',
            default => ($n['Situacao'] ?? 'Gerada') === 'Gerada' ? 'Não transmitida' : (string) $n['Situacao'],
        });
        if ((int) $n['Cartas'] > 0) {
            $selos[] = 'CC-e';
        }
        $valor = static fn (string $coluna): string => number_format((float) ($n[$coluna] ?? 0), 2, ',', '.');
        $documento = trim((string) $n['D024_Cnpj']) !== '' ? (string) $n['D024_Cnpj'] : (string) $n['D024_Cpf'];
        return array(
            'titulo' => 'Nota ' . $n['T007_Numero_Nota_Fiscal'] . ' · ' . trim((string) $n['D024_Nome_Empresa']),
            'resumo' => array_merge(array(
                array('rotulo' => 'CNPJ/CPF', 'valor' => $documento),
                array('rotulo' => 'Produtos', 'valor' => $valor('T007_Valor_Total_Produtos')),
                array('rotulo' => 'Frete', 'valor' => $valor('T007_Valor_Frete')),
                array('rotulo' => 'Total', 'valor' => $valor('T007_Valor_Total')),
            ), trim((string) ($n['Motivo'] ?? '')) === '' || trim((string) $n['T007_Numero_Protocolo_Nfe']) !== '' ? array() : array(array('rotulo' => 'Sefaz', 'valor' => trim((string) $n['Motivo'])))),
            'selos' => $selos,
        );
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return $acaoId === null || $acaoId === '' ? array() : array_merge(Pagamento::comandos($contexto, $acaoId), NaoTransmitida::comandos($contexto, $acaoId));
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return $aba === '' ? Acoes::comandos() : array();
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (in_array($nome, array(Pagamento::ALIQUOTAS, Pagamento::PARCELAS), true)) {
            return Pagamento::executar($nome, $contexto, (string) ($dados['chave'] ?? ''), $dados);
        }
        if ($nome === Finalizacao::FINALIZAR) {
            return Finalizacao::executar($contexto, (string) ($dados['chave'] ?? ''), ($dados['confirmado'] ?? '') === 'S');
        }
        if (in_array($nome, NaoTransmitida::COMANDOS, true)) {
            return NaoTransmitida::executar($nome, $contexto, (string) ($dados['chave'] ?? ''), ($dados['confirmado'] ?? '') === 'S');
        }
        return Acoes::executar($nome, $contexto, array_map('strval', (array) ($dados['chaves'] ?? array())), $dados);
    }
}
