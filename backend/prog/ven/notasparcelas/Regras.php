<?php

namespace Fx\Prog\Ven\Notasparcelas;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Ven\Crm\Parcelas;
use Fx\Prog\Ven\Notas\Acoes;
use Fx\Prog\Ven\Notas\Pagamento;
use Fx\Prog\Ven\Notas\Regras as DaNota;

/**
 * A edição da parcela (atualizarParcelas, VEN003.php:14019): o prazo segue o vencimento, e o valor novo
 * reparte o que falta entre as parcelas seguintes. A soma continua a do total da nota.
 */
final class Regras extends Base
{
    public const GERE = 'As parcelas nascem no comando Gerar parcelas da nota.';
    public const ULTIMA = 'A última parcela fecha o total da nota. Altere o valor de uma parcela anterior ou gere de novo.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        return self::parcela($contexto, $id) !== null;
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $id = (string) $pedido->acaoId;
        return $id === '' ? self::GERE : DaNota::travaDaAba($contexto, $pedido, 'T118_T007_Id', (string) (self::parcela($contexto, $id)['T118_T007_Id'] ?? ''));
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $parcela = self::parcela($contexto, (string) $pedido->acaoId);
        $nota = $parcela === null ? null : Pagamento::nota($contexto, (string) $parcela['T118_T007_Id']);
        $todas = $parcela === null ? false : self::daNota($contexto, (string) $parcela['T118_T007_Id']);
        $portadores = Pagamento::portadores($contexto);
        if ($parcela === null || $nota === null || $todas === false || $portadores === null) {
            return array('_nota' => Acoes::FALHA);
        }
        $erros = array();
        $campo = static fn (string $nome): string => is_scalar($pedido->campos[$nome] ?? null) ? trim((string) $pedido->campos[$nome]) : '';
        $portador = $campo('T118_D027_Id');
        if ($portador !== '' && $portador !== (string) $parcela['T118_D027_Id'] && !isset($portadores[$portador])) {
            $erros['T118_D027_Id'] = Pagamento::PORTADOR;
        }
        $vencimento = (string) Validacao::dataIso($campo('T118_Data_Vencimento'));
        $numero = (int) $parcela['T118_Numero_Parcela'];
        if ($vencimento < Pagamento::base($contexto, $nota)) {
            $erros['T118_Data_Vencimento'] = Parcelas::ANTES;
        }
        foreach ($todas as $outra) {
            $lado = (int) $outra['T118_Numero_Parcela'] <=> $numero;
            if ($lado !== 0 && ((string) $outra['T118_Data_Vencimento'] <=> $vencimento) === -$lado) {
                $erros['T118_Data_Vencimento'] = Parcelas::FORA_DE_ORDEM;
            }
        }
        $valor = (float) Validacao::convertido('moeda', $campo('T118_Valor_Parcela'), 2);
        $resto = self::resto($contexto, $nota, $todas, $numero, $valor);
        $seguintes = count(array_filter($todas, static fn (array $p): bool => (int) $p['T118_Numero_Parcela'] > $numero));
        if ($valor <= 0 || $resto < 0 || ($seguintes > 0 && $resto < $seguintes)) {
            $erros['T118_Valor_Parcela'] = $valor <= 0 ? 'Informe o valor, maior que zero.' : Parcelas::VALOR_NEGATIVO;
        } elseif ($seguintes === 0 && $resto !== 0) {
            $erros['T118_Valor_Parcela'] = self::ULTIMA;
        }
        return $erros;
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array|false
    {
        $parcela = self::parcela($contexto, $id);
        $nota = $parcela === null ? null : Pagamento::nota($contexto, (string) $parcela['T118_T007_Id']);
        $todas = $parcela === null ? false : self::daNota($contexto, (string) $parcela['T118_T007_Id']);
        if ($parcela === null || $nota === null || $todas === false) {
            return false;
        }
        $numero = (int) $parcela['T118_Numero_Parcela'];
        $passos = array(DaNota::aindaAberta((string) $parcela['T118_T007_Id']), 'UPDATE T118 SET T118_Prazos_Dias = DATEDIFF(T118_Data_Vencimento, ' . Literal::texto(Pagamento::base($contexto, $nota)) . ') WHERE T118_Id = ' . Literal::texto($id));
        $seguintes = array_values(array_filter($todas, static fn (array $p): bool => (int) $p['T118_Numero_Parcela'] > $numero));
        $resto = self::resto($contexto, $nota, $todas, $numero, (float) $parcela['T118_Valor_Parcela']);
        // As seguintes já fecham o total (só mudou o vencimento ou o portador): ficam como foram acertadas.
        if ($resto === (int) round(array_sum(array_map(static fn (array $p): float => (float) $p['T118_Valor_Parcela'], $seguintes)) * 100)) {
            return $passos;
        }
        foreach ($seguintes as $i => $p) {
            // Os centavos que sobram vão um a um às primeiras.
            $centavos = intdiv($resto, count($seguintes)) + ($i < $resto % count($seguintes) ? 1 : 0);
            $passos[] = 'UPDATE T118 SET T118_Valor_Parcela = ' . number_format($centavos / 100, 2, '.', '') . ' WHERE T118_Id = ' . Literal::texto((string) $p['T118_Id']);
        }
        return $passos;
    }

    /** O que falta, em centavos, para as parcelas depois da $numero fecharem o total da nota. */
    private static function resto(Contexto $contexto, array $nota, array $todas, int $numero, float $valor): int
    {
        $total = array_sum(array_map('floatval', Pagamento::valores($contexto, $nota, count($todas))));
        foreach ($todas as $p) {
            $total -= (int) $p['T118_Numero_Parcela'] < $numero ? (float) $p['T118_Valor_Parcela'] : 0;
        }
        return (int) round(($total - $valor) * 100);
    }

    /** @return list<array<string, mixed>>|false */
    private static function daNota(Contexto $contexto, string $nota): array|false
    {
        return $contexto->banco === null ? false : $contexto->banco->consultar(
            'SELECT T118_Id, T118_Numero_Parcela, T118_Data_Vencimento, T118_Valor_Parcela FROM T118 WHERE T118_T007_Id = ? ORDER BY T118_Numero_Parcela', array($nota)
        );
    }

    private static function parcela(Contexto $contexto, string $id): ?array
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar(
            'SELECT T118_T007_Id, T118_Numero_Parcela, T118_Valor_Parcela, T118_D027_Id FROM T118 JOIN T007 ON T007_Id = T118_T007_Id WHERE T118_Id = ? AND T007_C004_Id = ?',
            array($id, $contexto->empresa)
        ) : null;
        return is_array($linhas) ? ($linhas[0] ?? null) : null;
    }
}
