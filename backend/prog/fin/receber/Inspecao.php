<?php

namespace Fx\Prog\Fin\Receber;

/**
 * O título no inspetor e no painel da bancada (modelo F, ADR 0053), igual no receber e no pagar:
 * as seções TÍTULO, SALDO e CLIENTE (ou FORNECEDOR) e a tabela MOVIMENTOS, a conta corrente do
 * título com saldo corrido. Parte do que a janela do título já monta (Titulos::janela).
 */
final class Inspecao
{
    /** O tom do valor da situação, pelo das etiquetas da lista. */
    private const TOM_DA_SITUACAO = array(
        'Vencido' => 'perigo',
        'Perdido' => 'perigo',
        'Parcial' => 'atencao',
        'Cobrança' => 'atencao',
        'Vence hoje' => 'atencao',
        'Recebido' => 'sucesso',
        'Pago' => 'sucesso',
        'A vencer' => 'info',
    );

    /**
     * @param array<string, mixed> $janela o de Titulos::janela (receber) ou Pagar\Titulos::janela
     * @return array{secoes: list<array<string, mixed>>, tabelas: list<array<string, mixed>>}
     */
    public static function doTitulo(array $janela): array
    {
        $receber = ($janela['tipo'] ?? '') === 'receber';
        $v = is_array($janela['valores'] ?? null) ? $janela['valores'] : array();
        $vencido = ($janela['atraso'] ?? '') !== '';
        $documento = array_filter(array(
            ($janela['nota'] ?? '') !== '' ? 'NF-e ' . $janela['nota'] : '',
            ($janela['pedido'] ?? '') !== '' ? 'Pedido ' . $janela['pedido'] : '',
        ));
        $titulo = array(
            self::linha('Situação', (string) ($janela['situacao'] ?? ''), self::TOM_DA_SITUACAO[$janela['situacao'] ?? ''] ?? null),
            self::linha('Duplicata', (string) ($janela['duplicata'] ?? '')),
            self::linha('Parcela', (string) ($janela['parcela'] ?? '')),
            self::linha('Emissão', (string) ($janela['emissao'] ?? '')),
            self::linha('Vencimento', (string) ($janela['vencimento'] ?? ''), $vencido ? 'perigo' : null),
            self::linha('Venc. original', (string) ($janela['vencimentoOriginal'] ?? '')),
            self::linha('Atraso', (string) ($janela['atraso'] ?? ''), $vencido ? 'perigo' : null),
            self::linha($receber ? 'Recebimento' : 'Pagamento', (string) ($janela['recebimento'] ?? '')),
            self::linha('Documento', implode(' · ', $documento)),
            self::linha('Portador', (string) ($janela['portador'] ?? '')),
            self::linha('Conta', (string) ($janela['conta'] ?? '')),
            self::linha($receber ? 'Vendedor' : 'Centro de custo', (string) ($janela['vendedor'] ?? '')),
            self::linha($receber ? 'Nosso número' : 'Cód. de barras', (string) ($janela['nossoNumero'] ?? '')),
            self::linha('Empresa', (string) ($janela['empresa'] ?? '')),
        );
        $saldoAberto = ($v['saldo'] ?? '0,00') !== '0,00';
        $saldo = array(
            self::linha('Duplicata', (string) ($v['duplicata'] ?? ''), null, true),
            self::linha('+ Juros', (string) ($v['juros'] ?? ''), null, true),
            self::linha('− Descontos', (string) ($v['desconto'] ?? ''), null, true),
            self::linha('− Taxas', (string) ($v['taxas'] ?? '')),
            self::linha('= Total', (string) ($v['total'] ?? ''), null, true),
            self::linha($receber ? '− Recebido' : '− Pago', (string) ($v['recebido'] ?? ''), ($v['recebido'] ?? '0,00') !== '0,00' ? 'sucesso' : null, true),
            array('rotulo' => 'Saldo', 'valor' => (string) ($v['saldo'] ?? '0,00'), 'destaque' => true) + ($saldoAberto && $vencido ? array('tom' => 'perigo') : array()),
        );
        $secoes = array(
            array('titulo' => 'Título', 'linhas' => array_values(array_filter($titulo))),
            array('titulo' => 'Saldo', 'linhas' => array_values(array_filter($saldo))),
        );
        $resumo = is_array($janela['resumo'] ?? null) ? $janela['resumo'] : null;
        $pessoa = array(
            self::linha($receber ? 'Cliente' : 'Fornecedor', (string) ($janela['cliente'] ?? '')),
            self::linha('CNPJ/CPF', (string) ($janela['cnpj'] ?? '')),
        );
        if ($resumo !== null) {
            $pessoa[] = self::linha('Em aberto', $resumo['aberto'] . ' · ' . $resumo['abertos']);
            $pessoa[] = self::linha('Vencido', $resumo['vencido'] . ' · ' . $resumo['vencidos'], $resumo['vencido'] !== '0,00' ? 'perigo' : null);
            $pessoa[] = self::linha('Limite', (string) $resumo['limite']);
            $pessoa[] = self::linha('Limite livre', (string) $resumo['livre'], $resumo['livre'] === '' ? null : ($resumo['livreNegativo'] ? 'perigo' : 'sucesso'));
        }
        $secoes[] = array('titulo' => $receber ? 'Cliente' : 'Fornecedor', 'linhas' => array_values(array_filter($pessoa)));
        return array(
            'secoes' => $secoes,
            'tabelas' => array(array(
                'id' => 'movimentos',
                'titulo' => 'Movimentos',
                'colunas' => array(
                    array('rotulo' => 'Data'),
                    array('rotulo' => 'Histórico'),
                    array('rotulo' => 'Portador'),
                    array('rotulo' => 'Débito', 'numero' => true),
                    array('rotulo' => 'Crédito', 'numero' => true),
                    array('rotulo' => 'Saldo', 'numero' => true),
                ),
                'linhas' => is_array($janela['movimentos'] ?? null) ? $janela['movimentos'] : array(),
            )),
        );
    }

    /**
     * Uma linha rótulo/valor; null quando não há o que mostrar. $zero: o valor "0,00" também
     * aparece (a decomposição do saldo); sem ele, zero some (as taxas do pagar).
     *
     * @return array{rotulo: string, valor: string, tom?: string}|null
     */
    private static function linha(string $rotulo, string $valor, ?string $tom = null, bool $zero = false): ?array
    {
        $valor = trim($valor);
        if ($valor === '' || (!$zero && $valor === '0,00')) {
            return null;
        }
        return array('rotulo' => $rotulo, 'valor' => $valor) + ($tom !== null ? array('tom' => $tom) : array());
    }
}
