<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * Alterar a parcela da cotação e da OC (est015AtualizarParcelasGrid, EST015.php:4001-4096; est016AtualizarParcelas,
 * EST016.php:3090-3187): o prazo refaz o vencimento a partir da emissão, o vencimento refaz o prazo, e o valor divide o que
 * sobra pelas parcelas seguintes.
 *
 * Diferenças: o prazo anda a diferença em dias (lá, date('d') dela, que erra passando de um mês); e os centavos que a
 * divisão perde ficam na última parcela.
 */
abstract class RegrasDaParcela extends Base
{
    public const INCLUIR = 'A parcela se inclui pelos comandos da ficha.';
    public const NEGATIVA = 'O valor inserido irá gerar parcelas negativas. Favor alterar novamente';
    public const PRAZO = 'Informe o prazo em dias, zero ou mais.';
    public const LEITURA = 'Não foi possível ler as parcelas.';

    protected const TABELA = '';
    protected const DONO = '';

    /** A linha antes de gravar, e o que sobra em centavos para as seguintes. */
    private array $antes = array();
    private array $seguintes = array();
    private int $sobra = 0;

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar(
            'SELECT 1 FROM ' . static::TABELA . ' JOIN ' . static::DONO . ' ON ' . static::DONO . '_Id = ' . static::TABELA . '_' . static::DONO . '_Id'
            . ' WHERE ' . static::TABELA . '_Id = ? AND ' . static::DONO . '_C004_Id = ?',
            array($id, $contexto->empresa)
        ) : null;
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return ctype_digit((string) $pedido->acaoId) ? null : self::INCLUIR;
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $t = static::TABELA;
        $this->antes = $this->ler($contexto, (string) $pedido->acaoId);
        $this->seguintes = array();
        if ($this->antes === array()) {
            return array($t . '_Valor_Parcela' => self::LEITURA);
        }
        if ((int) ($pedido->campos[$t . '_Prazos_Dias'] ?? 0) < 0) {
            return array($t . '_Prazos_Dias' => self::PRAZO);
        }
        $novo = self::centavos(Validacao::convertido('moeda', (string) ($pedido->campos[$t . '_Valor_Parcela'] ?? ''), 2) ?? '0');
        $velho = self::centavos($this->antes['Valor']);
        if ($novo < 0) {
            return array($t . '_Valor_Parcela' => self::NEGATIVA);
        }
        if ($novo === $velho) {
            return array();
        }
        $seguintes = $contexto->banco?->consultar(
            "SELECT 'fx_parcelas_seguintes' AS fx_origem, {$t}_Id AS Id, {$t}_Valor_Parcela AS Valor FROM {$t} WHERE {$t}_" . static::DONO . "_Id = ? AND {$t}_Numero_Parcela > ? ORDER BY {$t}_Numero_Parcela, {$t}_Id",
            array($this->antes['Dono'], $this->antes['Numero'])
        );
        if (!is_array($seguintes)) {
            return array($t . '_Valor_Parcela' => self::LEITURA);
        }
        $this->seguintes = array_map('intval', array_column($seguintes, 'Id'));
        // O total é a soma das parcelas, que já tem os juros, e não o valor do documento.
        $this->sobra = array_sum(array_map(static fn (array $s): int => self::centavos($s['Valor']), $seguintes)) + $velho - $novo;
        return $this->seguintes !== array() && $this->sobra < 0 ? array($t . '_Valor_Parcela' => self::NEGATIVA) : array();
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array|false
    {
        $t = static::TABELA;
        $agora = $this->ler($contexto, $id);
        if ($agora === array() || $this->antes === array()) {
            return false;
        }
        $passos = array();
        if ($agora['Vencimento'] !== $this->antes['Vencimento'] && (string) $agora['Vencimento'] !== '') {
            $temData = !in_array((string) $this->antes['Vencimento'], array('', '0000-00-00'), true);
            $passos[] = "UPDATE {$t} SET {$t}_Prazos_Dias = GREATEST(0, " . ($temData ? (int) $this->antes['Prazo'] : 0) . " + DATEDIFF({$t}_Data_Vencimento, '" . ($temData ? $this->antes['Vencimento'] : $agora['Emissao']) . "')) WHERE {$t}_Id = " . (int) $id;
        } elseif ((int) $agora['Prazo'] !== (int) $this->antes['Prazo']) {
            $passos[] = "UPDATE {$t} SET {$t}_Data_Vencimento = DATE_ADD('" . $agora['Emissao'] . "', INTERVAL " . (int) $agora['Prazo'] . " DAY) WHERE {$t}_Id = " . (int) $id;
        }
        $n = count($this->seguintes);
        foreach ($this->seguintes as $indice => $seguinte) {
            $valor = intdiv($this->sobra, $n) + ($indice === $n - 1 ? $this->sobra % $n : 0);
            $passos[] = "UPDATE {$t} SET {$t}_Valor_Parcela = " . number_format($valor / 100, 2, '.', '') . " WHERE {$t}_Id = " . $seguinte;
        }
        return array_merge($passos, Parcela::prazosDaOrdem(static::DONO, (string) $agora['Dono']));
    }

    /** @return array<string, mixed> vazio quando não achou */
    private function ler(Contexto $contexto, string $id): array
    {
        $t = static::TABELA;
        $d = static::DONO;
        $linhas = $contexto->banco?->consultar(
            "SELECT 'fx_parcela' AS fx_origem, {$t}_{$d}_Id AS Dono, {$t}_Numero_Parcela AS Numero, {$t}_Prazos_Dias AS Prazo, {$t}_Data_Vencimento AS Vencimento, {$t}_Valor_Parcela AS Valor, {$d}_Data_Emissao AS Emissao"
            . " FROM {$t} JOIN {$d} ON {$d}_Id = {$t}_{$d}_Id WHERE {$t}_Id = ?",
            array($id)
        );
        return is_array($linhas) ? ($linhas[0] ?? array()) : array();
    }

    private static function centavos(mixed $valor): int
    {
        return (int) round((float) $valor * 100);
    }
}
