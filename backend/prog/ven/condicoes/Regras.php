<?php

namespace Fx\Prog\Ven\Condicoes;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * A faixa não cruza outra, o máximo não fica abaixo do mínimo, e o texto parte
 * em condições de prazos numéricos. A gravação repõe fx_condicao_pagamento.
 */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return Faixa::recusa($contexto);
    }

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return Faixa::recusa($contexto);
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $erros = array();
        $minimo = self::numero($pedido->campos['valor_minimo'] ?? '');
        $maximo = self::numero($pedido->campos['valor_maximo'] ?? '');
        if ($minimo !== null && $maximo !== null && (float) $minimo > (float) $maximo) {
            $erros['valor_maximo'] = 'O valor máximo fica abaixo do mínimo.';
        }
        $texto = trim((string) ($pedido->campos['parcelas'] ?? ''));
        if ($texto !== '' && Texto::partir($texto) === null) {
            $erros['parcelas'] = 'Informe as condições como prazos em dias, separadas por " - ".';
        }
        if ($minimo !== null && $maximo !== null && !isset($erros['valor_maximo']) && $contexto->banco !== null) {
            $exceto = ctype_digit((string) $pedido->acaoId) ? ' AND id <> ' . $pedido->acaoId : '';
            $cruza = $contexto->banco->consultar(
                'SELECT id FROM fx_faixa_pagamento WHERE valor_minimo <= ' . $maximo
                . ' AND valor_maximo >= ' . $minimo . $exceto . ' LIMIT 1'
            );
            if (is_array($cruza) && $cruza !== array()) {
                $erros['valor_minimo'] = 'Esta faixa cruza outra já cadastrada.';
            }
        }
        return $erros;
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return $this->repor($contexto, $id);
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return $this->repor($contexto, $id);
    }

    /** @return list<string> */
    private function repor(Contexto $contexto, string $id): array
    {
        if (!ctype_digit($id) || $contexto->banco === null) {
            return array();
        }
        $linhas = $contexto->banco->consultar(
            'SELECT parcelas FROM fx_faixa_pagamento WHERE id = ' . $id . ' LIMIT 1'
        );
        $texto = is_array($linhas) && isset($linhas[0]['parcelas']) ? (string) $linhas[0]['parcelas'] : '';
        $condicoes = Texto::partir($texto) ?? array();
        $sql = array('DELETE FROM fx_condicao_pagamento WHERE faixa_id = ' . $id);
        foreach ($condicoes as $condicao) {
            $sql[] = 'INSERT INTO fx_condicao_pagamento (faixa_id, ordem, prazos) VALUES ('
                . $id . ', ' . $condicao['ordem'] . ', ' . Literal::texto($condicao['prazos']) . ')';
        }
        return $sql;
    }

    private static function numero(mixed $valor): ?string
    {
        if (!is_string($valor) && !is_numeric($valor)) {
            return null;
        }
        $convertido = Validacao::convertido('moeda', trim((string) $valor), 2);
        return is_string($convertido) && preg_match('/^\d+\.\d{2}$/', $convertido) === 1 ? $convertido : null;
    }
}
