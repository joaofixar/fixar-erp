<?php

namespace Fx\Prog\Imp\Dilis;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Imp\Di\Regras as DaDi;

/** A L.I. da D.I. da empresa. Os itens apontam para ela (T055_T270_Id), e a que está em uso não se exclui. */
final class Regras extends Base
{
    private const INTEIRAS = array('T270_Numero_Processo_Anuente', 'T270_Codigo_Acordo_Alardi', 'T270_Numero_Dias_Limite_Pagamento', 'T270_Codigo_Motivo_Sem_Cobertura', 'T270_Numero_Destaque_NCM', 'T270_Drawback_Ato_Isencao', 'T270_Drawback_Ato_Suspensao');

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT T270_Id FROM T270 JOIN T075 ON T075_Id = T270_T075_Id WHERE T270_Id = ? AND T075_C004_Id = ?', array($id, $contexto->empresa)) : null;
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return DaDi::semDi($contexto, $pedido, 'T270_T075_Id');
    }

    /** As colunas são inteiras: o banco recusaria o texto sem dizer qual. */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $erros = array();
        foreach (self::INTEIRAS as $campo) {
            $valor = trim((string) ($pedido->campos[$campo] ?? ''));
            if ($valor !== '' && (!ctype_digit($valor) || strlen($valor) > 9)) {
                $erros[$campo] = DaDi::SO_NUMERO . ' Até 9 dígitos.';
            }
        }
        return $erros;
    }

    /** A T270_T055_Id é obrigatória no banco e ninguém a usa: quem liga os dois é o item. */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        return array('valores' => array('T270_T055_Id' => '0'));
    }
}
