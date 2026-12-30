<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;

/**
 * Adicionar parcela na cotação (EST015::inserirParcela, EST015.php:3423) e na OC (EST016.php:3194): a primeira leva o total e
 * o 1º vencimento; as outras vêm depois da última, com valor zero, para a pessoa preencher.
 *
 * Diferença: o vencimento da próxima conta do vencimento da última; lá, contava de hoje, e andava quando a parcela entrava
 * em outro dia.
 */
final class Parcela
{
    public const FALHA = 'Não foi possível gravar na base local.';

    /**
     * @param 'T220'|'T226' $tabela
     * @param 'T218'|'T224' $dono
     * @param array<string, mixed> $dados
     * @return array<string, mixed>
     */
    public static function adicionar(Contexto $contexto, string $tabela, string $dono, string $id, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $linhas = $banco->consultar("SELECT 'fx_parcela_dono' AS fx_origem, {$dono}_Valor_Total AS Total, CURDATE() AS Hoje FROM {$dono} WHERE {$dono}_Id = ? AND {$dono}_C004_Id = ? FOR UPDATE", array($id, $contexto->empresa));
        $ultimas = $banco->consultar(
            "SELECT 'fx_parcela_ultima' AS fx_origem, {$tabela}_Numero_Parcela AS Numero, {$tabela}_Prazos_Dias AS Prazo, {$tabela}_Data_Vencimento AS Vencimento FROM {$tabela} WHERE {$tabela}_{$dono}_Id = ? ORDER BY {$tabela}_Numero_Parcela DESC, {$tabela}_Id DESC LIMIT 1",
            array($id)
        );
        if (!is_array($linhas) || !isset($linhas[0]) || !is_array($ultimas)) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $hoje = new \DateTimeImmutable((string) $linhas[0]['Hoje']);
        $proxima = isset($ultimas[0]) ? self::depoisDa($ultimas[0], $hoje, $dados) : self::primeira($hoje, $dados);
        if (is_array($proxima)) {
            $banco->desfazer();
            return array('ok' => false, 'erros' => $proxima);
        }
        $portador = (string) ($dados['portador'] ?? '');
        $campos = array(
            $tabela . '_' . $dono . '_Id' => $id,
            $tabela . '_D031_Id' => ctype_digit($portador) && (int) $portador > 0 ? $portador : null,
            $tabela . '_Numero_Parcela' => (int) ($ultimas[0]['Numero'] ?? 0) + 1,
            $tabela . '_Prazos_Dias' => $hoje->diff($proxima)->days,
            $tabela . '_Data_Vencimento' => $proxima->format('Y-m-d'),
            $tabela . '_Valor_Parcela' => isset($ultimas[0]) ? '0' : (string) $linhas[0]['Total'],
        );
        $nova = $banco->executar('INSERT INTO ' . $tabela . ' (' . implode(', ', array_keys($campos)) . ') VALUES (' . implode(', ', array_fill(0, count($campos), '?')) . ')', array_values($campos));
        $ok = is_string($nova);
        foreach ($ok ? self::prazosDaOrdem($dono, $id) : array() as $sql) {
            $ok = $ok && $banco->executar($sql) !== false;
        }
        if (!$ok || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $auditoria = Auditoria::sql('I', $tabela, $nova, array(), 'adicionar parcela em ' . $dono . ' ' . $id, $contexto->usuario, $contexto->ip);
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return array('ok' => true, 'chave' => $id);
    }

    /** A forma de pagamento da OC é o texto dos prazos (configuracoes/T224.php, updateAfter). @return list<string> */
    public static function prazosDaOrdem(string $dono, string $id): array
    {
        return $dono === 'T224' ? array('UPDATE T224 SET T224_Prazos_Pagamentos = T224_Prazos(T224_Id) WHERE T224_Id = ' . (int) $id) : array();
    }

    /** @param array<string, mixed> $dados @return \DateTimeImmutable|array<string, string> o vencimento, ou os erros */
    private static function primeira(\DateTimeImmutable $hoje, array $dados): \DateTimeImmutable|array
    {
        $primeiro = trim((string) ($dados['primeiro'] ?? ''));
        if (($dados['primeiroTipo'] ?? '') === 'Data') {
            $data = \DateTimeImmutable::createFromFormat('!d/m/Y', $primeiro);
            return $data !== false && $data->format('d/m/Y') === $primeiro && $data >= $hoje ? $data : array('primeiro' => Parcelas::DATA);
        }
        return self::dias($primeiro, 0) ? $hoje->modify('+' . (int) $primeiro . ' day') : array('primeiro' => Parcelas::PRAZO);
    }

    /** @param array<string, mixed> $ultima @param array<string, mixed> $dados @return \DateTimeImmutable|array<string, string> */
    private static function depoisDa(array $ultima, \DateTimeImmutable $hoje, array $dados): \DateTimeImmutable|array
    {
        $dias = trim((string) ($dados['dias'] ?? ''));
        $vencimento = (string) ($ultima['Vencimento'] ?? '');
        $de = $vencimento === '' || $vencimento === '0000-00-00' ? $hoje->modify('+' . (int) $ultima['Prazo'] . ' day') : new \DateTimeImmutable($vencimento);
        if (($dados['diasTipo'] ?? '') === 'F') {
            if (!self::dias($dias, 1) || (int) $dias > 31) {
                return array('dias' => Parcelas::DIA);
            }
            $mes = $de->modify('first day of next month');
            return $mes->setDate((int) $mes->format('Y'), (int) $mes->format('m'), min((int) $dias, (int) $mes->format('t')));
        }
        return self::dias($dias, 1) ? $de->modify('+' . (int) $dias . ' day') : array('dias' => Parcelas::PRAZO);
    }

    private static function dias(string $valor, int $minimo): bool
    {
        return ctype_digit($valor) && strlen($valor) <= 4 && (int) $valor >= $minimo;
    }
}
