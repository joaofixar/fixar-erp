<?php

namespace Fx\Prog\Cad\Pacotevalores;

use Fx\Dominio\Comex\OrdemDasDespesas;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * Os valores do pacote: gravados na ficha do pacote, com a ordem que o legado mantém
 * (cad017/form.php:483-490, bibliotecas/classes/CAD017.php:13-30 e o deleteBefore da
 * configuracoes/D192.php), e o restricaoTravar da D192 por tipo de despesa.
 */
final class Regras extends Base
{
    public const SEM_PACOTE = 'O valor se grava na ficha do pacote de despesas.';
    public const FORMULA_SEM_VALOR = 'Despesa tipo fórmula, campo valor não pode ser editado.';
    public const VALOR_FIXO = 'Despesa tipo valor fixo, campo valor não pode ser editado.';

    /** Na inclusão, o pacote vem da lista filha; a alteração (a célula também) já tem o pacote gravado. */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $inclui = (string) ($pedido->acaoId ?? '') === '';
        return $inclui && (string) ($pedido->campos['D192_D190_Id'] ?? '') === '' ? self::SEM_PACOTE : null;
    }

    /**
     * O restricaoTravar da configuracoes/D192.php:36-62, que só vale ao alterar e lê o tipo gravado: a
     * de fórmula não leva valor; a de valor fixo não leva fórmula nem alíquota. Desvios: a fórmula só
     * é recusada preenchida (a condição do legado, ($valor != '' || $valor >= 0), é quase sempre
     * verdadeira); a regra de D192_Cotacao_ME fica de fora, porque o campo não está em tela nenhuma.
     * Na inclusão o legado só escondia os campos pelo tipo (cad017/form.php:563-593), coisa do desenho.
     */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $id = (string) ($pedido->acaoId ?? '');
        if ($id === '') {
            return array();
        }
        $campos = $pedido->campos;
        $linhas = $contexto->banco?->consultar('SELECT D192_Flag_Tipo AS tipo FROM D192 WHERE D192_Id = ? LIMIT 1', array($id));
        $tipo = (string) ($linhas[0]['tipo'] ?? '');
        $erros = array();
        if ($tipo === 'F' && self::positivo($campos['D192_Valor'] ?? '')) {
            $erros['D192_Valor'] = self::FORMULA_SEM_VALOR;
        }
        if ($tipo === 'V' && trim((string) ($campos['D192_Formula'] ?? '')) !== '') {
            $erros['D192_Formula'] = self::VALOR_FIXO;
        }
        if ($tipo === 'V' && self::positivo($campos['D192_Aliquota'] ?? '')) {
            $erros['D192_Aliquota'] = self::VALOR_FIXO;
        }
        return $erros;
    }

    /** O incluído vai para o fim do pacote (cad017/form.php:483-490). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        $proxima = OrdemDasDespesas::proxima($contexto, 'D192', 'D192_D190_Id', $id);
        return array('UPDATE D192 SET D192_Ordem = ' . $proxima . ' WHERE D192_Id = ' . Literal::texto($id));
    }

    /**
     * Mudada a ordem de um (a célula Ordem), os outros do pacote se renumeram em volta dele
     * (CAD017.php:13-30). Roda em toda alteração, porque o gancho não sabe que campo mudou; com a
     * ordem igual, a renumeração dá a mesma sequência.
     */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        $linhas = $contexto->banco?->consultar('SELECT D192_D190_Id AS pacote, D192_Ordem AS ordem FROM D192 WHERE D192_Id = ? LIMIT 1', array($id));
        if (!is_array($linhas) || !isset($linhas[0])) {
            return array();
        }
        return OrdemDasDespesas::renumerar($contexto, 'D192', 'D192_D190_Id', (string) ($linhas[0]['pacote'] ?? ''), $id, (int) ($linhas[0]['ordem'] ?? 0));
    }

    /** O excluído sai da sequência: os outros ficam 1, 2, 3... (o deleteBefore da D192 com 0). */
    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return OrdemDasDespesas::renumerar($contexto, 'D192', 'D192_D190_Id', (string) ($registro['D192_D190_Id'] ?? ''), $id, null);
    }

    private static function positivo(mixed $valor): bool
    {
        $numero = str_replace(array('.', ','), array('', '.'), trim((string) $valor));
        return is_numeric($numero) && (float) $numero > 0;
    }
}
