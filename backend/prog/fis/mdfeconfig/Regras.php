<?php

namespace Fx\Prog\Fis\Mdfeconfig;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * O veículo é da empresa atual (cad064/grid.php:43, form.php:90), e as regras do cad064/form.php:117-152:
 * reboque não tem motorista, e a placa não se repete na mesma UF da empresa.
 */
final class Regras extends Base
{
    public const REBOQUE_COM_MOTORISTA = 'Não pode haver motorista para veículo tipo Reboque';
    public const PLACA_REPETIDA = 'O número de placa para esta UF já foi cadastrada.';
    public const NAO_MOTORISTA = 'Escolha um funcionário com a função Motorista.';

    /** O de outra empresa não abre, não grava nem exclui. */
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = $contexto->banco?->consultar('SELECT D170_C004_Id AS empresa FROM D170 WHERE D170_Id = ? LIMIT 1', array($id));
        return is_array($linhas) && (string) ($linhas[0]['empresa'] ?? '') === (string) $contexto->empresa;
    }

    /** O incluído fica com a empresa atual (o campo oculto D170_C004_Id do legado). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE D170 SET D170_C004_Id = ' . Literal::texto((string) $contexto->empresa) . ' WHERE D170_Id = ' . Literal::texto($id));
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $campos = $pedido->campos;
        $motorista = trim((string) ($campos['D170_D109_Id'] ?? ''));
        $erros = array();
        if ((string) ($campos['D170_Categoria'] ?? '') === '1' && $motorista !== '') {
            $erros['D170_D109_Id'] = self::REBOQUE_COM_MOTORISTA;
        } elseif ($motorista !== '') {
            $funcao = $contexto->banco?->consultar('SELECT D109_Funcao AS funcao FROM D109 WHERE D109_Id = ? LIMIT 1', array($motorista));
            if (strtoupper(trim((string) ($funcao[0]['funcao'] ?? ''))) !== 'MOTORISTA') {
                $erros['D170_D109_Id'] = self::NAO_MOTORISTA;
            }
        }
        $placa = trim((string) ($campos['D170_Placa'] ?? ''));
        $uf = trim((string) ($campos['D170_D018_Id'] ?? ''));
        if ($placa !== '' && $uf !== '') {
            // O legado confere só na inclusão; aqui também na alteração, fora o próprio veículo.
            $repetida = $contexto->banco?->consultar(
                'SELECT D170_Id FROM D170 WHERE D170_Placa = ? AND D170_D018_Id = ? AND D170_C004_Id = ? AND D170_Id <> ? LIMIT 1',
                array($placa, $uf, (string) $contexto->empresa, (string) ($pedido->acaoId ?? '0'))
            );
            if (is_array($repetida) && $repetida !== array()) {
                $erros['D170_Placa'] = self::PLACA_REPETIDA;
            }
        }
        return $erros;
    }
}
